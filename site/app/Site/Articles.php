<?php
namespace News\Site;

use News\Core\{Db, Stop};

/**
 * An article is a draft, waits for an editor, is live, or was taken down. Live with a time still to come is planned.
 * What is changed on a live article stands in "work" until somebody who may publish it does so.
 */
final class Articles
{
    public const FIELDS = ['section', 'byline', 'headline', 'deck', 'opening', 'lead', 'lead_text', 'lead_credit', 'lead_alt', 'body', 'topics', 'likes_on', 'comment_likes_on', 'comments_on', 'ads_on'];
    private const CARD = 'a.id, a.state, a.section, a.author, a.byline, a.slug, a.headline, a.deck, a.opening, a.lead, a.mark, a.published, a.updated, a.talks, a.likes, a.comments_on, a.likes_on, a.ads_on, a.changed, a.example';

    public static function get(int $id): ?array { return app()->db->one('SELECT * FROM {articles} WHERE id = ?', [$id]); }

    public static function live(string $a = 'a'): string { return "$a.state = 'live' AND $a.binned = 0 AND $a.published <= " . now(); }

    public static function isLive(array $a): bool { return $a['state'] === 'live' && !$a['binned'] && $a['published'] <= now(); }

    /** What readers can see, for lists. The pictures are loaded with them. @return list<array> */
    public static function cards(string $where = '1 = 1', array $args = [], string $order = 'a.published DESC, a.id DESC', int $limit = 20, int $offset = 0, array $orderArgs = []): array
    {
        $l = app()->db->all('SELECT ' . self::CARD . ' FROM {articles} a WHERE ' . self::live() . " AND ($where) ORDER BY $order LIMIT $limit OFFSET $offset", [...$args, ...$orderArgs]);
        Media::load(array_column($l, 'lead'));
        return $l;
    }

    public static function path(array $a, string $more = ''): string { return '/' . (Sections::get($a['section'])['slug'] ?? 'news') . '/' . ltrim("$a[slug]-$a[id]", '-') . $more; }

    /* ---------- who may do what ---------- */

    private static function own(array $a): bool { return app()->me && $a['author'] === app()->me['id']; }

    public static function mayWrite(array $a, ?int $section = null): bool { $s = $section ?? $a['section']; return self::own($a) && can('write', $s) || can('change_others', $s); }

    public static function mayPublish(array $a, ?int $section = null): bool { $s = $section ?? $a['section']; return self::own($a) && can('publish_own', $s) || can('publish_others', $s); }

    public static function mayBin(array $a): bool { return can('delete', $a['section']) || self::own($a) && !$a['published'] && can('write', $a['section']); }

    /** Read it in the editor area at all? */
    public static function maySee(array $a): bool { return self::own($a) || self::mayWrite($a) || self::mayPublish($a) || can('delete', $a['section']); }

    /* ---------- what is in it ---------- */

    /** Everything that can be changed on the writing screen. With $work: also what is not published yet. */
    public static function doc(array $a, bool $work = true): array
    {
        if ($work && $a['work'] !== null && ($w = json_decode($a['work'], true))) return $w;
        $d = array_intersect_key($a, array_flip(self::FIELDS));
        return ['body' => json_decode($a['body'], true) ?: [], 'topics' => json_decode($a['topics'], true) ?: [], 'likes_on' => (bool) $a['likes_on'], 'comment_likes_on' => (bool) $a['comment_likes_on'], 'ads_on' => (bool) $a['ads_on']] + $d;
    }

