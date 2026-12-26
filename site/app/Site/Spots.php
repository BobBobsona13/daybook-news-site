<?php
namespace News\Site;

use News\Core\Stop;

/** Places for ads. Called spots everywhere, so an ad blocker does not hide the screens of the admin. */
final class Spots
{
    public const PLACES = ['menu' => 'Under the menu', 'latest' => 'Beside Latest', 'rows' => 'Between sections', 'text' => 'In the text', 'end' => 'Under the article', 'talks' => 'Between comments', 'list' => 'Between articles in lists'];
    public const WIDE = ['970x250' => '970 by 250', '970x90' => '970 by 90', '728x90' => '728 by 90', '336x280' => '336 by 280', '300x250' => '300 by 250', '300x600' => '300 by 600', 'auto' => 'As it comes'];
    public const SMALL = ['300x250' => '300 by 250', '320x100' => '320 by 100', '320x50' => '320 by 50', 'auto' => 'As it comes'];
    /** What fits best where. */
    public const FIT = ['menu' => ['970x90', '320x100'], 'latest' => ['300x250', '300x250'], 'rows' => ['970x250', '300x250'], 'text' => ['300x250', '300x250'], 'end' => ['970x250', '300x250'], 'talks' => ['728x90', '320x100'], 'list' => ['728x90', '320x100']];

    private static ?array $all = null;
    private static array $shown = [];

    public static function wanted(): bool { return app()->settings->on('ads') && !can('no_ads'); }

    private static function asks(): bool { return setting('ads_ask') === 'ask'; }

    /** May code from ad companies run for this visitor? */
    public static function allowed(): bool { return !self::asks() || app()->req->cookie('ads') === '1'; }

    private static function ready(): array
    {
        return self::$all ??= array_values(array_filter(app()->db->all('SELECT * FROM {spots} WHERE on_ = 1 AND from_ <= ? AND (until = 0 OR until > ?)', [now(), now()]), fn ($s) => $s['kind'] === 'code' ? trim($s['code']) !== '' : $s['media'] && Media::get($s['media'])));
    }

    /** The ad of this place for this visitor, or ''. An empty place takes no room. */
    public static function show(string $place, int $section = 0, int $after = 0, string $class = ''): string
    {
        if (!self::wanted()) return '';
        $can = array_filter(self::ready(), fn ($s) => $s['place'] === $place && ($place !== 'rows' || $s['after'] === $after) && ($s['sections'] === '' || in_array((string) $section, explode(',', $s['sections']), true)) && ($s['kind'] !== 'code' || self::allowed()));
        // several in one place take turns, for computers and for phones on their own
        $one = function (string $for) use ($can) { $l = array_values(array_filter($can, fn ($s) => $s[$for])); $new = array_values(array_filter($l, fn ($s) => !isset(self::$shown[$s['id']]))); $l = $new ?: $l; return $l ? $l[random_int(0, count($l) - 1)] : null; };
        $wide = $one('wide');
        $phone = $wide && $wide['phone'] ? $wide : $one('phone');
        $h = '';
        if ($wide) $h .= self::html($wide, "at-$place $class" . ($phone && $phone['id'] === $wide['id'] ? '' : ' on-wide'));
        if ($phone && $phone['id'] !== ($wide['id'] ?? 0)) $h .= self::html($phone, "at-$place $class on-phone");
        return $h;
    }

    private static function html(array $s, string $class): string
    {
        self::$shown[$s['id']] = true;
        $word = e(setting('ads_word'));
        $class = trim($class);
        if ($s['kind'] === 'own') {
            $in = Media::img(Media::get($s['media']), '(max-width:760px) 92vw, 970px', $s['name'], false, true);
            $in = "<a class=\"own\" data-spot=\"$s[id]\" href=\"" . e(url("/go/$s[id]")) . "\" rel=\"sponsored nofollow noopener\" target=\"_blank\">$in</a>";
        } else {
            app()->foreign = true;
            [$w, $h] = array_pad(explode('x', $s['size']), 2, '');
            [$pw, $ph] = array_pad(explode('x', $s['small']), 2, '');
            $px = fn ($v) => ctype_digit($v) ? "{$v}px" : 'auto';
            $in = '<div class="slot" style="--w:' . ($h === '' ? '100%' : $px($w)) . ';--h:' . $px($h) . ';--pw:' . ($ph === '' ? '100%' : $px($pw)) . ';--ph:' . $px($ph) . "\">$s[code]</div>";
        }
        return "<aside class=\"spot $class\" aria-label=\"$word\"><small>$word</small>$in</aside>";
    }

    /** Code for every page, such as the one from Google. */
    public static function code(): string
    {
        $c = trim(setting('ads_head'));
        if ($c === '' || !self::allowed()) return '';
        app()->foreign = true;
        return $c;
    }

    /** Is there anything a visitor has to be asked about? */
    public static function foreign(): bool { return self::asks() && self::wanted() && (trim(setting('ads_head')) !== '' || array_filter(self::ready(), fn ($s) => $s['kind'] === 'code')); }

