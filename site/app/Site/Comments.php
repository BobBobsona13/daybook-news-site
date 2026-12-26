<?php
namespace News\Site;

use News\Core\{Db, Stop};

final class Comments
{
    public const MOST = 3000;
    public const EACH = 20;
    public const CHANGE = 900;

    public static function get(int $id): ?array { return app()->db->one('SELECT * FROM {comments} WHERE id = ?', [$id]); }

    /** open, closed (what is there still shows) or off */
    public static function state(array $a): string
    {
        if (!app()->settings->on('comments') || $a['comments_on'] === 'off') return 'off';
        $days = (int) setting('close_after');
        return $a['comments_on'] === 'closed' || $days && $a['published'] + $days * 86400 < now() ? 'closed' : 'open';
    }

    public static function text(string $t): string
    {
        $t = trim(preg_replace(['/[^\S\n]+/u', '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $t));
        if ($t === '') throw new Stop(422, 'Write something first.');
        if (mb_strlen($t) > self::MOST) throw new Stop(422, 'A comment has up to ' . number_format(self::MOST) . ' characters. This one has ' . number_format(mb_strlen($t)) . '.');
        return $t;
    }

    /** Why it has to wait for somebody of the team, or ''. */
    private static function hold(string $text, int $member, int $section): string
    {
        if (can('hide', $section)) return '';
        $low = mb_strtolower($text);
        foreach (preg_split('/[\n,]+/', mb_strtolower(setting('bad_words'))) as $w) if (($w = trim($w)) !== '' && preg_match('/(?<![\p{L}\p{N}])' . str_replace('\*', '[\p{L}\p{N}]*', preg_quote($w, '/')) . '(?![\p{L}\p{N}])/u', $low)) return 'words';
        if (app()->settings->on('hold_links') && preg_match('~https?://|www\.|\b[a-z0-9-]+\.(com|net|org|info|biz|xyz|shop|top|ru|io)\b~i', $text)) return 'links';
        if (app()->settings->on('hold_first') && !app()->db->val("SELECT id FROM {comments} WHERE member = ? AND state = 'live' LIMIT 1", [$member])) return 'first';
        return '';
    }

    public static function add(array $a, int $parent, string $text): array
    {
        $me = me();
        if (!$me['confirmed'] && !can('comment', $a['section'])) throw new Stop(403, 'Confirm your email address first.');
        need('comment', $a['section']);
        if (self::state($a) !== 'open') throw new Stop(403, 'Comments are closed.');
        $text = self::text($text);
        $db = app()->db;
        if ($parent) {
            if (!app()->settings->on('replies')) throw new Stop(403, 'Replies are turned off.');
            $p = self::get($parent);
            if (!$p || $p['article'] !== $a['id'] || $p['state'] !== 'live') throw new Stop(404, 'The comment you reply to is gone.');
            $parent = $p['parent'] ?: $p['id'];
        }
        return $db->tx(function ($db) use ($a, $parent, $text, $me) {
            $db->lock('members', [$me['id']]);
            $last = $db->one('SELECT * FROM {comments} WHERE member = ? ORDER BY id DESC LIMIT 1', [$me['id']]);
            // pressed twice: the first one counts
            if ($last && $last['article'] === $a['id'] && $last['text'] === $text && $last['parent'] === $parent && $last['state'] !== 'gone' && now() - $last['made'] < 600) return $last;
            $wait = $last && !can('hide', $a['section']) ? $last['made'] + (int) setting('comment_seconds') - now() : 0;
            if ($wait > 0) throw new Stop(429, 'Wait ' . count_words($wait, 'second', 'seconds') . ', then send it again.', ['wait' => $wait]);
            $why = self::hold($text, $me['id'], $a['section']);
            $id = $db->insert('comments', ['article' => $a['id'], 'parent' => $parent, 'member' => $me['id'], 'text' => $text, 'state' => $why === '' ? 'live' : 'waiting', 'why' => $why, 'made' => now()]);
            Articles::count($a['id']);
            return self::get($id);
        });
    }

    public static function mayChange(array $c): bool { return app()->me && $c['member'] === app()->me['id'] && in_array($c['state'], ['live', 'waiting'], true) && $c['made'] > now() - self::CHANGE && !app()->me['blocked']; }

    public static function mayDelete(array $c): bool { return app()->me && $c['member'] === app()->me['id'] && in_array($c['state'], ['live', 'waiting'], true); }

    public static function change(array $c, array $a, string $text): void
    {
        if (!self::mayChange($c)) throw new Stop(403, 'A comment can only be changed in the first 15 minutes.');
        $text = self::text($text);
        $why = self::hold($text, 0, $a['section']);
        $why = $why === 'first' ? ($c['state'] === 'waiting' ? $c['why'] : '') : $why;
        app()->db->update('comments', ['text' => $text, 'changed' => now(), 'state' => $why === '' && $c['state'] === 'live' ? 'live' : ($why === '' ? $c['state'] : 'waiting'), 'why' => $why ?: $c['why']], ['id' => $c['id']]);
        Articles::count($a['id']);
    }

    /** live, waiting, hidden (by the team), gone (by its writer) */
    public static function set(array $c, string $state): void
    {
        app()->db->tx(function ($db) use ($c, $state) {
            $db->update('comments', ['state' => $state, 'hidden_by' => $state === 'hidden' ? me()['id'] : 0] + ($state === 'gone' ? ['text' => '', 'picked' => 0] : []) + ($state === 'hidden' ? ['picked' => 0] : []), ['id' => $c['id']]);
            if ($state !== 'waiting') $db->run('UPDATE {reports} SET done = ?, done_by = ?, result = ? WHERE comment = ? AND done = 0', [now(), me()['id'], $state === 'live' ? 'left' : $state, $c['id']]);
            Articles::count($c['article']);
        });
    }

    public static function pick(array $c, bool $on): void
    {
        if ($c['state'] !== 'live') throw new Stop(422, 'This comment is not on the site.');
        app()->db->update('comments', ['picked' => $on], ['id' => $c['id']]);
    }

    public static function report(array $c, string $why): void
    {
        $me = me();
        if ($me['blocked']) throw new Stop(403);
        if ($c['state'] !== 'live') throw new Stop(404);
        if ($c['member'] === $me['id']) throw new Stop(422, 'This is your own comment.');
        $row = ['why' => mb_substr(trim($why), 0, 300), 'made' => now(), 'done' => 0, 'done_by' => 0, 'result' => ''];
        app()->db->put('reports', ['comment' => $c['id'], 'member' => $me['id']], $row);
    }

    /** @return array<string, string> the ways to sort this article's comments */
    public static function sorts(array $a): array { return ['best' => 'Best first', 'new' => 'Newest', 'old' => 'Oldest'] + (Likes::on('c', $a) ? ['liked' => 'Most liked'] : []); }

    /** @return array{list:list<array>,more:bool} each with its replies */
    public static function page(array $a, string $sort, int $page): array
    {
        $db = app()->db;
        $me = (int) (app()->me['id'] ?? 0);
        $likes = Likes::on('c', $a);
        $order = match ($sort) { 'new' => 'c.made DESC, c.id DESC', 'old' => 'c.made, c.id', 'liked' => 'c.likes DESC, c.made DESC, c.id DESC', default => 'c.picked DESC, ' . ($likes ? 'c.likes DESC, ' : '') . 'c.made DESC, c.id DESC' };
        $l = $db->all("SELECT c.* FROM {comments} c WHERE c.article = ? AND c.parent = 0 AND (c.state = 'live' OR (c.state = 'waiting' AND c.member = ?) OR (c.state IN ('hidden', 'gone') AND EXISTS (SELECT 1 FROM {comments} r WHERE r.article = c.article AND r.parent = c.id AND r.state = 'live'))) ORDER BY $order LIMIT " . (self::EACH + 1) . ' OFFSET ' . ($page - 1) * self::EACH, [$a['id'], $me]);
        $more = count($l) > self::EACH;
        $l = array_slice($l, 0, self::EACH);
        $ids = array_column($l, 'id');
        $r = $ids ? $db->all("SELECT * FROM {comments} WHERE article = ? AND parent IN " . Db::in($ids) . " AND (state = 'live' OR (state = 'waiting' AND member = ?)) ORDER BY made, id", [$a['id'], ...$ids, $me]) : [];
        foreach ($l as &$c) $c['replies'] = array_values(array_filter($r, fn ($x) => $x['parent'] === $c['id']));
        unset($c);
        return ['list' => $l, 'more' => $more];
    }

    /** One root with its replies, for a script that has just added to it. */
    public static function thread(array $a, int $root): ?array
    {
        $c = self::get($root);
        if (!$c || $c['article'] !== $a['id']) return null;
        $c['replies'] = app()->db->all("SELECT * FROM {comments} WHERE article = ? AND parent = ? AND (state = 'live' OR (state = 'waiting' AND member = ?)) ORDER BY made, id", [$a['id'], $root, (int) (app()->me['id'] ?? 0)]);
        return $c;
    }

    /** What the screens need besides: names, labels, my likes. @param list<array> $l */
    public static function people(array $l): array
    {
        $all = [];
        foreach ($l as $c) array_push($all, $c, ...($c['replies'] ?? []));
        $who = array_values(array_unique(array_column($all, 'member')));
        $ids = array_column($all, 'id');
        $me = (int) (app()->me['id'] ?? 0);
        return [
            'who' => $who ? array_column(app()->db->all('SELECT id, name, gone FROM {members} WHERE id IN ' . Db::in($who), $who), null, 'id') : [],
            'labels' => Groups::labels($who),
            'mine' => $me && $ids ? array_flip(app()->db->column("SELECT target FROM {likes} WHERE kind = 'c' AND member = ? AND target IN " . Db::in($ids), [$me, ...$ids])) : [],
        ];
    }
}
