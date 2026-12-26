<?php
use News\Pages\Parts;
use News\Site\Media;

$ask = fn (array $x) => array_filter($x + ['kind' => $kind, 'q' => $q, 'mine' => $mine ? 1 : '']);
?>
<div class="sift"><nav class="kinds" aria-label="Show"><?php foreach (['' => 'All', 'picture' => 'Pictures', 'video' => 'Videos'] as $k => $n) { ?><a<?= $k === $kind && !$mine ? ' class="on" aria-current="true"' : '' ?> href="<?= e(url('/desk/files', $ask(['kind' => $k, 'mine' => '']))) ?>"><?= $n ?></a><?php } ?><a<?= $mine ? ' class="on" aria-current="true"' : '' ?> href="<?= e(url('/desk/files', $ask(['mine' => 1, 'kind' => '']))) ?>">Mine</a></nav>
<form class="find" action="<?= e(url('/desk/files')) ?>"><?php if (!(app()->config['pretty'] ?? false)) { ?><input type="hidden" name="site_at" value="/desk/files"><?php } ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php if ($mine) { ?><input type="hidden" name="mine" value="1"><?php } ?><input type="search" name="q" value="<?= e($q) ?>" aria-label="Search files" placeholder="Search"><button class="btn" aria-label="Search"><?= Parts::icon('find', 18) ?></button></form></div>
<div id="coming"></div>
<?php if (!$list) { ?><p class="deck empty"><?= $q !== '' ? 'Nothing was found.' : 'Nothing here yet.' ?></p><?php } ?>
<div class="shelf"><?php foreach ($list as $m) { $p = Media::poster($m); ?><a href="<?= e(url("/desk/file/$m[id]")) ?>"><span class="pic"><?= $p ? Media::img($p, '240px') : '' ?><?php if ($m['kind'] !== 'picture') { ?><span class="mark"><?= Parts::icon('play', 14) . ($m['seconds'] ? length($m['seconds']) : ($m['provider'] === 'youtube' ? 'YouTube' : ($m['provider'] === 'vimeo' ? 'Vimeo' : 'Video'))) ?></span><?php } ?></span><b><?= e($m['words'] ?: $m['name']) ?></b></a><?php } ?></div>
<?= Parts::pages($page, $more, fn ($n) => url('/desk/files', $ask(['page' => $n]))) ?>
