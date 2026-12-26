<?php
namespace News\Pages;

use News\Core\{Response, Stop};
use News\Site\{Articles, Body, Comments, Front, Groups, Likes, Media, Members, Search, Sections, Spots, Topics};

final class Reading
{
    private static function no(): int { return max(1, min(5000, app()->req->int('page', 1))); }

    public static function front(): string
    {
        $box = Spots::show('latest');
        $f = Front::build($box === '' ? 9 : 5);
        return Show::page('', view('front', $f + ['box' => $box]), ['about' => setting('line'), 'link' => full_url('/'), 'spots' => true]);
    }

    public static function section(string $slug): string
    {
        $s = Sections::find($slug) ?? throw new Stop(404);
        $p = self::no();
        $l = Articles::cards('a.section = ?', [$s['id']], limit: 17, offset: ($p - 1) * 16);
        if (!$l && $p > 1) throw new Stop(404);
        return Show::page($s['name'], view('section', ['s' => $s, 'list' => array_slice($l, 0, 16), 'more' => count($l) > 16, 'page' => $p]), ['on' => $s['id'], 'about' => $s['about'], 'link' => full_url("/$slug", $p > 1 ? ['page' => $p] : []), 'spots' => true, 'class' => "s-$s[id]"]);
    }

    /** A band with a title, and a plain list under it. */
    private static function band(string $title, string $over, array $l, bool $more, int $page, callable $link, string $none, array $o = []): string
    {
        return Show::page($title, "<header class=\"band deep\">$over</header><section class=\"under-band\">" . ($l ? Parts::lines($l, true, true) : ($none === '' ? '' : '<p class="deck">' . e($none) . '</p>')) . Parts::pages($page, $more, $link) . ($o['after'] ?? '') . '</section>', ['spots' => true] + $o);
    }

    public static function topic(string $slug): string
    {
        $t = Topics::find($slug) ?? throw new Stop(404);
        $p = self::no();
        $l = Articles::cards('a.id IN (SELECT article FROM {article_topics} WHERE topic = ?)', [$t['id']], limit: 21, offset: ($p - 1) * 20);
        if (!$l) throw new Stop(404);
        return self::band($t['name'], '<h1>' . e($t['name']) . '</h1>', array_slice($l, 0, 20), count($l) > 20, $p, fn ($n) => url("/topic/$slug", ['page' => $n]), '', ['link' => full_url("/topic/$slug", $p > 1 ? ['page' => $p] : [])]);
    }

    public static function search(): string
    {
        $q = app()->req->text('q', 100);
        $p = self::no();
        [$l, $more] = Search::articles($q, $p);
        return self::band($q === '' ? 'Search' : "Search: $q", view('search', ['q' => $q]), $l, $more, $p, fn ($n) => url('/search', ['q' => $q, 'page' => $n]), $q === '' ? '' : 'Nothing was found. Try other words.', ['hide' => true]);
    }

    public static function person(int $id): string|Response
    {
        $m = Members::get($id);
        if (!$m || $m['gone']) throw new Stop(404);
        if (app()->req->path !== Members::path($m)) return Response::go(Members::path($m), [], 301);
        $p = self::no();
        $l = Articles::cards('a.author = ? AND a.byline = ?', [$id, $m['name']], limit: 21, offset: ($p - 1) * 20);
        $talks = $p > 1 || !app()->settings->on('comments') ? [] : app()->db->all("SELECT c.id, c.text, c.made, a.id AS article, a.section, a.slug, a.headline FROM {comments} c JOIN {articles} a ON a.id = c.article WHERE c.member = ? AND c.state = 'live' AND a.comments_on <> 'off' AND " . Articles::live() . ' ORDER BY c.id DESC LIMIT 10', [$id]);
        $label = Groups::labels([$id])[$id] ?? '';
        return self::band($m['name'], '<h1>' . e($m['name']) . ($label === '' ? '' : ' <span class="badge">' . e($label) . '</span>') . '</h1><p class="by"><span>Here since ' . e(at($m['joined'])->format('F Y')) . '</span></p>' . ($m['about'] === '' ? '' : '<div class="deck">' . plain($m['about']) . '</div>'),
            array_slice($l, 0, 20), count($l) > 20, $p, fn ($n) => url(Members::path($m), ['page' => $n]), $talks ? '' : 'Nothing here yet.', ['after' => $talks ? view('said', ['talks' => $talks]) : '', 'hide' => !$l, 'link' => full_url(Members::path($m), $p > 1 ? ['page' => $p] : [])]);
    }

    public static function plain(string $slug): string
    {
        $p = app()->db->one('SELECT * FROM {pages} WHERE slug = ?', [$slug]) ?? throw new Stop(404);
        return Show::page($p['title'], '<article class="small-page words"><h1>' . e($p['title']) . '</h1>' . plain($p['text']) . '</article>', ['link' => full_url("/page/$slug")]);
    }

    public static function article(string $slug, int $id): string|Response
    {
        $a = Articles::get($id);
        if (!$a || $a['binned']) throw new Stop(404);
        if (!Articles::isLive($a)) {
            if (app()->me && Articles::maySee($a)) return Response::go("/desk/write/$id/preview");
            throw new Stop($a['state'] === 'down' ? 410 : 404);
        }
        if (app()->req->path !== Articles::path($a)) return Response::go(Articles::path($a), array_intersect_key(app()->req->get, ['sort' => 1, 'page' => 1]), 301);
        return self::show($a, Articles::doc($a, false));
    }

