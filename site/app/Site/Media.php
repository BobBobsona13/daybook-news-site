<?php
namespace News\Site;

use News\Core\{Request, Stop};

/** Pictures, videos and links to videos. */
final class Media
{
    public const PICTURE_MB = 60;
    private static array $known = [];

    /** @param list<int> $ids */
    public static function load(array $ids): void
    {
        $ids = array_values(array_diff(array_unique(array_filter($ids)), array_keys(self::$known)));
        if (!$ids) return;
        foreach (app()->db->all('SELECT * FROM {media} WHERE id IN ' . \News\Core\Db::in($ids), $ids) as $m) self::$known[$m['id']] = $m;
        foreach ($ids as $id) self::$known[$id] ??= null;
    }

    public static function get(int $id): ?array { self::load([$id]); return self::$known[$id] ?? null; }

    public static function forget(): void { self::$known = []; }

    /* ---------- on a page ---------- */

    public static function file(array $m): string { return app()->req->base . "/media/$m[file].$m[ext]"; }

    /** The address of a picture, at least this wide if there is one. */
    public static function src(array $m, int $wide): string
    {
        $all = array_map('intval', explode(',', $m['widths']));
        foreach ($all as $w) if ($w >= $wide) break;
        return app()->req->base . "/media/$m[file]-$w.$m[ext]";
    }

    public static function far(array $m, int $wide): string { return rtrim(app()->config['address'], '/') . substr(self::src($m, $wide), strlen(app()->req->base)); }

