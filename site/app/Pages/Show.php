<?php
namespace News\Pages;

use News\Site\{Sections, Spots};

/** Whole pages. */
final class Show
{
    /** @param array{on?:int,about?:string,image?:string,link?:string,class?:string,js?:list<string>,hide?:bool,head?:string,spots?:bool,type?:string} $o */
    public static function page(string $title, string $body, array $o = []): string
    {
        $spots = ($o['spots'] ?? false) && Spots::wanted();
        $under = $spots ? Spots::show('menu', (int) ($o['on'] ?? 0)) : '';
        $class = $o['class'] ?? '';
        $main = str_contains($body, '<main') ? $body : "<main" . ($class ? " class=\"$class\"" : '') . ">$body</main>";
        $asks = $spots ? Spots::question() : '';
        return self::shell($title, Parts::head((int) ($o['on'] ?? 0)) . $under . $main . Parts::foot() . $asks, ['js' => ['core.js', 'site.js', ...($o['js'] ?? [])], 'code' => $spots ? Spots::code() : ''] + $o);
    }

    /** @param array<string, mixed> $o */
    public static function shell(string $title, string $body, array $o = []): string
    {
        $name = setting('name');
        $about = $o['about'] ?? '';
        $mode = Parts::mode();
        $meta = $about === '' ? '' : '<meta name="description" content="' . e($about) . '"><meta property="og:description" content="' . e($about) . '">';
        if (isset($o['link'])) $meta .= '<link rel="canonical" href="' . e($o['link']) . '"><meta property="og:url" content="' . e($o['link']) . '">';
        if (isset($o['image'])) $meta .= '<meta property="og:image" content="' . e($o['image']) . '"><meta name="twitter:card" content="summary_large_image">';
        if ($o['hide'] ?? false) $meta .= '<meta name="robots" content="noindex">';
        $css = implode('', array_map(fn ($c) => '<link rel="stylesheet" href="' . e(asset("css/$c")) . '">', ['site.css', ...($o['css'] ?? [])]));
        $js = implode('', array_map(fn ($j) => '<script src="' . e(asset("js/$j")) . '" defer></script>', $o['js'] ?? []));
        // before anything is drawn, so a dark page never flashes white
        $first = $mode === '' ? '<script nonce="' . app()->nonce . "\">if(matchMedia('(prefers-color-scheme:dark)').matches)document.documentElement.dataset.mode='dark'</script>" : '';
        return '<!doctype html><html lang="en"' . ($mode === 'dark' ? ' data-mode="dark"' : '') . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" href="' . e(url('/icon.svg')) . '"><title>' . e($title === $name || $title === '' ? $name : "$title - $name") . '</title>'
            . $first . '<meta property="og:title" content="' . e($title ?: $name) . '"><meta property="og:site_name" content="' . e($name) . '"><meta property="og:type" content="' . ($o['type'] ?? 'website') . '">' . $meta
            . '<link rel="alternate" type="application/rss+xml" title="' . e($name) . '" href="' . e(url('/rss')) . '"><link rel="preload" as="font" type="font/woff2" crossorigin href="' . e(app()->req->base . '/assets/fonts/CrimsonPro-Bold.woff2') . '">' . $css . '<style>' . Sections::css() . '</style>' . $js . ($o['head'] ?? '') . ($o['code'] ?? '')
            . '</head><body data-key="' . (app()->me ? app()->session->key() : '') . '" data-base="' . e(url('/x')) . '">' . $body . '</body></html>';
    }

    /** @param array<string, string> $typed what somebody had written, when the page was too old */
    public static function error(int $status, string $why, array $typed = []): string
    {
        $title = match ($status) { 401 => 'Sign in first', 403 => 'You may not do this', 404 => 'This page does not exist', 410 => 'This article was taken down', 419 => 'Send it once more', 413 => 'This is too big', 405 => 'This does not work here', 429 => 'One moment', default => 'This did not work' };
        $again = '';
        if ($typed) {
            foreach ($typed as $k => $v) $again .= $k === 'text' ? Parts::area('Your text', 'text', $v, 6) : '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
            $again = '<form method="post" class="sheet" action="' . e(url(app()->req->path)) . '">' . form_key() . $again . '<p><button class="btn solid">Send again</button></p></form>';
        }
        $why = in_array($why, ['', 'Sign in first.', 'You may not do this.'], true) ? '' : $why;
        return self::page($title, '<section class="small-page"><h1>' . $title . '</h1>' . ($why === '' ? '' : '<p class="deck">' . e($why) . '</p>') . $again . ($typed ? '' : '<p class="bar"><a class="btn solid" href="' . e(url('/')) . '">Front page</a>' . ($status === 404 ? '<a class="btn" href="' . e(url('/search')) . '">Search</a>' : '') . ($status === 401 ? '<a class="btn" href="' . e(url('/sign-in')) . '">Sign in</a>' : '') . '</p>') . '</section>', ['hide' => true]);
    }

    /** A small page with one form in it. */
    public static function small(string $title, string $body): string { return self::page($title, "<section class=\"small-page\"><h1>$title</h1>$body</section>", ['hide' => true]); }
}
