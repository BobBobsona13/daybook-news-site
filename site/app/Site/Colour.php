<?php
namespace News\Site;

/** One colour per section is picked. Everything else is worked out from it, so any colour stays readable. */
final class Colour
{
    private const DAY = ['page' => '#ffffff', 'soft' => '#566471', 'ink' => '#15212c'], NIGHT = ['page' => '#14202a', 'soft' => '#a3b1bc'];
    /** For new sections, one after the other. */
    public const START = ['#1d4f91', '#7a4a12', '#0c6a4c', '#0a6c80', '#5a3b9c', '#c23b12', '#9d1b55', '#2f6b1f', '#8a5a00', '#3d4f9f', '#a0302f', '#25646e'];

    private static function rgb(string $h): array { return array_map(fn ($i) => hexdec(substr($h, $i, 2)), [1, 3, 5]); }

    private static function light(string $h): float
    {
        [$r, $g, $b] = array_map(fn ($v) => ($v /= 255) <= .04045 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4, self::rgb($h));
        return .2126 * $r + .7152 * $g + .0722 * $b;
    }

    public static function contrast(string $a, string $b): float { $x = [self::light($a), self::light($b)]; return (max($x) + .05) / (min($x) + .05); }

    private static function mix(string $a, string $b, float $n): string
    {
        [$x, $y] = [self::rgb($a), self::rgb($b)];
        return '#' . implode('', array_map(fn ($i) => str_pad(dechex((int) floor($x[$i] + ($y[$i] - $x[$i]) * $n + .5)), 2, '0', STR_PAD_LEFT), [0, 1, 2]));
    }

    private static function until(string $c, string $to, array $on): string
    {
        for ($i = 0; $i <= 50; $i++) { $m = self::mix($c, $to, $i * .02); if (min(array_map(fn ($b) => self::contrast($m, $b), $on)) >= 4.8) return $m; }
        return $to;
    }

    private static function wash(array $mode, string $c, int $most): string
    {
        for ($i = $most; $i > 0; $i--) { $t = self::mix($mode['page'], $c, $i / 100); if (self::contrast($mode['soft'], $t) >= 4.5) return $t; }
        return $mode['page'];
    }

    public static function valid(string $c): bool { return (bool) preg_match('/^#[0-9a-f]{6}$/', $c); }

    /** @return array{c:string,on:string,t:string,k:string,nt:string,nk:string} */
    public static function shades(string $c): array
    {
        $day = self::wash(self::DAY, $c, 9);
        $night = self::wash(self::NIGHT, $c, 22);
        return ['c' => $c, 'on' => self::contrast($c, '#ffffff') >= 4.5 ? '#ffffff' : (self::contrast($c, self::DAY['ink']) >= 4.5 ? self::DAY['ink'] : '#000000'),
            't' => $day, 'k' => self::until($c, '#000000', ['#ffffff', $day]), 'nt' => $night, 'nk' => self::until($c, '#ffffff', [self::NIGHT['page'], $night])];
    }

    /** @param list<array{id:int,colour:string}> $sections */
    public static function rules(array $sections): string
    {
        $css = '';
        foreach ($sections as $s) {
            $x = self::shades($s['colour']);
            $css .= ".s-$s[id]{--c:$x[c];--on:$x[on];--k:$x[k];--t:$x[t]}[data-mode=dark] .s-$s[id]{--k:$x[nk];--t:$x[nt]}";
        }
        return $css;
    }
}