    /** What was sent, tidied. A field that was not sent stays as it was. */
    private static function clean(array $in, array $old): array
    {
        $d = $old;
        foreach (['byline' => 80, 'headline' => 200, 'deck' => 400, 'lead_text' => 400, 'lead_credit' => 120, 'lead_alt' => 300] as $k => $max) if (is_string($in[$k] ?? null)) $d[$k] = mb_substr(trim(preg_replace('/\s+/u', ' ', $in[$k])), 0, $max);
        if (isset($in['section']) && Sections::get((int) $in['section'])) $d['section'] = (int) $in['section'];
        if (in_array($in['opening'] ?? '', ['a', 'b', 'c'], true)) $d['opening'] = $in['opening'];
        if (in_array($in['comments_on'] ?? '', ['open', 'closed', 'off'], true)) $d['comments_on'] = $in['comments_on'];
        foreach (['likes_on', 'comment_likes_on', 'ads_on'] as $k) if (isset($in[$k])) $d[$k] = (bool) $in[$k];
        if (isset($in['lead'])) $d['lead'] = (Media::get((int) $in['lead'])['kind'] ?? '') === 'picture' ? (int) $in['lead'] : 0;
        if (isset($in['topics'])) $d['topics'] = Topics::read($in['topics']);
        if (isset($in['body'])) $d['body'] = Body::clean($in['body']);
        return $d;
    }

