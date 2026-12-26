<?php
use News\Pages\Parts;

$ask = fn (array $x) => array_filter($x + ['in' => $in, 'q' => $q]);
?>
<div class="sift"><nav class="kinds" aria-label="Show"><?php foreach (['' => 'All', 'team' => 'Team', 'blocked' => 'Blocked', 'unconfirmed' => 'Not confirmed'] as $k => $n) { ?><a<?= $k === $in ? ' class="on" aria-current="true"' : '' ?> href="<?= e(url('/desk/members', $ask(['in' => $k, 'q' => '']))) ?>"><?= $n ?></a><?php } ?></nav>
<form class="find" action="<?= e(url('/desk/members')) ?>"><?php if (!(app()->config['pretty'] ?? false)) { ?><input type="hidden" name="site_at" value="/desk/members"><?php } ?><input type="hidden" name="in" value="<?= e($in) ?>"><input type="search" name="q" value="<?= e($q) ?>" aria-label="Search members" placeholder="Search"><button class="btn" aria-label="Search"><?= Parts::icon('find', 18) ?></button></form></div>
<?php if (!$list) { ?><p class="deck empty">Nobody was found.</p><?php } ?>
<ul class="stack plainer"><?php foreach ($list as $m) { ?><li><div><h2><a href="<?= e(url("/desk/member/$m[id]")) ?>"><?= e($m['name']) ?></a></h2><p class="meta"><?php foreach ($groups[$m['id']] ?? [] as $g) { ?><span class="badge"><?= e($g) ?></span><?php } ?><?php if ($m['blocked']) { ?><span class="state">Blocked</span><?php } if (!$m['confirmed']) { ?><span class="state">Not confirmed</span><?php } ?><span>Joined <?= e(day($m['joined'])) ?></span><?php if ($m['seen']) { ?><span>Last here <?= e(lcfirst(ago($m['seen']))) ?></span><?php } ?></p></div></li><?php } ?></ul>
<?= Parts::pages($page, $more, fn ($n) => url('/desk/members', $ask(['page' => $n]))) ?>
