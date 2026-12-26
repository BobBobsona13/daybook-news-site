<?php if (!$list) { ?><p class="deck empty">Nothing was reported.</p><?php } ?>
<form method="post" action="<?= e(url('/desk/comments')) ?>"><?= form_key() ?><input type="hidden" name="back" value="reports">
<ul class="stack talk-list"><?php foreach ($list as $c) { ?>
<li class="s-<?= $c['section'] ?>"><div><p class="who"><b><?= e($c['who'] ?? '') ?></b><?= stamp($c['made']) ?><?php if ($c['state'] !== 'live') { ?><span class="state"><?= $c['state'] === 'gone' ? 'Deleted' : ucfirst($c['state']) ?></span><?php } ?></p><div class="words"><?= plain($c['text']) ?></div><p class="meta"><a class="sec" href="<?= e(url("/comment/$c[id]")) ?>"><?= e($c['headline']) ?></a></p>
<ul class="why"><?php foreach ($why as $w) if ($w['comment'] === $c['id']) { ?><li><b><?= e($w['name'] ?? '') ?></b> <?= $w['why'] === '' ? 'reported it.' : e($w['why']) ?></li><?php } ?></ul></div>
<div class="acts2"><button class="btn solid" name="do" value="hidden-<?= $c['id'] ?>">Hide it</button><button class="btn" name="do" value="left-<?= $c['id'] ?>">Leave it</button></div></li>
<?php } ?></ul></form>
