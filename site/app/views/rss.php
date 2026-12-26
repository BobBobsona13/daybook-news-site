<?php
use News\Site\{Articles, Media, Sections};

$x = fn ($s) => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel>
<title><?= $x(setting('name') . ($s ? ": $s[name]" : '')) ?></title><link><?= $x(full_url($s ? "/$s[slug]" : '/')) ?></link><description><?= $x($s ? $s['about'] : setting('line')) ?></description>
<atom:link href="<?= $x(full_url($s ? "/rss/$s[slug]" : '/rss')) ?>" rel="self" type="application/rss+xml"/>
<?php foreach ($list as $a) { $m = $a['lead'] ? Media::get($a['lead']) : null; ?>
<item><title><?= $x($a['headline']) ?></title><link><?= $x(full_url(Articles::path($a))) ?></link><guid isPermaLink="false"><?= $x(app()->config['address'] . "#$a[id]") ?></guid><pubDate><?= gmdate('D, d M Y H:i:s', $a['published']) ?> GMT</pubDate><category><?= $x(Sections::get($a['section'])['name'] ?? '') ?></category><?php if ($a['byline'] !== '') { ?><dc:creator><?= $x($a['byline']) ?></dc:creator><?php } ?><description><?= $x($a['deck']) ?></description><?php if ($m && $m['ext'] === 'webp') { ?><enclosure url="<?= $x(Media::far($m, 900)) ?>" type="image/webp" length="0"/><?php } ?></item>
<?php } ?>
</channel></rss>
