<?php
use News\Pages\Parts;
use News\Pages\Desk\Front;
use News\Site\Sections;
?>
<form method="post" class="sheet wide" action="<?= e(url('/desk/front')) ?>"><?= form_key() ?>
<fieldset><h2>Top</h2><p class="hint first">What you pick stays there until you change it. The rest is always the newest.</p><div class="pair"><?= Parts::pick('Big article', 'lead', [0 => 'The newest'] + $names, $f['lead']) ?><?php foreach ($f['three'] as $i => $id) echo Parts::pick(['Under it, left', 'Under it, middle', 'Under it, right'][$i], 'three[]', [0 => 'The newest'] + $names, $id); ?></div></fieldset>
<div class="pair"><fieldset><h2>Sections</h2><ol class="order" data-sort><?php foreach ($order as $id) { $s = Sections::get($id); ?><li class="s-<?= $id ?>"><input type="hidden" name="rows[]" value="<?= $id ?>"><?= Parts::flip('<b class="chip">' . e($s['name']) . '</b>', 'on[]', !in_array($id, $f['off'], true), '', (string) $id) ?><span class="moves"><button type="button" data-move="-1" aria-label="<?= e($s['name']) ?> up"><?= Parts::icon('up', 18) ?></button><button type="button" data-move="1" aria-label="<?= e($s['name']) ?> down"><?= Parts::icon('down', 18) ?></button></span></li><?php } ?></ol><p class="hint">A section without other articles is left out.</p></fieldset>
<fieldset><h2>Parts</h2><?php foreach (Front::PARTS as $k => $n) echo Parts::flip($n, "parts[$k]", $f['parts'][$k]); ?></fieldset></div>
<div class="save"><button class="btn solid">Save</button></div></form>
