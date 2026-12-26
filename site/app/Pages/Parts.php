<?php
namespace News\Pages;

use News\Site\{Articles, Comments, Media, Sections, Spots};

/** Small pieces of HTML used on many pages. */
final class Parts
{
    private const LINES = [
        'find' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>', 'moon' => '<path d="M19.5 14.2A8 8 0 0 1 9.8 4.5a8 8 0 1 0 9.7 9.7Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4"/>',
        'talk' => '<path d="M4 5.5h16V16H11l-4.5 3.8V16H4Z"/>', 'pics' => '<rect x="3.5" y="7" width="13.5" height="12.5" rx="1.5"/><path d="M7.5 7V4.5h13V17H17"/>', 'pic' => '<rect x="3.5" y="5" width="17" height="14" rx="1.5"/><path d="m4 16.500 5-5 4.500 4.500 2.500-2.500 4 4"/><circle cx="15.500" cy="9.500" r="1.300"/>',
        'like' => '<path d="M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 7.5 2.7c0 5.4-7.5 10-7.5 10Z"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 6 .4l3-3a4.2 4.2 0 0 0-6-6l-1.2 1.2M14 10a4 4 0 0 0-6-.4l-3 3a4.2 4.2 0 0 0 6 6l1.2-1.2"/>', 'user' => '<circle cx="12" cy="8.5" r="4"/><path d="M4.5 20.5c.8-4 3.7-6 7.5-6s6.7 2 7.500 6"/>', 'pen' => '<path d="m4.500 19.500 1-4.500L16 4.500l3.500 3.500L9 18.500Z"/>',
        'words' => '<path d="M4.500 7h15M4.500 12h15M4.500 17h9"/>', 'tick' => '<path d="m5 12.5 4.5 4.5L19 7.500"/>', 'film' => '<rect x="3.5" y="5.5" width="17" height="13" rx="1.5"/><path d="m10.5 9.5 4 2.5-4 2.500Z"/>', 'quote' => '<path d="M9.5 7C6.500 8 5 10.200 5 13.500V17h5v-5H7.500M18.500 7c-3 1-4.500 3.200-4.500 6.500V17h5v-5h-2.500"/>', 'plus' => '<path d="M12 5v14M5 12h14"/>',
        'back' => '<path d="m14.500 5-7 7 7 7"/>', 'next' => '<path d="m9.500 5 7 7-7 7"/>', 'up' => '<path d="m5 14.500 7-7 7 7"/>', 'down' => '<path d="m5 9.500 7 7 7-7"/>', 'cross' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'list' => '<path d="M9 6.500h11M9 12h11M9 17.500h11M4.500 6.500h.1M4.500 12h.1M4.500 17.500h.1"/>', 'numbers' => '<path d="M10 6.500h10M10 12h10M10 17.500h10M4 5l1.500-1v5M3.500 14.500c.5-1.500 3-1.300 3 .2 0 1.300-3 2.300-3 3.800h3"/>',
    ];

    public static function icon(string $name, int $w = 20): string
    {
        if ($name === 'play') return "<svg width=\"$w\" height=\"$w\" viewBox=\"0 0 24 24\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"M7 4.500v15l12.500-7.500Z\"/></svg>";
        $fill = $name === 'liked' ? 'currentColor' : 'none';
        return "<svg width=\"$w\" height=\"$w\" viewBox=\"0 0 24 24\" fill=\"$fill\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">" . self::LINES[$name === 'liked' ? 'like' : $name] . '</svg>';
    }

    public static function tabs(int $on = 0): string
    {
        $all = array_values(Sections::all());
        $h = '';
        foreach ($all as $i => $s) $h .= "<a class=\"s-$s[id]" . ($s['id'] === $on ? '" aria-current="page' : '') . '" style="z-index:' . (count($all) - $i) . '" href="' . e(url("/$s[slug]")) . '">' . e($s['name']) . '</a>';
        return $h === '' ? '' : "<nav class=\"tabs\" aria-label=\"Sections\">$h</nav>";
    }

    /** The picture stands on the page, never on the dark parts, where it may not be seen. A long name gets smaller letters. */
    public static function logo(bool $picture = false): string
    {
        $m = $picture && ($id = (int) setting('logo')) ? Media::get($id) : null;
        return '<a class="logo" style="--l:' . max(7, mb_strlen(setting('name'))) . '" href="' . e(url('/')) . '">' . ($m ? '<img src="' . e(Media::src($m, 800)) . '" alt="' . e(setting('name')) . "\" width=\"$m[w]\" height=\"$m[h]\">" : e(setting('name'))) . '</a>';
    }

