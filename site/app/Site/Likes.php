<?php
namespace News\Site;

use News\Core\Stop;

/** One for each person. "a" for articles, "c" for comments. */
final class Likes
{
    /** The switch of the site wins, then the one of the article. */
    public static function on(string $kind, array $a): bool { return app()->settings->on($kind === 'a' ? 'likes_articles' : 'likes_comments') && $a[$kind === 'a' ? 'likes_on' : 'comment_likes_on']; }

    public static function mine(string $kind, int $target): bool { return app()->me && app()->db->val('SELECT id FROM {likes} WHERE kind = ? AND target = ? AND member = ?', [$kind, $target, app()->me['id']]) !== null; }

    /** @return int how many there are now */
    public static function set(string $kind, int $target, bool $on): int
    {
        $me = me();
        $c = $kind === 'c' ? (Comments::get($target) ?? throw new Stop(404)) : null;
        $a = Articles::get($c ? $c['article'] : $target);
        if (!$a || !Articles::isLive($a) || $c && ($c['state'] !== 'live' || Comments::state($a) === 'off')) throw new Stop(404);
        if (!self::on($kind, $a)) throw new Stop(403, 'Likes are turned off here.');
        if (!$me['confirmed'] && !can('like_articles', $a['section'])) throw new Stop(403, 'Confirm your email address first.');
        need($kind === 'a' ? 'like_articles' : 'like_comments', $a['section']);
        $table = $kind === 'a' ? 'articles' : 'comments';
        return app()->db->tx(function ($db) use ($kind, $target, $on, $me, $table) {
            $db->lock($table, [$target]);
            $key = ['kind' => $kind, 'target' => $target, 'member' => $me['id']];
            if ($on) $db->put('likes', $key, ['made' => now()]); else $db->delete('likes', $key);
            $n = (int) $db->val('SELECT COUNT(*) FROM {likes} WHERE kind = ? AND target = ?', [$kind, $target]);
            $db->update($table, ['likes' => $n], ['id' => $target]);
            return $n;
        });
    }
}
