<?php
use News\Pages\Parts;
use News\Pages\Desk\Write;
use News\Site\{Articles, Media, Sections};

$ask = fn (array $x) => array_filter($x + ['in' => $in, 'q' => $q, 'mine' => $mine ? 1 : '']);
?>
<div class="sift"><nav class="kinds" aria-label="Show"><?php foreach ($lists as $k => $n) { ?><a<?= $k === $in ? ' class="on" aria-current="true"' : '' ?> href="<?= e(url('/desk/articles', $ask(['in' => $k, 'q' => '']))) ?>"><?= $n ?></a><?php } ?></nav>
<form class="find" action="<?= e(url('/desk/articles')) ?>"><?php if (!(app()->config['pretty'] ?? false)) { ?><input type="hidden" name="site_at" value="/desk/articles"><?php } ?><input type="hidden" name="in" value="<?= e($in) ?>"><input type="search" name="q" value="<?= e($q) ?>" aria-label="Search articles" placeholder="Search"><button class="btn" aria-label="Search"><?= Parts::icon('find', 18) ?></button></form></div>
<?php if (setting('example') === '1' && can('settings') && $in === '' && $page === 1) { ?><form class="note" method="post" action="<?= e(url('/desk/articles/examples')) ?>"><?= form_key() ?><p>The example articles are still here.</p><button class="btn" data-ask="Delete all example articles?">Delete them</button></form><?php } ?>
<?php if (!$list) { ?><p class="deck empty"><?= $q !== '' ? 'Nothing was found.' : 'Nothing here.' ?></p><?php } ?>
<ul class="stack"><?php foreach ($list as $a) { $d = $a['now']; $m = $d['lead'] ? Media::get($d['lead']) : null; $s = Sections::get($d['section']); ?>
<li class="s-<?= $d['section'] ?>"><a class="thumb" tabindex="-1" aria-hidden="true" href="<?= e(url("/desk/write/$a[id]")) ?>"><?= $m ? Media::img($m, '110px') : Parts::icon('words', 26) ?></a><div><h2><a href="<?= e(url("/desk/write/$a[id]")) ?>"><?= e($d['headline'] ?: 'Without a headline') ?></a></h2><p class="meta"><span class="sec"><?= e($s['name'] ?? '') ?></span><?php if ($d['byline'] !== '') { ?><span><?= e($d['byline']) ?></span><?php } ?><span class="state"><?= e(Write::word($a)) ?></span><?= stamp($a['state'] === 'live' && !$a['binned'] && $a['published'] <= now() ? $a['published'] : $a['changed']) ?></p></div><?php if (Articles::isLive($a)) { ?><a class="btn" href="<?= e(url(Articles::path($a))) ?>">See it</a><?php } ?></li>
<?php } ?></ul>
<?= Parts::pages($page, $more, fn ($n) => url('/desk/articles', $ask(['page' => $n]))) ?>
