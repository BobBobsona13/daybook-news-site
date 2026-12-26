<?php
use News\Pages\Parts;
use News\Site\{Colour, Sections};

$all = Sections::all();
$v = ($typed ?: $one) ?? [];
$c = $v['colour'] ?? Colour::START[count($all) % count(Colour::START)];
?>
<div class="two"><div><form method="post" action="<?= e(url('/desk/sections')) ?>"><?= form_key() ?><ol class="order" data-sort><?php foreach ($all as $s) { ?><li class="s-<?= $s['id'] ?>"><input type="hidden" name="ids[]" value="<?= $s['id'] ?>"><a class="chip<?= $one && $one['id'] === $s['id'] ? ' on" aria-current="true' : '' ?>" href="<?= e(url('/desk/sections', ['id' => $s['id']])) ?>"><?= e($s['name']) ?></a><span class="count"><?= number_format($count[$s['id']] ?? 0) ?></span><span class="moves"><button type="button" data-move="-1" aria-label="<?= e($s['name']) ?> up"><?= Parts::icon('up', 18) ?></button><button type="button" data-move="1" aria-label="<?= e($s['name']) ?> down"><?= Parts::icon('down', 18) ?></button></span></li><?php } ?></ol><button class="btn solid" name="do" value="sort" data-sorted hidden>Save order</button></form></div>
<?php if ($one || $new) { ?><div><form class="sheet" method="post" action="<?= e(url('/desk/sections')) ?>"><?= form_key() ?><input type="hidden" name="id" value="<?= $one['id'] ?? 0 ?>"><h2><?= $one ? e($one['name']) : 'New section' ?></h2>
<?= Parts::field('Name', 'name', $v['name'] ?? '', 'required maxlength="60"') ?>
<div class="field"><span>Colour</span><div class="colours"><?php foreach (Colour::START as $x) { ?><button type="button" data-colour="<?= $x ?>" style="background:<?= $x ?>" aria-label="Colour <?= $x ?>"></button><?php } ?><input type="color" name="colour" value="<?= e($c) ?>" aria-label="Own colour"></div><p class="hint">Any colour works. The site picks shades of it that can be read.</p></div>
<?= Parts::area('Short text', 'about', $v['about'] ?? '', 2, 'maxlength="300"') ?>
<div class="save"><button class="btn solid"><?= $one ? 'Save' : 'Add' ?></button></div></form>
<?php if ($one && count($all) > 1) { ?><form class="sheet gap" method="post" action="<?= e(url('/desk/sections')) ?>"><?= form_key() ?><input type="hidden" name="id" value="<?= $one['id'] ?>"><h2>Delete</h2><?= Parts::pick('Its articles go to', 'to', array_column(array_filter($all, fn ($s) => $s['id'] !== $one['id']), 'name', 'id'), 0) ?><div class="save"><button class="btn" name="do" value="delete" data-ask="Delete this section?">Delete section</button></div></form><?php } ?></div><?php } ?></div>
