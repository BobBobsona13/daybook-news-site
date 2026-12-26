<?php
namespace News\Site;

use News\Core\{Db, Stop};

final class Members
{
    public static function get(int $id): ?array { return app()->db->one('SELECT * FROM {members} WHERE id = ?', [$id]); }

    public static function key(string $s): string { return mb_strtolower(trim(class_exists(\Normalizer::class) ? (\Normalizer::normalize($s, \Normalizer::FORM_KC) ?: $s) : $s)); }

    public static function find(string $who): ?array
    {
        $k = self::key($who);
        return $k === '' ? null : app()->db->one('SELECT * FROM {members} WHERE ' . (str_contains($k, '@') ? 'mail_key' : 'name_key') . ' = ? AND gone = 0', [$k]);
    }

    public static function name(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 40) throw new Stop(422, 'A name has 2 to 40 characters.');
        if (!preg_match('/^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N} .\'’_-]*$/u', $name)) throw new Stop(422, 'A name has letters, numbers, spaces, dots and dashes.');
        return $name;
    }

    public static function mail(string $mail): string
    {
        $mail = trim($mail);
        if (strlen($mail) > 190 || !filter_var($mail, FILTER_VALIDATE_EMAIL)) throw new Stop(422, 'This email address does not look right.');
        return $mail;
    }

    public static function password(string $p): string
    {
        if (mb_strlen($p) < 8) throw new Stop(422, 'A password has at least 8 characters.');
        if (strlen($p) > 1000) throw new Stop(422, 'This password is too long.');
        return password_hash($p, PASSWORD_DEFAULT);
    }

    /** Takes as long for a name nobody has, so nobody can find out which names there are. */
    public static function fits(?array $m, string $p): bool { return password_verify($p, $m['password'] ?? sprintf('$2y$%02d$abcdefghijklmnopqrstuuJ0u3uQm0k6m7rQ1Zp0J2VxgFhGm3x2u', PASSWORD_BCRYPT_DEFAULT_COST)) && $m !== null; }

    public static function add(string $name, string $mail, string $password, bool $confirmed): int
    {
        [$name, $mail, $hash] = [self::name($name), self::mail($mail), self::password($password)];
        try {
            return app()->db->insert('members', ['name' => $name, 'name_key' => self::key($name), 'mail' => $mail, 'mail_key' => self::key($mail), 'password' => $hash, 'about' => '', 'joined' => now(), 'confirmed' => $confirmed]);
        } catch (\PDOException $e) {
            if (!Db::duplicate($e)) throw $e;
            throw new Stop(422, app()->db->val('SELECT id FROM {members} WHERE name_key = ?', [self::key($name)]) ? 'Somebody has this name already.' : 'There is an account with this email address already.');
        }
    }

    public static function rename(int $id, string $name): void
    {
        $name = self::name($name);
        try { app()->db->update('members', ['name' => $name, 'name_key' => self::key($name)], ['id' => $id]); } catch (\PDOException $e) { throw Db::duplicate($e) ? new Stop(422, 'Somebody has this name already.') : $e; }
    }

    /* ---------- links in mails ---------- */

    public static function token(string $kind, int $member, int $seconds, string $data = ''): string
    {
        $db = app()->db;
        $db->run('DELETE FROM {tokens} WHERE until < ? OR (member = ? AND kind = ?)', [now(), $member, $kind]);
        $t = bin2hex(random_bytes(20));
        $db->insert('tokens', ['kind' => $kind, 'token' => hash('sha256', $t), 'member' => $member, 'data' => $data, 'until' => now() + $seconds]);
        return $t;
    }

    public static function look(string $kind, string $token): ?array { return app()->db->one('SELECT * FROM {tokens} WHERE kind = ? AND token = ? AND until > ?', [$kind, hash('sha256', $token), now()]); }

    public static function sendConfirm(array $m): bool
    {
        $t = self::token('confirm', $m['id'], 86400 * 3, $m['mail']);
        return app()->mailer()->send($m['mail'], 'Confirm your email', "Hello $m[name],\n\nopen this link to confirm your email address:\n" . full_url("/confirm/$t") . "\n\nIt works for three days. If you did not join " . setting('name') . ", ignore this mail.\n");
    }

    /* ---------- the team and other people ---------- */

    /** May I change this person at all? Not when they may do something I may not. */
    public static function under(array $m): bool
    {
        $me = app()->me;
        if (!$me || $m['gone']) return false;
        return (int) setting('founder') === $me['id'] || ((int) setting('founder') !== $m['id'] && Rights::covers(Rights::of($me), Rights::power($m)));
    }

    public static function block(int $id, bool $on, string $why = ''): void
    {
        need('block');
        $m = self::get($id) ?? throw new Stop(404);
        if ($id === me()['id']) throw new Stop(422, 'You cannot block yourself.');
        if (!self::under($m)) throw new Stop(403, 'You may not change this person.');
        app()->db->update('members', ['blocked' => $on, 'blocked_why' => $on ? mb_substr(trim($why), 0, 300) : ''], ['id' => $id]);
        Rights::forget();
        Log::add($on ? 'Blocked a member' : 'Unblocked a member', $m['name'] . ($on && trim($why) !== '' ? ': ' . trim($why) : ''));
    }

    /** The account goes, what was written stays without the name. */
    public static function erase(int $id): void
    {
        if ($id === (int) setting('founder')) throw new Stop(422, 'The first admin cannot be deleted.');
        app()->db->tx(function ($db) use ($id) {
            $m = self::get($id) ?? throw new Stop(404);
            foreach ($db->all('SELECT kind, target FROM {likes} WHERE member = ?', [$id]) as $l) $db->run('UPDATE {' . ($l['kind'] === 'a' ? 'articles' : 'comments') . '} SET likes = likes - 1 WHERE id = ? AND likes > 0', [$l['target']]);
            foreach (['likes', 'sessions', 'tokens', 'group_members'] as $t) $db->delete($t, ['member' => $id]);
            $db->run('UPDATE {articles} SET byline = ? WHERE author = ? AND byline = ?', ['', $id, $m['name']]);
            $db->update('members', ['name' => 'Former member', 'name_key' => "#$id", 'mail' => '', 'mail_key' => null, 'password' => '', 'about' => '', 'gone' => 1, 'blocked_why' => ''], ['id' => $id]);
        });
    }

    public static function path(array $m): string { return rtrim("/by/$m[id]-" . slug($m['name']), '-'); }
}