    public static function question(): string
    {
        if (app()->req->cookie('ads') !== '' || !self::foreign()) return '';
        return '<form class="asks" method="post" action="' . e(url('/ad-cookies')) . '" aria-label="Cookies"><p>Ad companies on this site may use cookies.</p><input type="hidden" name="back" value="' . e(app()->req->path) . '"><button class="btn solid" name="ads" value="1">Allow</button><button class="btn" name="ads" value="0">No</button></form>';
    }

    /* ---------- the screen for admins ---------- */

    public static function all(): array { return app()->db->all('SELECT * FROM {spots} ORDER BY id'); }

    public static function save(int $id, array $in): int
    {
        need('ads');
        $db = app()->db;
        $old = $id ? ($db->one('SELECT * FROM {spots} WHERE id = ?', [$id]) ?? throw new Stop(404)) : null;
        $place = $old['place'] ?? (string) ($in['place'] ?? '');
        if (!isset(self::PLACES[$place])) throw new Stop(422, 'Pick a place.');
        $kind = ($in['kind'] ?? '') === 'code' ? 'code' : 'own';
        $code = trim((string) ($in['code'] ?? $old['code'] ?? ''));
        if ($code !== trim($old['code'] ?? '') || $kind === 'code' && ($old['kind'] ?? '') !== 'code') need('settings');      // code can do anything on the page
        $link = '';
        if ($kind === 'own') {
            $link = Body::address((string) ($in['link'] ?? ''));
            if (!preg_match('~^(https?://|/)~i', $link)) throw new Stop(422, 'Write the link the picture leads to.');
            if ((Media::get((int) ($in['media'] ?? 0))['kind'] ?? '') !== 'picture') throw new Stop(422, 'Pick a picture.');
        } elseif ($code === '') throw new Stop(422, 'Paste the code of the ad.');
        $from = typed_time((string) ($in['from'] ?? '') . (strlen((string) ($in['from'] ?? '')) === 10 ? 'T00:00' : '')) ?? 0;
        $until = typed_time((string) ($in['until'] ?? '') . (strlen((string) ($in['until'] ?? '')) === 10 ? 'T00:00' : '')) ?? 0;
        if ($until) $until = at($until)->modify('+1 day')->getTimestamp();      // the last day counts
        if ($until && $until <= $from) throw new Stop(422, 'The last day is before the first one.');
        $sections = ($in['where'] ?? '') === 'some' ? implode(',', array_intersect(array_map('intval', (array) ($in['sections'] ?? [])), array_keys(Sections::all()))) : '';
        if (($in['where'] ?? '') === 'some' && $sections === '') throw new Stop(422, 'Pick at least one section.');
        $row = [
            'place' => $place, 'kind' => $kind, 'on_' => !empty($in['on']), 'name' => mb_substr(trim((string) ($in['name'] ?? '')), 0, 80) ?: self::PLACES[$place], 'link' => $link ?: ($old['link'] ?? ''), 'media' => $kind === 'own' ? (int) $in['media'] : ($old['media'] ?? 0), 'code' => $code,
            'size' => isset(self::WIDE[$in['size'] ?? '']) ? $in['size'] : self::FIT[$place][0], 'small' => isset(self::SMALL[$in['small'] ?? '']) ? $in['small'] : self::FIT[$place][1], 'wide' => !empty($in['wide']), 'phone' => !empty($in['phone']), 'sections' => $sections, 'after' => (int) ($in['after'] ?? 0), 'from_' => $from, 'until' => $until,
        ];
        if (!$row['wide'] && !$row['phone']) throw new Stop(422, 'Pick computers, phones or both.');
        if ($id) $db->update('spots', $row, ['id' => $id]); else $id = $db->insert('spots', $row + ['made' => now()]);
        Log::add($old ? 'Changed an ad' : 'Added an ad', "$row[name], " . lcfirst(self::PLACES[$place]));
        self::$all = null;
        return $id;
    }

    public static function remove(int $id): void
    {
        need('ads');
        $s = app()->db->one('SELECT * FROM {spots} WHERE id = ?', [$id]) ?? throw new Stop(404);
        app()->db->delete('spots', ['id' => $id]);
        Log::add('Deleted an ad', $s['name']);
        self::$all = null;
    }

    /** @param list<int> $ids seen by somebody just now */
    public static function seen(array $ids): void
    {
        $ids = array_slice(array_unique(array_filter(array_map('intval', $ids))), 0, 20);
        if ($ids) app()->db->run('UPDATE {spots} SET shown = shown + 1 WHERE id IN ' . \News\Core\Db::in($ids), $ids);
    }

    public static function press(int $id): string
    {
        $s = app()->db->one("SELECT * FROM {spots} WHERE id = ? AND kind = 'own'", [$id]) ?? throw new Stop(404);
        app()->db->run('UPDATE {spots} SET pressed = pressed + 1 WHERE id = ?', [$id]);
        return $s['link'];
    }
}