    /** @param string $sizes how wide it stands on the page, as in the attribute "sizes" */
    public static function img(array $m, string $sizes, string $alt = '', bool $now = false, bool $moving = false): string
    {
        $more = " alt=\"" . e($alt) . "\" width=\"$m[w]\" height=\"$m[h]\" style=\"object-position:$m[fx]% $m[fy]%\"" . ($now ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
        if ($moving && $m['moves']) return '<img src="' . e(app()->req->base . "/media/$m[file].gif") . "\"$more";
        $set = implode(', ', array_map(fn ($w) => app()->req->base . "/media/$m[file]-$w.$m[ext] {$w}w", explode(',', $m['widths'])));
        return '<img src="' . e(self::src($m, 900)) . '" srcset="' . e($set) . '" sizes="' . e($sizes) . "\"$more";
    }

    /** The picture that stands for a video. */
    public static function poster(array $m): ?array { return $m['kind'] === 'picture' ? $m : ($m['poster'] ? self::get($m['poster']) : null); }

    public static function watch(array $m): string { return match ($m['provider']) { 'youtube' => "https://www.youtube.com/watch?v=$m[code]", 'vimeo' => "https://vimeo.com/$m[code]", default => self::file($m) }; }

    public static function frame(array $m): string { return match ($m['provider']) { 'youtube' => "https://www.youtube-nocookie.com/embed/$m[code]?autoplay=1&rel=0", 'vimeo' => "https://player.vimeo.com/video/$m[code]?autoplay=1&dnt=1", default => '' }; }

    /** What the screens for the team need to know about a file. */
    public static function tell(array $m): array
    {
        $p = self::poster($m);
        return ['id' => $m['id'], 'may' => self::mayChange($m), 'poster' => $m['poster'], 'kind' => $m['kind'] === 'picture' ? 'picture' : 'video', 'name' => $m['name'], 'src' => $p ? self::src($p, 900) : '', 'small' => $p ? self::src($p, 400) : '', 'w' => $m['w'], 'h' => $m['h'], 'fx' => $p['fx'] ?? 50, 'fy' => $p['fy'] ?? 50, 'words' => $m['words'], 'credit' => $m['credit'], 'alt' => $m['alt'], 'length' => $m['seconds'] ? length($m['seconds']) : '', 'provider' => $m['provider'], 'watch' => $m['kind'] === 'picture' ? '' : self::watch($m)];
    }

    /* ---------- sending, piece by piece ---------- */

    private static function part(string $token): string { return app()->data("uploads/$token.part"); }

    /** @return array{token:string,piece:int} */
    public static function start(string $kind, string $name, int $size): array
    {
        if (!in_array($kind, ['picture', 'video'], true)) throw new Stop(422);
        need($kind === 'video' ? 'video' : 'pictures');
        $mb = $kind === 'video' ? (int) setting('video_mb') : self::PICTURE_MB;
        if ($size < 1) throw new Stop(422, 'This file is empty.');
        if ($size > $mb << 20) throw new Stop(413, "This file is too big. The limit is $mb MB.");
        $db = app()->db;
        foreach ($db->all('SELECT id, token FROM {uploads} WHERE at < ?', [now() - 86400]) as $old) { @unlink(self::part($old['token'])); $db->delete('uploads', ['id' => $old['id']]); }
        $t = bin2hex(random_bytes(16));
        Picture::folder(app()->data('uploads'));
        if (@file_put_contents(self::part($t), '') === false) throw new \RuntimeException('The folder for uploads cannot be written.');
        $db->insert('uploads', ['token' => $t, 'member' => me()['id'], 'kind' => $kind, 'name' => mb_substr($name, 0, 190), 'size' => $size, 'at' => now()]);
        $most = array_filter([Request::bytes('upload_max_filesize'), Request::bytes('post_max_size') - 20000], fn ($x) => $x > 0);
        return ['token' => $t, 'piece' => max(20000, min(4 << 20, ...$most))];
    }

    /** @return array{got:int,done?:array} */
    public static function piece(string $token, int $at, array $file): array
    {
        $db = app()->db;
        $u = $db->one('SELECT * FROM {uploads} WHERE token = ? AND member = ?', [$token, me()['id']]) ?? throw new Stop(404, 'This upload is gone. Start again.');
        if (($file['error'] ?? 4) !== 0 || !is_uploaded_file($file['tmp_name'])) throw new Stop(422, 'A piece of the file did not arrive.');
        $f = fopen(self::part($token), 'c+b');
        flock($f, LOCK_EX);
        try {
            $has = fstat($f)['size'];
            if ($at > $has) throw new Stop(409, 'A piece is missing.', ['got' => $has]);
            if ($at + filesize($file['tmp_name']) > $u['size']) throw new Stop(422, 'The file is bigger than it said.');
            fseek($f, $at);
            $in = fopen($file['tmp_name'], 'rb');
            stream_copy_to_stream($in, $f);
            fclose($in);
            fflush($f);
            clearstatcache();
            $has = fstat($f)['size'];
        } finally { flock($f, LOCK_UN); fclose($f); }
        $db->update('uploads', ['got' => $has, 'at' => now()], ['id' => $u['id']]);
        if ($has < $u['size']) return ['got' => $has];
        // only one request finishes it, also when the last piece came twice
        if (!$db->delete('uploads', ['id' => $u['id']])) throw new Stop(409, 'This file is there already.');
        try { $id = $u['kind'] === 'video' ? self::video(self::part($token), $u['name']) : self::picture(self::part($token), $u['name']); } finally { @unlink(self::part($token)); }
        return ['got' => $has, 'done' => self::tell(self::get($id))];
    }

    public static function picture(string $path, string $name, array $more = []): int
    {
        return app()->db->insert('media', $more + Picture::store($path) + ['kind' => 'picture', 'name' => $name, 'member' => app()->me['id'] ?? 0, 'made' => now()]);
    }

    public static function video(string $path, string $name, array $more = []): int
    {
        $s = (string) file_get_contents($path, false, null, 0, 16);
        $ext = substr($s, 4, 4) === 'ftyp' ? 'mp4' : (str_starts_with($s, "\x1A\x45\xDF\xA3") ? 'webm' : throw new Stop(422, 'This is not a video we can show. Use MP4 or WebM.'));
        $r = bin2hex(random_bytes(12));
        $file = substr($r, 0, 2) . "/$r";
        Picture::folder(dirname(app()->media($file)));
        $bytes = filesize($path);
        if (!@rename($path, app()->media("$file.$ext"))) throw new \RuntimeException('The video could not be stored.');
        @chmod(app()->media("$file.$ext"), 0644);
        return app()->db->insert('media', $more + ['kind' => 'video', 'name' => $name, 'file' => $file, 'ext' => $ext, 'bytes' => $bytes, 'member' => me()['id'], 'made' => now()]);
    }

    public static function link(string $address): int
    {
        need('video');
        $a = trim($address);
        if (preg_match('~^(?:https?://)?(?:www\.|m\.|music\.)?(?:youtube\.com/(?:watch\?(?:[^#\s]*&)?v=|shorts/|live/|embed/)|youtu\.be/|youtube-nocookie\.com/embed/)([\w-]{11})(?![\w-])~i', $a, $m)) $p = 'youtube';
        elseif (preg_match('~^(?:https?://)?(?:www\.|player\.)?vimeo\.com/(?:video/|channels/\w+/)?(\d{5,12})(?!\d)~i', $a, $m)) $p = 'vimeo';
        else throw new Stop(422, 'Use a link from YouTube or Vimeo.');
        return (int) (app()->db->val('SELECT id FROM {media} WHERE provider = ? AND code = ? AND member = ?', [$p, $m[1], me()['id']]) ?? app()->db->insert('media', ['kind' => 'link', 'name' => ($p === 'youtube' ? 'YouTube' : 'Vimeo') . " $m[1]", 'provider' => $p, 'code' => $m[1], 'member' => me()['id'], 'made' => now()]));
    }

    /* ---------- the shelf with all files ---------- */

    public static function mayChange(array $m): bool { return $m['member'] === me()['id'] ? can($m['kind'] === 'picture' ? 'pictures' : 'video') : can('change_others') || can('delete_files'); }

    public static function change(int $id, array $in): array
    {
        $m = self::get($id) ?? throw new Stop(404);
        if (!self::mayChange($m)) throw new Stop(403, 'You may not change this file.');
        $row = [];
        foreach (['words' => 400, 'credit' => 120, 'alt' => 300, 'name' => 190] as $k => $max) if (is_string($in[$k] ?? null)) $row[$k] = mb_substr(trim(preg_replace('/\s+/u', ' ', $in[$k])), 0, $max);
        if (($row['name'] ?? '-') === '') unset($row['name']);
        foreach (['fx', 'fy'] as $k) if (is_numeric($in[$k] ?? null)) $row[$k] = max(0, min(100, (int) round((float) $in[$k])));
        if ($m['kind'] !== 'picture') {
            if (is_numeric($in['seconds'] ?? null)) $row['seconds'] = max(0, min(86400, (int) round((float) $in['seconds'])));
            if (is_numeric($in['poster'] ?? null)) $row['poster'] = (self::get((int) $in['poster'])['kind'] ?? '') === 'picture' ? (int) $in['poster'] : 0;
        }
        if ($row) app()->db->update('media', $row, ['id' => $id]);
        unset(self::$known[$id]);
        return self::get($id);
    }

    /** @return list<array> the articles that show it */
    public static function uses(int $id): array { return app()->db->all('SELECT a.id, a.headline, a.state FROM {media_uses} u JOIN {articles} a ON a.id = u.article WHERE u.media = ? ORDER BY a.id DESC', [$id]); }

    public static function remove(int $id): void
    {
        $m = self::get($id) ?? throw new Stop(404);
        if ($m['member'] !== me()['id']) need('delete_files');
        if (self::uses($id)) throw new Stop(422, 'This file is in an article. Take it out there first.');
        if ((int) setting('logo') === $id || app()->db->val('SELECT id FROM {spots} WHERE media = ?', [$id]) || app()->db->val('SELECT id FROM {media} WHERE poster = ?', [$id])) throw new Stop(422, 'This picture is still used on the site.');
        app()->db->delete('media', ['id' => $id]);
        self::wipe($m);
        unset(self::$known[$id]);
        if ($m['member'] !== me()['id']) Log::add('Deleted a file', $m['name']);
    }

    public static function wipe(array $m): void
    {
        if ($m['file'] === '') return;
        foreach (array_filter(explode(',', $m['widths'])) as $w) @unlink(app()->media("$m[file]-$w.$m[ext]"));
        if ($m['moves']) @unlink(app()->media("$m[file].gif"));
        if ($m['kind'] === 'video') @unlink(app()->media("$m[file].$m[ext]"));
    }

    /** @return array{0:list<array>,1:bool} the files of one page, and whether there are more */
    public static function shelf(string $kind, string $find, int $page, bool $mine, int $each = 36): array
    {
        $where = ['1 = 1'];
        $args = [];
        if ($kind === 'picture') $where[] = "m.kind = 'picture'";
        if ($kind === 'video') $where[] = "m.kind <> 'picture'";
        if ($mine) { $where[] = 'm.member = ?'; $args[] = me()['id']; }
        foreach (Search::terms($find) as $t) { $where[] = "(m.name LIKE ? ESCAPE '!' OR m.words LIKE ? ESCAPE '!' OR m.credit LIKE ? ESCAPE '!')"; array_push($args, $t, $t, $t); }
        $l = app()->db->all('SELECT m.*, u.name AS who FROM {media} m LEFT JOIN {members} u ON u.id = m.member WHERE ' . implode(' AND ', $where) . ' ORDER BY m.id DESC LIMIT ' . ($each + 1) . ' OFFSET ' . ($page - 1) * $each, $args);
        self::load(array_column($l, 'poster'));
        return [array_slice($l, 0, $each), count($l) > $each];
    }
}
