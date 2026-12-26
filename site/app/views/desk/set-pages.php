<?php
use News\Pages\Parts;

$list = app()->db->all('SELECT * FROM {pages} ORDER BY place, id');
$id = app()->req->int('id');
$one = null;
foreach ($list as $p) if ($p['id'] === $id) $one = $p;
$v = $typed ?: ($one ?? ($list && !app()->req->on('new') ? ($one = $list[0]) : []));
?>
<div class="two gap"><div><ul class="groups"><?php foreach ($list as $p) { ?><li><a<?= $one && $p['id'] === $one['id'] ? ' class="on" aria-current="true"' : '' ?> href="<?= e(url('/desk/settings/pages', ['id' => $p['id']])) ?>"><b><?= e($p['title']) ?></b></a></li><?php } ?></ul><p><a class="btn" href="<?= e(url('/desk/settings/pages', ['new' => 1])) ?>"><?= Parts::icon('plus', 16) ?>New page</a></p></div>
<form class="sheet" method="post" action="<?= e(url('/desk/settings/pages')) ?>"><?= form_key() ?><input type="hidden" name="id" value="<?= $one['id'] ?? 0 ?>"><?= Parts::field('Title', 'title', $v['title'] ?? '', 'required maxlength="80"') . Parts::area('Text', 'text', $v['text'] ?? '', 14) . Parts::flip('Link at the bottom of every page', 'foot', $v ? (bool) ($v['foot'] ?? false) : true) ?>
<div class="save two"><button class="btn solid" name="do" value="save"><?= $one ? 'Save' : 'Add' ?></button><?php if ($one) { ?><a class="btn" href="<?= e(url("/page/$one[slug]")) ?>">See it</a><button class="btn" name="do" value="delete" formnovalidate data-ask="Delete this page?">Delete</button><?php } ?></div></form></div>