    public static function mode(): string { return app()->req->cookie('mode') === 'dark' ? 'dark' : (app()->req->cookie('mode') === 'light' ? 'light' : ''); }

    public static function head(int $on = 0): string
    {
        $me = app()->me;
        $dark = self::mode() === 'dark';
        $path = app()->req->isPost() ? '/' : app()->req->path;
        return '<header class="top">' . self::logo(true) . '<span class="date">' . e(at(now())->format('l j F')) . '</span><div class="tools"><a href="' . e(url('/search')) . '" aria-label="Search">' . self::icon('find') . '</a>'
            . '<a class="mode" rel="nofollow" href="' . e(url('/mode', ['to' => $dark ? 'light' : 'dark', 'back' => $path])) . '" aria-label="' . ($dark ? 'Light' : 'Dark') . ' mode"><span class="moon">' . self::icon('moon') . '</span><span class="sun">' . self::icon('sun') . '</span></a>'
            . ($me && Desk\Room::first() ? '<a class="team" href="' . e(url('/desk')) . '" aria-label="Team"><span>Team</span>' . self::icon('pen') . '</a>' : '')
            . ($me ? '<a class="in" href="' . e(url('/me')) . '">' . e($me['name']) . '</a><a class="me" href="' . e(url('/me')) . '" aria-label="Your account">' . self::icon('user') . '</a>' : '<a class="in" href="' . e(url('/sign-in', ['to' => $path])) . '">Sign in</a><a class="me" href="' . e(url('/sign-in', ['to' => $path])) . '" aria-label="Sign in">' . self::icon('user') . '</a>')
            . '</div></header>' . self::tabs($on);
    }

    public static function foot(): string
    {
        $pages = app()->db->all('SELECT slug, title FROM {pages} WHERE foot = 1 ORDER BY place, id');
        return '<footer class="foot">' . self::logo() . '<nav aria-label="Sections">' . implode('', array_map(fn ($s) => '<a href="' . e(url("/$s[slug]")) . '">' . e($s['name']) . '</a>', Sections::all())) . '</nav><nav class="small">'
            . implode('', array_map(fn ($p) => '<a href="' . e(url("/page/$p[slug]")) . '">' . e($p['title']) . '</a>', $pages)) . '<a href="' . e(url('/rss')) . '">RSS</a>' . (Spots::foreign() ? '<a href="' . e(url('/ad-cookies')) . '">Ad cookies</a>' : '') . '</nav></footer>';
    }

    /* ---------- articles in lists ---------- */

    public static function mark(array $a): string
    {
        [$kind, $n] = array_pad(explode(':', $a['mark'], 2), 2, '0');
        return match ($kind) { 'v' => '<span class="mark">' . self::icon('play', 16) . ((int) $n ? length((int) $n) : 'Video') . '</span>', 'g' => '<span class="mark">' . self::icon('pics', 16) . "$n photos</span>", default => '' };
    }

    public static function pic(array $a, string $sizes, bool $now = false): string
    {
        $m = Media::get($a['lead']);
        return $m ? '<a class="pic" tabindex="-1" aria-hidden="true" href="' . e(url(Articles::path($a))) . '">' . Media::img($m, $sizes, '', $now) . self::mark($a) . '</a>' : '';
    }

    public static function talk(array $a): string { return Comments::state($a) === 'off' || !$a['talks'] ? '' : '<a class="talk" href="' . e(url(Articles::path($a, '#comments'))) . '" aria-label="' . count_words($a['talks'], 'comment', 'comments') . '">' . self::icon('talk', 16) . number_format($a['talks']) . '</a>'; }

    public static function meta(array $a, bool $section = true): string
    {
        $s = Sections::get($a['section']);
        return '<p class="meta">' . ($section && $s ? '<a class="sec" href="' . e(url("/$s[slug]")) . '">' . e($s['name']) . '</a>' : '') . stamp($a['published']) . self::talk($a) . '</p>';
    }

