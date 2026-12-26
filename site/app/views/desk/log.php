<?php use News\Pages\Parts; ?>
<ul class="stack plainer gap"><?php foreach ($list as $l) { ?><li><div><p><b><?= e($l['what']) ?></b><?= $l['about'] === '' ? '' : ' ' . e($l['about']) ?></p><p class="meta"><span><?= e($l['name'] ?? '') ?></span><?= stamp($l['at'], moment($l['at'])) ?></p></div></li><?php } ?></ul>
<?php if (!$list) { ?><p class="deck empty">Nothing here yet.</p><?php } ?>
<?= Parts::pages($page, $more, fn ($n) => url('/desk/log', ['page' => $n])) ?>
