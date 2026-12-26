<?php
use News\Pages\Parts;
use News\Pages\Desk\Talks;
use News\Site\Sections;

$ask = fn (array $x) => array_filter($x + ['in' => $in, 'q' => $q, 'by' => $by ?: '']);
?>
<div class="sift"><nav class="kinds" aria-label="Show"><?php foreach (['waiting' => 'Waiting', 'all' => 'All', 'hidden' => 'Hidden'] as $k => $n) { ?><a<?= $k === $in ? ' class="on" aria-current="true"' : '' ?> href="<?= e(url('/desk/comments', ['in' => $k])) ?>"><?= $n ?></a><?php } ?></nav>
<form class="find" action="<?= e(url('/desk/comments')) ?>"><?php if (!(app()->config['pretty'] ?? false)) { ?><input type="hidden" name="site_at" value="/desk/comments"><?php } ?><input type="hidden" name="in" value="<?= e($in) ?>"><input type="search" name="q" value="<?= e($q) ?>" aria-label="Search comments" placeholder="Search"><button class="btn" aria-label="Search"><?= Parts::icon('find', 18) ?></button></form></div>
<?php if (!$list) { ?><p class="deck empty"><?= $in === 'waiting' ? 'Nothing is waiting.' : 'Nothing here.' ?></p><?php } ?>
<form method="post" action="<?= e(url('/desk/comments')) ?>"><?= form_key() ?><input type="hidden" name="in" value="<?= e($in) ?>"><input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="by" value="<?= $by ?: '' ?>"><input type="hidden" name="page" value="<?= $page ?>">
<ul class="stack talk-list"><?php foreach ($list as $c) { ?>
<li class="s-<?= $c['section'] ?>"><div><p class="who"><a href="<?= e(url('/desk/comments', ['in' => 'all', 'by' => $c['member']])) ?>"><b><?= e($c['who'] ?? '') ?></b></a><?= stamp($c['made']) ?><?php if ($c['state'] !== 'live') { ?><span class="state"><?= $c['state'] === 'hidden' ? 'Hidden' : (Talks::WHY[$c['why']] ?? 'Waiting') ?></span><?php } ?></p><div class="words"><?= plain($c['text']) ?></div><p class="meta"><a class="sec" href="<?= e(url($c['state'] === 'live' ? "/comment/$c[id]" : "/" . (Sections::get($c['section'])['slug'] ?? '') . "/$c[slug]-$c[article]")) ?>"><?= e($c['headline']) ?></a></p></div>
<div class="acts2"><?php if ($c['state'] !== 'live') { ?><button class="btn solid" name="do" value="live-<?= $c['id'] ?>"><?= $c['state'] === 'hidden' ? 'Show again' : 'Approve' ?></button><?php } ?><?php if ($c['state'] !== 'hidden') { ?><button class="btn" name="do" value="hidden-<?= $c['id'] ?>">Hide</button><?php } ?></div></li>
<?php } ?></ul>
<?php if ($in === 'waiting' && count($list) > 1) { ?><p class="bar"><input type="hidden" name="ids" value="<?= implode(',', array_column($list, 'id')) ?>"><button class="btn" name="do" value="live">Approve all <?= count($list) ?></button></p><?php } ?></form>
<?= Parts::pages($page, $more, fn ($n) => url('/desk/comments', $ask(['page' => $n]))) ?>