    /** @param array{pic?:string|false,deck?:bool,sec?:bool,cls?:string,h?:string} $o */
    public static function story(array $a, array $o = []): string
    {
        $pic = ($o['pic'] ?? '') === false ? '' : self::pic($a, $o['pic'] ?? '(max-width:720px) 100vw, 33vw');
        $h = $o['h'] ?? 'h3';
        return "<article class=\"story s-$a[section] " . ($o['cls'] ?? '') . ($pic === '' ? ' nopic' : '') . (mb_strlen($a['headline']) > 70 ? ' long' : '') . "\">$pic<div class=\"txt\"><$h><a href=\"" . e(url(Articles::path($a))) . '">' . e($a['headline']) . "</a></$h>" . (($o['deck'] ?? false) && $a['deck'] !== '' ? '<p class="deck">' . e($a['deck']) . '</p>' : '') . self::meta($a, $o['sec'] ?? true) . '</div></article>';
    }

    /** @param list<array> $l */
    public static function latest(array $l): string
    {
        $today = at(now())->format('Y-m-d');
        return '<ol class="latest">' . implode('', array_map(fn ($a) => "<li class=\"s-$a[section]\">" . stamp($a['published'], at($a['published'])->format('Y-m-d') === $today ? clock($a['published']) : at($a['published'])->format('j M')) . '<a href="' . e(url(Articles::path($a))) . '">' . e($a['headline']) . '</a></li>', $l)) . '</ol>';
    }

    /** A plain list, with an ad after the fourth. @param list<array> $l */
    public static function lines(array $l, bool $section = true, bool $spots = false, int $in = 0): string
    {
        $h = '';
        foreach ($l as $i => $a) $h .= self::story($a, ['deck' => true, 'sec' => $section, 'pic' => '(max-width:720px) 34vw, 260px', 'cls' => 'line', 'h' => 'h2']) . ($i === 3 && count($l) > 5 && $spots ? \News\Site\Spots::show('list', $in) : '');
        return "<div class=\"lines\">$h</div>";
    }

    /* ---------- forms ---------- */

    public static function field(string $label, string $name, string $value = '', string $more = '', string $type = 'text'): string { return "<label class=\"field\"><span>$label</span><input type=\"$type\" name=\"$name\" value=\"" . e($value) . "\" $more></label>"; }

    public static function area(string $label, string $name, string $value = '', int $rows = 4, string $more = ''): string { return "<label class=\"field\"><span>$label</span><textarea name=\"$name\" rows=\"$rows\" $more>" . e($value) . '</textarea></label>'; }

    public static function tick(string $label, string $name, bool $on, string $value = '1', string $more = ''): string { return "<label class=\"tick\"><input type=\"checkbox\" name=\"$name\" value=\"" . e($value) . '"' . ($on ? ' checked' : '') . " $more><i>" . self::icon('tick', 16) . "</i><span>$label</span></label>"; }

    public static function flip(string $label, string $name, bool $on, string $more = '', string $value = '1'): string { return "<label class=\"flip\"><input type=\"checkbox\" name=\"$name\" value=\"" . e($value) . '"' . ($on ? ' checked' : '') . " $more><i></i><span>$label</span></label>"; }

    public static function dot(string $label, string $name, string $value, bool $on, string $more = ''): string { return "<label class=\"tick dot\"><input type=\"radio\" name=\"$name\" value=\"" . e($value) . '"' . ($on ? ' checked' : '') . " $more><i></i><span>$label</span></label>"; }

    /** @param array<string|int, string> $list */
    public static function pick(string $label, string $name, array $list, string|int $now, string $more = ''): string
    {
        $h = '';
        foreach ($list as $k => $v) $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $now ? ' selected' : '') . '>' . e($v) . '</option>';
        return "<label class=\"field\"><span>$label</span><select name=\"$name\" $more>$h</select></label>";
    }

    public static function bad(string $why): string { return $why === '' ? '' : '<p class="bad" role="alert">' . e($why) . '</p>'; }

    public static function good(string $what): string { return $what === '' ? '' : '<p class="good" role="status">' . e($what) . '</p>'; }

    /** Newer and older pages of a list. */
    public static function pages(int $page, bool $more, callable $link): string
    {
        if ($page < 2 && !$more) return '';
        return '<nav class="turn" aria-label="Pages">' . ($page > 1 ? '<a class="btn" rel="prev" href="' . e($link($page - 1)) . '">Newer</a>' : '') . ($more ? '<a class="btn" rel="next" href="' . e($link($page + 1)) . '">Older</a>' : '') . '</nav>';
    }
}
