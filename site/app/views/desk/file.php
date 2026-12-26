<?php
use News\Pages\Parts;
use News\Site\Media;

$p = Media::poster($m);
$pic = $m['kind'] === 'picture';
?>
<div class="onefile"><div>
<?php if ($pic) { ?><div class="whole<?= $may ? ' aim' : '' ?>"><?= Media::img($m, '(max-width:900px) 100vw, 60vw', $m['alt'], false, true) ?><span class="focus" style="left:<?= $m['fx'] ?>%;top:<?= $m['fy'] ?>%"></span></div><?php if ($may) { ?><p class="hint">Press on what has to stay in view when the picture is cut.</p><?php } ?>
<?php } elseif ($m['provider'] === '') { ?><video class="whole" controls preload="metadata" src="<?= e(Media::file($m)) ?>"<?= $p ? ' poster="' . e(Media::src($p, 900)) . '"' : '' ?>></video><?php } else { ?><p><a class="btn" href="<?= e(Media::watch($m)) ?>" rel="noopener" target="_blank">Open on <?= $m['provider'] === 'vimeo' ? 'Vimeo' : 'YouTube' ?></a></p><?php } ?>
</div>
<div><form method="post" class="sheet" id="file"><?= form_key() ?><?php if ($pic) { ?><input type="hidden" name="fx" value="<?= $m['fx'] ?>"><input type="hidden" name="fy" value="<?= $m['fy'] ?>"><?php } ?><fieldset class="sheet"<?= $may ? '' : ' disabled' ?>><?= Parts::field('Name', 'name', $m['name'], 'maxlength="190"') . Parts::field('Text under it', 'words', $m['words'], 'maxlength="400"') . Parts::field($pic ? 'Photo by' : 'Video by', 'credit', $m['credit'], 'maxlength="120"') . ($pic ? Parts::field('What it shows, for people who cannot see it', 'alt', $m['alt'], 'maxlength="300"') : '') ?></fieldset><?php if ($may) { ?><p><button class="btn solid">Save</button></p><?php } ?></form>
<p class="hint"><?= $m['w'] ? "$m[w] by $m[h], " : '' ?>added <?= e(lcfirst(ago($m['made']))) ?><?= $who ? ' by ' . e($who['name']) : '' ?></p>
<?php if ($uses) { ?><h2>In these articles</h2><ul class="links"><?php foreach ($uses as $u) { ?><li><a href="<?= e(url("/desk/write/$u[id]")) ?>"><?= e($u['headline'] ?: 'Without a headline') ?></a></li><?php } ?></ul>
<?php } elseif ($gone) { ?><form method="post" action="<?= e(url("/desk/file/$m[id]/delete")) ?>"><?= form_key() ?><p><button class="btn" data-ask="Delete this file for good?">Delete</button></p></form><?php } ?></div></div>