    private static function json(array $d): string { return json_encode(array_intersect_key($d, array_flip(self::FIELDS)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); }

    /** The document as columns of the table. */
    private static function row(array $d): array
    {
        $names = implode("\n", $d['topics']);
        $j = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        return ['body' => json_encode($d['body'], $j), 'topics' => json_encode($d['topics'], $j), 'mark' => Body::mark($d['body']), 'words' => mb_strtolower("$d[headline]\n$d[deck]\n$d[byline]\n$names\n" . Body::words($d['body']))] + array_intersect_key($d, array_flip(self::FIELDS));
    }

    private static function uses(int $id): void
    {
        $a = self::get($id);
        $db = app()->db;
        $all = [];
        foreach ([self::doc($a, false), self::doc($a)] as $d) array_push($all, $d['lead'], ...Body::files($d['body']));
        $db->delete('media_uses', ['article' => $id]);
        foreach (array_unique(array_filter($all)) as $m) $db->insert('media_uses', ['article' => $id, 'media' => $m]);
    }

    private static function keep(int $id, string $kind, array $doc): void
    {
        $db = app()->db;
        $me = (int) (app()->me['id'] ?? 0);
        $last = $db->one('SELECT * FROM {versions} WHERE article = ? ORDER BY id DESC LIMIT 1', [$id]);
        $json = self::json($doc);
        // while somebody types, one version every few minutes is enough
        if ($kind === 'save' && $last && $last['kind'] === 'save' && $last['member'] === $me && now() - $last['at'] < 600) { $db->update('versions', ['data' => $json], ['id' => $last['id']]); return; }
        if ($last && $last['data'] === $json && $kind === 'save') return;
        $db->insert('versions', ['article' => $id, 'member' => $me, 'at' => now(), 'kind' => $kind, 'data' => $json]);
        $old = $db->column("SELECT id FROM {versions} WHERE article = ? AND kind = 'save' ORDER BY id DESC LIMIT 1000 OFFSET 40", [$id]);
        if ($old) $db->run('DELETE FROM {versions} WHERE id IN ' . Db::in($old), $old);
    }

    /* ---------- the work ---------- */

    public static function start(): int
    {
        need('write');
        $s = array_key_first(Sections::mine('write')) ?? throw new Stop(403);
        $d = ['section' => $s, 'byline' => me()['name'], 'headline' => '', 'deck' => '', 'opening' => 'a', 'lead' => 0, 'lead_text' => '', 'lead_credit' => '', 'lead_alt' => '', 'body' => [], 'topics' => [], 'likes_on' => true, 'comment_likes_on' => true, 'comments_on' => 'open', 'ads_on' => true];
        return app()->db->insert('articles', self::row($d) + ['author' => me()['id'], 'made' => now(), 'changed' => now(), 'note' => '']);
    }

    /** Runs with the row locked. */
    private static function with(int $id, callable $work): mixed
    {
        return app()->db->tx(function ($db) use ($id, $work) {
            $a = $db->lock('articles', [$id])[$id] ?? throw new Stop(404);
            return $work($a, $db);
        });
    }

    /** @return int the new number of this state, to be sent with the next save */
    public static function save(int $id, array $in, int $rev): int
    {
        return self::with($id, function ($a, $db) use ($id, $in, $rev) {
            if ($a['binned']) throw new Stop(410, 'This article is in the bin.');
            if (!self::mayWrite($a)) throw new Stop(403, 'You may not change this article.');
            if ($rev !== $a['rev']) throw new Stop(409, (Members::get($a['work_by'])['name'] ?? 'Somebody') . ' changed this article in the meantime.', ['rev' => $a['rev']]);
            $old = self::doc($a);
            $d = self::clean($in, $old);
            if ($d['section'] !== $old['section'] && !self::mayWrite($a, $d['section'])) throw new Stop(403, 'You may not write in this section.');
            $row = ['example' => 0, 'rev' => $rev + 1, 'changed' => now(), 'work_by' => me()['id'], 'work_at' => now()];
            $db->update('articles', $row + ($a['state'] === 'live' ? ['work' => self::json($d)] : self::row($d) + ['work' => null, 'work_state' => '']), ['id' => $id]);
            self::uses($id);
            self::keep($id, 'save', $d);
            return $rev + 1;
        });
    }

    /** @param ?int $when null is now */
    public static function publish(int $id, ?int $when = null): void
    {
        self::with($id, function ($a, $db) use ($id, $when) {
            $d = self::doc($a);
            if ($a['binned'] || !self::mayPublish($a) || !self::mayPublish($a, $d['section'])) throw new Stop(403, 'You may not publish this article.');
            if ($d['headline'] === '') throw new Stop(422, 'Write a headline first.');
            if (!$d['body']) throw new Stop(422, 'Write some text first.');
            $was = self::isLive($a);
            $at = $when !== null && $when > now() ? $when : ($a['state'] === 'live' && $was || $a['state'] === 'down' && $a['published'] && $a['published'] <= now() ? $a['published'] : now());
            if ($was && $when !== null && $when > now()) throw new Stop(422, 'This article is live already.');
            $db->update('articles', self::row($d) + ['state' => 'live', 'slug' => slug($d['headline'], 80), 'published' => $at, 'updated' => $was && now() - $a['published'] > 600 && self::row($d)['body'] !== $a['body'] ? now() : $a['updated'], 'work' => null, 'work_state' => '', 'note' => '', 'rev' => $a['rev'] + 1, 'changed' => now()], ['id' => $id]);
            Topics::set($id, $d['topics']);
            self::uses($id);
            self::keep($id, 'publish', $d);
            Log::add($was ? 'Published changes' : ($at > now() ? 'Planned an article' : 'Published an article'), $d['headline']);
        });
    }

    /** A writer hands it to an editor. */
    public static function send(int $id): void
    {
        self::with($id, function ($a, $db) use ($id) {
            if ($a['binned'] || !self::mayWrite($a)) throw new Stop(403, 'You may not change this article.');
            $d = self::doc($a);
            if ($d['headline'] === '' || !$d['body']) throw new Stop(422, 'Write a headline and some text first.');
            if ($a['state'] === 'live' && $a['work'] === null) throw new Stop(422, 'Nothing was changed.');
            $db->update('articles', ($a['state'] === 'live' ? ['work_state' => 'waiting'] : ['state' => 'waiting']) + ['note' => '', 'rev' => $a['rev'] + 1, 'changed' => now()], ['id' => $id]);
            self::keep($id, 'send', $d);
        });
    }

    /** Back to the writer, from an editor with a note or because the writer wants to go on. */
    public static function back(int $id, string $note): void
    {
        self::with($id, function ($a, $db) use ($id, $note) {
            if (!self::mayPublish($a) && !self::own($a)) throw new Stop(403, 'You may not do this.');
            if ($a['state'] !== 'waiting' && $a['work_state'] !== 'waiting') throw new Stop(422, 'This article is not waiting.');
            $db->update('articles', ($a['state'] === 'live' ? ['work_state' => 'back'] : ['state' => 'draft']) + ['note' => mb_substr(trim($note), 0, 1000), 'rev' => $a['rev'] + 1, 'changed' => now()], ['id' => $id]);
            if (!self::own($a)) Log::add('Sent an article back', self::doc($a)['headline']);
        });
    }

    /** A live or planned article that is not on the site any more. What was being changed is the article now. */
    private static function off(array $a): array
    {
        $planned = $a['published'] > now();
        return self::row(self::doc($a)) + ['state' => $planned ? 'draft' : 'down', 'published' => $planned ? 0 : $a['published'], 'work' => null, 'work_state' => ''];
    }

    /** Takes it off the site. It stays in the editor area. */
    public static function down(int $id): void
    {
        self::with($id, function ($a, $db) use ($id) {
            if (!self::mayPublish($a)) throw new Stop(403, 'You may not do this.');
            if ($a['state'] !== 'live') throw new Stop(422, 'This article is not live.');
            $planned = $a['published'] > now();
            $db->update('articles', self::off($a) + ['rev' => $a['rev'] + 1, 'changed' => now()], ['id' => $id]);
            self::uses($id);
            Log::add($planned ? 'Took back a planned article' : 'Took an article down', $a['headline']);
        });
    }

    /** Forgets what was changed on a live article. */
    public static function drop(int $id): void
    {
        self::with($id, function ($a, $db) use ($id) {
            if (!self::mayWrite($a) && !self::mayPublish($a)) throw new Stop(403, 'You may not do this.');
            $db->update('articles', ['work' => null, 'work_state' => '', 'note' => '', 'rev' => $a['rev'] + 1], ['id' => $id]);
            self::uses($id);
        });
    }

    public static function bin(int $id, bool $in): void
    {
        self::with($id, function ($a, $db) use ($id, $in) {
            if (!self::mayBin($a)) throw new Stop(403, 'You may not delete this article.');
            $db->update('articles', ['binned' => $in ? now() : 0, 'rev' => $a['rev'] + 1] + ($in || $a['state'] !== 'live' ? [] : self::off($a)), ['id' => $id]);
            self::uses($id);
            Log::add($in ? 'Deleted an article' : 'Brought an article back', $a['headline'] ?: 'Without a headline');
        });
    }

    /** For good, with its comments. */
    public static function burn(int $id): void
    {
        app()->db->tx(function ($db) use ($id) {
            $db->run("DELETE FROM {likes} WHERE (kind = 'a' AND target = ?) OR (kind = 'c' AND target IN (SELECT id FROM {comments} WHERE article = ?))", [$id, $id]);
            $db->run('DELETE FROM {reports} WHERE comment IN (SELECT id FROM {comments} WHERE article = ?)', [$id]);
            foreach (['comments', 'versions', 'media_uses', 'article_topics'] as $t) $db->delete($t, ['article' => $id]);
            $db->delete('articles', ['id' => $id]);
        });
    }

    /** An older version on the writing screen again. Nothing is published by this. */
    public static function bring(int $version): int
    {
        $v = app()->db->one('SELECT * FROM {versions} WHERE id = ?', [$version]) ?? throw new Stop(404);
        $a = self::get($v['article']) ?? throw new Stop(404);
        self::save($a['id'], json_decode($v['data'], true), $a['rev']);
        return $a['id'];
    }

    /** Somebody looks at the writing screen. @return string who else is there, or '' */
    public static function present(array $a): string
    {
        $me = me()['id'];
        $other = $a['open_by'] !== $me && $a['open_at'] > now() - 45 ? (Members::get($a['open_by'])['name'] ?? '') : '';
        if ($other === '') app()->db->update('articles', ['open_by' => $me, 'open_at' => now()], ['id' => $a['id']]);
        return $other;
    }

    public static function count(int $id): void { app()->db->run("UPDATE {articles} SET talks = (SELECT COUNT(*) FROM {comments} WHERE article = ? AND state = 'live') WHERE id = ?", [$id, $id]); }
}
