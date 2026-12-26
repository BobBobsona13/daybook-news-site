<?php
namespace News\Site;

use News\Pages\Parts;

/**
 * The text of an article: a list of blocks.
 * p {h} · h {x} · ul, ol {i: list} · quote {x, by} · pic {m, text, credit, alt, wide} · gallery {title, i: [{m, text, credit}]} · video {m, text, credit}
 * What people send comes in through clean() only, and goes out through html() only.
 */
final class Body
{
    public const MOST = 600;

    /** @return list<array> */
    public static function clean(mixed $in): array
    {
        $out = [];
        if (!is_array($in)) return [];
        $line = fn ($v, int $max) => is_string($v) ? mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, $max) : '';
        $has = function ($id, bool $picture): int { $m = is_numeric($id) ? Media::get((int) $id) : null; return $m && ($m['kind'] === 'picture') === $picture ? $m['id'] : 0; };
        foreach (array_slice(array_values($in), 0, self::MOST) as $b) {
            if (!is_array($b)) continue;
            switch ($b['t'] ?? '') {
                case 'p':
                    $h = self::inline(is_string($b['h'] ?? null) ? $b['h'] : '');
                    if ($h !== '') $out[] = ['t' => 'p', 'h' => $h];
                    break;
                case 'h':
                    if (($x = $line($b['x'] ?? '', 200)) !== '') $out[] = ['t' => 'h', 'x' => $x];
                    break;
                case 'ul': case 'ol':
                    $i = array_values(array_filter(array_map(fn ($v) => is_string($v) ? self::inline($v) : '', array_slice(is_array($b['i'] ?? null) ? $b['i'] : [], 0, 200)), fn ($v) => $v !== ''));
                    if ($i) $out[] = ['t' => $b['t'], 'i' => $i];
                    break;
                case 'quote':
                    if (($x = $line($b['x'] ?? '', 600)) !== '') $out[] = ['t' => 'quote', 'x' => $x, 'by' => $line($b['by'] ?? '', 120)];
                    break;
                case 'pic':
                    if ($m = $has($b['m'] ?? 0, true)) $out[] = ['t' => 'pic', 'm' => $m, 'text' => $line($b['text'] ?? '', 400), 'credit' => $line($b['credit'] ?? '', 120), 'alt' => $line($b['alt'] ?? '', 300), 'wide' => (bool) ($b['wide'] ?? true)];
                    break;
                case 'video':
                    if ($m = $has($b['m'] ?? 0, false)) $out[] = ['t' => 'video', 'm' => $m, 'text' => $line($b['text'] ?? '', 400), 'credit' => $line($b['credit'] ?? '', 120)];
                    break;
                case 'gallery':
                    $i = [];
                    foreach (array_slice(is_array($b['i'] ?? null) ? $b['i'] : [], 0, 60) as $g) if (is_array($g) && $m = $has($g['m'] ?? 0, true)) $i[] = ['m' => $m, 'text' => $line($g['text'] ?? '', 400), 'credit' => $line($g['credit'] ?? '', 120)];
                    if ($i) $out[] = ['t' => 'gallery', 'title' => $line($b['title'] ?? '', 120), 'i' => $i];
            }
        }
        return $out;
    }

    /** Bold, italic, links and line breaks stay. Everything else becomes plain text. */
    public static function inline(string $h): string
    {
        $h = preg_replace(['~<!--.*?(-->|$)~s', '~<(script|style|title|template|svg)\b.*?(</\1\s*>|$)~is'], '', mb_substr($h, 0, 40000));
        $open = [];
        $skip = ['b' => 0, 'i' => 0, 'a' => 0];
        $out = '';
        foreach (preg_split('~(</?[a-zA-Z][^>]*>)~', $h, -1, PREG_SPLIT_DELIM_CAPTURE) as $n => $x) {
            if ($n % 2 === 0) { $out .= htmlspecialchars(preg_replace('/\s+/u', ' ', html_entity_decode($x, ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_NOQUOTES | ENT_SUBSTITUTE); continue; }
            preg_match('~^<(/?)([a-zA-Z0-9]+)~', $x, $m);
            $t = ['strong' => 'b', 'em' => 'i'][strtolower($m[2])] ?? strtolower($m[2]);
            if ($t === 'br') { $out .= '<br>'; continue; }
            if (!isset($skip[$t])) { if (in_array($t, ['p', 'div', 'li', 'tr', 'h1', 'h2', 'h3', 'td'], true)) $out .= ' '; continue; }
            if ($m[1] === '') {
                $to = $t === 'a' && preg_match('~\shref\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $x, $l) ? self::address(html_entity_decode($l[4] ?? $l[3] ?? $l[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
                if (in_array($t, $open, true) || ($t === 'a' && $to === '')) { $skip[$t]++; continue; }
                $open[] = $t;
                $out .= $t === 'a' ? '<a href="' . e($to) . '">' : "<$t>";
            } elseif ($skip[$t]) $skip[$t]--;
            elseif (in_array($t, $open, true)) do { $l = array_pop($open); $out .= "</$l>"; } while ($l !== $t);
        }
        while ($open) $out .= '</' . array_pop($open) . '>';
        do { $was = $out; $out = preg_replace(['~<(b|i)>(\s*)</\1>~', '~<a [^>]*>(\s*)</a>~', '~^(?:\s|<br>)+|(?:\s|<br>)+$~u'], ['$2', '$1', ''], $out); } while ($out !== $was);
        return trim(preg_replace('/ {2,}/', ' ', $out));
    }

    /** A web address, a mail address or a place on this site. Anything else is ''. */
    public static function address(string $a): string
    {
        $a = trim(preg_replace('/[\x00-\x20]+/', '', $a));
        if (strlen($a) > 2000 || preg_match('/["<>\\\\]/', $a)) return '';
        if (preg_match('~^https?://[^/?#\s]+\.?[^\s]*$~i', $a) || preg_match('~^mailto:[^\s@]+@[^\s@]+$~i', $a) || preg_match('~^/(?!/)~', $a) || preg_match('~^#[\w-]+$~', $a)) return $a;
        return preg_match('~^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(/\S*)?$~i', $a) ? "https://$a" : '';
    }

    /** @return list<int> every file in the text */
    public static function files(array $body): array
    {
        $l = [];
        foreach ($body as $b) { if (isset($b['m'])) $l[] = $b['m']; if ($b['t'] === 'gallery') array_push($l, ...array_column($b['i'], 'm')); }
        return array_values(array_unique($l));
    }

    public static function words(array $body): string
    {
        $w = [];
        foreach ($body as $b) $w[] = match ($b['t']) { 'p' => self::bare($b['h']), 'h' => $b['x'], 'quote' => "$b[x] $b[by]", 'ul', 'ol' => implode("\n", array_map(self::bare(...), $b['i'])), 'gallery' => $b['title'] . ' ' . implode(' ', array_column($b['i'], 'text')), default => $b['text'] };
        return implode("\n", $w);
    }

    private static function bare(string $h): string { return html_entity_decode(strip_tags(str_replace('<br>', ' ', $h)), ENT_QUOTES | ENT_HTML5, 'UTF-8'); }

    /** The small sign on the picture of an article: "v:192" for a video, "g:12" for a gallery. */
    public static function mark(array $body): string
    {
        foreach ($body as $b) if ($b['t'] === 'video') return 'v:' . (Media::get($b['m'])['seconds'] ?? 0);
        foreach ($body as $b) if ($b['t'] === 'gallery') return 'g:' . count($b['i']);
        return '';
    }

    /* ---------- as readers see it ---------- */

    private static function under(string $text, string $credit, string $kind): string { return $text === '' && $credit === '' ? '' : '<figcaption><i>' . e($text) . '</i>' . ($credit === '' ? '' : " <span>$kind: " . e($credit) . '</span>') . '</figcaption>'; }

    /** @param ?callable $spot gives the next ad for the text, or '' */
    public static function html(array $body, ?callable $spot = null): string
    {
        $load = self::files($body);
        Media::load($load);
        Media::load(array_map(fn ($id) => Media::get($id)['poster'] ?? 0, $load));
        $h = '';
        $since = 4;      // the first one stands after two paragraphs, the next ones after six more
        foreach ($body as $n => $b) {
            $h .= self::block($b);
            if ($b['t'] === 'p') $since++;
            if ($spot && $since >= 6 && $b['t'] === 'p' && in_array($body[$n + 1]['t'] ?? '', ['p', 'h'], true) && ($body[$n - 1]['t'] ?? 'p') === 'p' && !in_array($body[$n + 2]['t'] ?? '', $body[$n + 1]['t'] === 'h' ? ['pic', 'video', 'gallery', 'quote'] : [], true)) {
                $x = $spot();
                if ($x === '') $spot = null;
                $h .= $x;
                $since = 0;
            }
        }
        return $h;
    }

    private static function block(array $b): string
    {
        switch ($b['t']) {
            case 'p': return '<p>' . self::links($b['h']) . '</p>';
            case 'h': return '<h2>' . e($b['x']) . '</h2>';
            case 'ul': case 'ol': return "<$b[t]>" . implode('', array_map(fn ($i) => '<li>' . self::links($i) . '</li>', $b['i'])) . "</$b[t]>";
            case 'quote': return '<blockquote><p>' . e($b['x']) . '</p>' . ($b['by'] === '' ? '' : '<cite>' . e($b['by']) . '</cite>') . '</blockquote>';
        }
        if ($b['t'] === 'gallery') return self::gallery($b);
        if (!$m = Media::get($b['m'])) return '';
        if ($b['t'] === 'pic') {
            $alt = $b['alt'] ?: $m['alt'];
            return '<figure class="fig ' . ($b['wide'] ? 'film' : 'slim') . '"><div class="shot">' . Media::img($m, $b['wide'] ? '(max-width:1144px) 100vw, 1040px' : '(max-width:760px) 100vw, 680px', $alt, false, true) . '</div>' . self::under($b['text'], $b['credit'], 'Photo') . '</figure>';
        }
        $p = Media::poster($m);
        $far = Media::frame($m);
        return '<figure class="fig film"><div class="pic' . ($p ? '' : ' bare') . '">' . ($p ? Media::img($p, '(max-width:1144px) 100vw, 1040px') : '')
            . '<a class="play" href="' . e(Media::watch($m)) . '"' . ($far ? ' data-frame="' . e($far) . '" rel="noopener"' : ' data-file="' . ($m['ext'] === 'webm' ? 'video/webm' : 'video/mp4') . '"') . ' aria-label="Play video">' . Parts::icon('play', 16) . '</a>'
            . ($m['seconds'] ? '<span class="mark">' . length($m['seconds']) . '</span>' : ($far ? '<span class="mark">' . ($m['provider'] === 'vimeo' ? 'Vimeo' : 'YouTube') . '</span>' : '')) . '</div>' . self::under($b['text'], $b['credit'], 'Video') . '</figure>';
    }

    private static function gallery(array $b): string
    {
        $all = array_values(array_filter(array_map(fn ($g) => ($m = Media::get($g['m'])) ? [$m, $g] : null, $b['i'])));
        if (!$all) return '';
        $strip = '';
        foreach ($all as $n => [$m, $g]) $strip .= '<a href="' . e(Media::src($m, 1600)) . '"' . ($n ? '' : ' class="on" aria-current="true"') . ' aria-label="Picture ' . ($n + 1) . '" data-set="' . e(implode(', ', array_map(fn ($w) => app()->req->base . "/media/$m[file]-$w.$m[ext] {$w}w", explode(',', $m['widths'])))) . "\" data-at=\"$m[fx]% $m[fy]%\" data-alt=\"" . e($m['alt']) . '" data-text="' . e($g['text']) . '" data-by="' . e($g['credit']) . '">' . Media::img($m, '170px') . '</a>';
        [$m, $g] = $all[0];
        $count = count($all);
        return '<figure class="fig reel">' . ($b['title'] === '' ? '' : '<h2>' . e($b['title']) . '</h2>') . '<div class="pic">' . Media::img($m, '(max-width:1144px) 100vw, 1040px', $m['alt'])
            . ($count > 1 ? '<button class="step back" type="button" aria-label="Previous picture">' . Parts::icon('back', 24) . '</button><button class="step next" type="button" aria-label="Next picture">' . Parts::icon('next', 24) . '</button>' : '') . '</div>'
            . ($count > 1 ? "<div class=\"strip\">$strip</div>" : '') . '<figcaption>' . ($count > 1 ? "<b>1 of $count</b> " : '') . '<i>' . e($g['text']) . '</i> <span>' . ($g['credit'] === '' ? '' : 'Photo: ' . e($g['credit'])) . '</span></figcaption></figure>';
    }

    /** Links that leave the site say so to the browser. */
    private static function links(string $h): string
    {
        return preg_replace_callback('~<a href="([^"]*)">~', function ($m) {
            $a = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($a[0] === '/') return '<a href="' . e(app()->req->base . $a) . '">';
            return preg_match('~^https?:~i', $a) && !str_starts_with($a, app()->config['address']) ? "<a href=\"$m[1]\" rel=\"noopener\">" : $m[0];
        }, $h);
    }
}