    /** Also for the preview, which shows no ads and takes no comments. */
    public static function show(array $a, array $d, bool $try = false): string
    {
        $s = Sections::get($d['section']);
        $lead = $d['lead'] ? Media::get($d['lead']) : null;
        $most = (int) setting('ads_most');
        $spots = !$try && $d['ads_on'] && Spots::wanted();
        $spot = function () use ($spots, $s, &$most) { return $spots && $most-- > 0 ? Spots::show('text', $s['id']) : ''; };
        $author = Members::get($a['author']);
        $talks = $try ? 'off' : Comments::state($a);
        $more = $try ? [] : Articles::cards('a.section = ? AND a.id <> ?', [$s['id'], $a['id']], limit: 3);
        usort($more, fn ($x, $y) => (bool) $y['lead'] <=> (bool) $x['lead']);
        $body = view('article', ['a' => $a, 'd' => $d, 's' => $s, 'lead' => $lead, 'try' => $try, 'body' => Body::html($d['body'], $spot), 'end' => $spots ? Spots::show('end', $s['id'], 0, 'end') : '', 'spots' => $spots,
            'writer' => $author && !$author['gone'] && $author['name'] === $d['byline'] ? $author : null, 'liked' => !$try && Likes::mine('a', $a['id']), 'more' => $more, 'talks' => $talks]);
        $o = ['on' => $s['id'], 'about' => $d['deck'], 'link' => full_url(Articles::path($a)), 'type' => 'article', 'spots' => $spots, 'hide' => $try, 'class' => "s-$s[id] art"];
        if ($lead) $o['image'] = Media::far($lead, 1200);
        if (!$try) {
            $json = ['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $d['headline'], 'description' => $d['deck'], 'datePublished' => gmdate('c', $a['published']), 'dateModified' => gmdate('c', max($a['published'], $a['updated'])), 'mainEntityOfPage' => $o['link'], 'articleSection' => $s['name'], 'author' => ['@type' => 'Person', 'name' => $d['byline'] ?: setting('name')], 'publisher' => ['@type' => 'Organization', 'name' => setting('name')]] + ($lead ? ['image' => [$o['image']]] : []);
            $o['head'] = '<script type="application/ld+json" nonce="' . app()->nonce . '">' . json_encode($json, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script><meta property="article:published_time" content="' . gmdate('c', $a['published']) . '">';
        }
        return Show::page($d['headline'] ?: 'Without a headline', $body, $o);
    }

    /* ---------- for machines ---------- */

    public static function rss(string $slug = ''): Response
    {
        $s = $slug === '' ? null : (Sections::find($slug) ?? throw new Stop(404));
        $l = Articles::cards($s ? 'a.section = ?' : '1 = 1', $s ? [$s['id']] : [], limit: 30);
        return Response::text(view('rss', ['s' => $s, 'list' => $l]), 'application/rss+xml');
    }

    public static function map(): Response
    {
        $x = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . e(full_url('/')) . '</loc></url>';
        foreach (Sections::all() as $s) $x .= '<url><loc>' . e(full_url("/$s[slug]")) . '</loc></url>';
        foreach (app()->db->all('SELECT a.id, a.section, a.slug, a.published, a.updated FROM {articles} a WHERE ' . Articles::live() . ' ORDER BY a.published DESC LIMIT 20000') as $a) $x .= '<url><loc>' . e(full_url(Articles::path($a))) . '</loc><lastmod>' . gmdate('Y-m-d\TH:i:s\Z', max($a['published'], $a['updated'])) . '</lastmod></url>';
        return Response::text("$x</urlset>", 'application/xml');
    }

    /** The first letter of the site's name, for the tab of the browser. */
    public static function icon(): Response
    {
        return Response::text('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="12" fill="#123047"/><text x="32" y="47" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="44" fill="#fff">' . e(mb_strtoupper(mb_substr(setting('name'), 0, 1))) . '</text></svg>', 'image/svg+xml');
    }

    public static function robots(): Response { return Response::text("User-agent: *\nDisallow: " . url('/desk') . "\nDisallow: " . url('/search') . "\nDisallow: " . url('/go/') . "\nSitemap: " . full_url('/sitemap.xml') . "\n"); }

    public static function adsText(): Response { $t = trim(setting('ads_txt')); return $t === '' ? throw new Stop(404) : Response::text("$t\n"); }

    /* ---------- small things ---------- */

    private static function back(string $to): string { return preg_match('~^/(?![/\\\\])[^\s\\\\]*$~u', $to) ? $to : '/'; }

    public static function mode(): Response
    {
        setcookie('mode', app()->req->text('to') === 'dark' ? 'dark' : 'light', ['expires' => now() + 86400 * 365, 'path' => app()->req->base . '/', 'samesite' => 'Lax']);
        return Response::go(self::back(app()->req->text('back')));
    }

    public static function go(int $id): Response { return Response::away(($l = Spots::press($id))[0] === '/' ? app()->req->base . $l : $l); }

    public static function shown(): Response { Spots::seen(explode(',', app()->req->text('ids', 200))); return new Response('', 204); }

    public static function askCookies(): string
    {
        $on = app()->req->cookie('ads');
        return Show::small('Ad cookies', '<p class="deck">Ad companies on this site may use cookies.' . ($on === '' ? '' : ($on === '1' ? ' You have allowed this.' : ' You have not allowed this.')) . '</p><form method="post" action="' . e(url('/ad-cookies')) . '" class="bar"><button class="btn solid" name="ads" value="1">Allow</button><button class="btn" name="ads" value="0">No</button></form>');
    }

    public static function setCookies(): Response
    {
        setcookie('ads', app()->req->text('ads') === '1' ? '1' : '0', ['expires' => now() + 86400 * 180, 'path' => app()->req->base . '/', 'samesite' => 'Lax']);
        return Response::go(self::back(app()->req->text('back')));
    }
}
