<?php
namespace News\Site;

use News\Core\{Request, Stop};

/** Pictures are drawn anew in a few widths, so nothing hidden in the file gets onto the site. */
final class Picture
{
    public const WIDTHS = [480, 960, 1600, 2400];
    private const DOTS = 80_000_000;

    /** @return array{file:string,ext:string,widths:string,w:int,h:int,moves:bool,bytes:int} */
    public static function store(string $from): array
    {
        $kind = @getimagesize($from);
        if (!$kind) {
            $s = (string) @file_get_contents($from, false, null, 4, 8);
            throw new Stop(422, preg_match('/^ftyp(hei|hev|mif|msf)/', $s) ? 'This picture is in the HEIC format. Save it as JPG first.' : 'This is not a picture we can read. Use JPG, PNG, WebP or GIF.');
        }
        [$w, $h, $type] = $kind;
        $open = match ($type) { IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif', default => '' };
        if ($open === '' || !function_exists($open)) throw new Stop(422, 'Use a picture in JPG, PNG, WebP or GIF.');
        if ($w < 1 || $h < 1 || $w * $h > self::DOTS || !self::room($w, $h)) throw new Stop(422, 'This picture is too big for this server. Make it smaller first, about 4000 pixels wide.');
        // half a WebP file ends the whole page in older PHP
        if ($type === IMAGETYPE_WEBP && (unpack('V', (string) file_get_contents($from, false, null, 4, 4))[1] ?? 0) + 8 > filesize($from)) throw new Stop(422, 'This picture is broken.');
        patient(120);
        $turn = $type === IMAGETYPE_JPEG ? self::turn($from) : 1;
        $im = @$open($from);
        if (!$im) throw new Stop(422, 'This picture is broken.');
        if (!imageistruecolor($im)) imagepalettetotruecolor($im);
        // small first, then upright: turning a big photo needs twice the memory
        $side = in_array($turn, [5, 6, 7, 8], true);
        $most = max(self::WIDTHS);
        if (($side ? $h : $w) > $most) $im = self::size($im, $side ? (int) round($w * $most / $h) : $most, $side ? $most : (int) round($h * $most / $w));
        $im = self::upright($im, $turn);
        [$w, $h] = [imagesx($im), imagesy($im)];
        $r = random_bytes(12);
        $file = bin2hex($r[0]) . '/' . rtrim(strtr(base64_encode($r), '+/', 'ab'), '=');
        self::folder(dirname(app()->media($file)));
        $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
        $all = array_values(array_filter(self::WIDTHS, fn ($x) => $x < $w * .92));
        $all[] = min($w, $most);
        $bytes = 0;
        foreach (array_reverse($all) as $x) {
            if ($x < imagesx($im)) $im = self::size($im, $x, max(1, (int) round($h * $x / $w)));
            $to = app()->media("$file-$x.$ext");
            imagesavealpha($im, true);
            $ok = $ext === 'webp' ? imagewebp($im, $to, 82) : imagejpeg(self::flat($im), $to, 85);
            if (!$ok || !@filesize($to)) throw new \RuntimeException('The picture could not be written.');
            $bytes += filesize($to);
        }
        $moves = $type === IMAGETYPE_GIF && Gif::copy($from, app()->media("$file.gif")) === true;
        return ['file' => $file, 'ext' => $ext, 'widths' => implode(',', $all), 'w' => $w, 'h' => $h, 'moves' => $moves, 'bytes' => $bytes + ($moves ? filesize(app()->media("$file.gif")) : 0)];
    }

    public static function folder(string $d): void { if (!is_dir($d) && !@mkdir($d, 0755, true) && !is_dir($d)) throw new \RuntimeException("The folder $d cannot be written."); }

    private static function room(int $w, int $h): bool
    {
        $need = (int) ($w * $h * 4.2 + 2400 * 2400 * 9) + memory_get_usage() + (16 << 20);
        $has = Request::bytes('memory_limit');
        if ($has <= 0 || $has >= $need) return true;
        return @ini_set('memory_limit', (string) $need) !== false && Request::bytes('memory_limit') >= $need;
    }

    private static function size(\GdImage $im, int $w, int $h): \GdImage
    {
        $to = imagecreatetruecolor($w, $h);
        imagealphablending($to, false);
        imagecopyresampled($to, $im, 0, 0, 0, 0, $w, $h, imagesx($im), imagesy($im));
        return $to;
    }

    private static function flat(\GdImage $im): \GdImage
    {
        $to = imagecreatetruecolor(imagesx($im), imagesy($im));
        imagefill($to, 0, 0, 0xffffff);
        imagecopy($to, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
        return $to;
    }

    private static function upright(\GdImage $im, int $turn): \GdImage
    {
        if (in_array($turn, [2, 5, 7, 4], true)) imageflip($im, $turn === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        $by = match ($turn) { 3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90, default => 0 };
        return $by ? (imagerotate($im, $by, 0) ?: $im) : $im;
    }

    /** How the camera was held, 1 to 8. */
    public static function turn(string $file): int
    {
        $d = (string) file_get_contents($file, false, null, 0, 1 << 17);
        for ($i = 2; $i + 4 < strlen($d) && $d[$i] === "\xFF";) {
            $n = unpack('n', $d, $i + 2)[1];
            if ($d[$i + 1] === "\xE1" && substr($d, $i + 4, 6) === "Exif\0\0") {
                $t = substr($d, $i + 10, $n - 8);
                if (strlen($t) < 14) return 1;
                $s = $t[0] === 'I' ? 'v' : 'n';
                $l = $t[0] === 'I' ? 'V' : 'N';
                $at = unpack($l, $t, 4)[1];
                if ($at + 2 > strlen($t)) return 1;
                for ($k = 0, $c = unpack($s, $t, $at)[1]; $k < $c && $at + 14 + $k * 12 <= strlen($t); $k++) if (unpack($s, $t, $at + 2 + $k * 12)[1] === 0x0112) { $v = unpack($s, $t, $at + 10 + $k * 12)[1]; return $v >= 1 && $v <= 8 ? $v : 1; }
                return 1;
            }
            if ($d[$i + 1] === "\xDA") break;
            $i += 2 + $n;
        }
        return 1;
    }
}
