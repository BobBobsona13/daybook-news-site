<?php
namespace News\Core;

/** Signed-in people only. The cookie holds a random key, the database only its fingerprint. */
final class Session
{
    public const COOKIE = 'site_key';
    public const GUEST = 'site_form';      // a guest gets this one with the first form, for its key
    public const SHORT = 86400;
    public const LONG = 86400 * 60;        // "Stay signed in"

    private ?array $row = null;
    private bool $loaded = false;
    private string $seed = '';

    public function __construct(private Db $db, private Request $req) {}

    private function row(): ?array
    {
        if ($this->loaded) return $this->row;
        $this->loaded = true;
        $key = $this->req->cookie(self::COOKIE);
        if (!preg_match('/^[a-f0-9]{64}$/', $key)) return null;
        $s = $this->db->one('SELECT * FROM {sessions} WHERE token = ? AND until > ?', [hash('sha256', $key), now()]);
        $m = $s ? $this->db->one('SELECT * FROM {members} WHERE id = ? AND gone = 0', [$s['member']]) : null;
        if (!$m) return null;
        if (now() - $s['seen'] > 60) {
            $until = now() + $s['until'] - $s['seen'];      // the time left starts again with every visit
            $this->db->update('sessions', ['seen' => now(), 'until' => $until], ['id' => $s['id']]);
            if ($s['until'] - $s['seen'] > self::SHORT && intdiv(now(), 86400) !== intdiv($s['seen'], 86400)) cookie(self::COOKIE, $key, $until);
            $this->db->update('members', ['seen' => now()], ['id' => $m['id']]);
        }
        return $this->row = $s + ['who' => $m];
    }

    public function member(): ?array { return $this->row()['who'] ?? null; }

    /** A new key every time, so a key planted before signing in is worth nothing. */
    public function start(int $member, bool $keep): void
    {
        $this->end();
        $this->db->run('DELETE FROM {sessions} WHERE until < ?', [now()]);
        $key = bin2hex(random_bytes(32));
        $this->db->insert('sessions', ['token' => hash('sha256', $key), 'member' => $member, 'made' => now(), 'seen' => now(), 'until' => now() + ($keep ? self::LONG : self::SHORT), 'agent' => $this->req->agent()]);
        $this->db->update('members', ['seen' => now()], ['id' => $member]);
        cookie(self::COOKIE, $key, $keep ? now() + self::LONG : 0);
        $this->row = $this->db->one('SELECT * FROM {sessions} WHERE token = ?', [hash('sha256', $key)]);
        $this->row['who'] = $this->db->one('SELECT * FROM {members} WHERE id = ?', [$member]);
        $this->loaded = true;
        $this->seed = $key;
    }

    public function end(): void
    {
        if ($id = $this->row()['id'] ?? 0) $this->db->delete('sessions', ['id' => $id]);
        if ($this->req->cookie(self::COOKIE) !== '') cookie(self::COOKIE, '', 1);
        $this->row = null;
        $this->seed = '';
    }

    public function endAll(int $member, bool $keepThis = false): void
    {
        $this->db->run('DELETE FROM {sessions} WHERE member = ? AND id <> ?', [$member, $keepThis ? $this->row()['id'] ?? 0 : 0]);
    }

    /** The key every form carries, so another site cannot send one for you. */
    public function key(): string
    {
        if ($this->seed === '') {
            $this->seed = $this->member() ? $this->req->cookie(self::COOKIE) : $this->req->cookie(self::GUEST);
            if (!preg_match('/^[a-f0-9]{32,64}$/', $this->seed)) cookie(self::GUEST, $this->seed = bin2hex(random_bytes(16)), 0);
        }
        return substr(hash_hmac('sha256', 'form|' . $this->seed, app()->config['secret']), 0, 32);
    }

    public function good(string $key): bool
    {
        if (!$this->member() && !preg_match('/^[a-f0-9]{32}$/', $this->req->cookie(self::GUEST))) return false;
        return $key !== '' && hash_equals($this->key(), $key);
    }
}
