<?php
use News\Pages\Parts;
use News\Site\Spots;

$top = $page === 1 ? array_slice($list, 0, 1) : [];
$three = $page === 1 && count($list) > 3 ? array_slice($list, 1, 3) : [];
$rest = array_slice($list, count($top) + count($three));
?>
<header class="band"><h1><?= e($s['name']) ?></h1><?php if ($s['about'] !== '') { ?><p class="deck"><?= e($s['about']) ?></p><?php } ?></header>
<section class="under-band">
<?php if (!$list) { ?><p class="deck">Nothing here yet.</p><?php } ?>
<?php if ($top) { ?><div class="first"><?= Parts::story($top[0], ['deck' => true, 'sec' => false, 'cls' => 'main', 'pic' => '(max-width:720px) 100vw, 62vw', 'h' => 'h2']) ?></div><?php } ?>
<?php if ($three) { ?><div class="trio"><?php foreach ($three as $a) echo Parts::story($a, ['deck' => true, 'sec' => false, 'h' => 'h2']); ?></div><?php } ?>
<?php if ($rest) echo Parts::lines($rest, false, true, $s['id']); ?>
<?= Parts::pages($page, $more, fn ($n) => url("/$s[slug]", $n > 1 ? ['page' => $n] : [])) ?>
</section>
