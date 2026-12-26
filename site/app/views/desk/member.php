<?php
use News\Pages\Parts;
use News\Site\{Groups, Members};

$form = fn (string $in) => '<form method="post" class="sheet">' . form_key() . $in . '</form>';
$me = $m['id'] === me()['id'];
?>
<p class="bar"><a class="btn" href="<?= e(url(Members::path($m))) ?>">Their page</a><?php if (can('hide') && $n['comments']) { ?><a class="btn" href="<?= e(url('/desk/comments', ['in' => 'all', 'by' => $m['id']])) ?>"><?= count_words($n['comments'], 'comment', 'comments') ?></a><?php } ?></p>
<div class="pair gap"><div><h2>Groups</h2><?php
$h = '';
foreach ($all as $g) $h .= Parts::tick(e($g['name']), 'groups[]', in_array($g['id'], $has, true), (string) $g['id'], can('give_groups') && $may && Groups::under($g) ? '' : 'disabled');
echo $form("<div>$h</div>" . (can('give_groups') && $may ? '<p><button class="btn solid" name="do" value="groups">Save</button></p>' : ''));
?></div>
<div><h2>Account</h2><ul class="facts"><?php if (can('settings')) { ?><li><?= e($m['mail']) ?></li><?php } ?><li><?= $m['confirmed'] ? 'Email confirmed' : 'Email not confirmed' ?></li><li>Joined <?= e(day($m['joined'])) ?></li><li><?= count_words($n['articles'], 'article', 'articles') ?></li></ul>
<?php if (!$m['confirmed'] && $may) echo $form('<p><button class="btn" name="do" value="confirm">Confirm it by hand</button></p>'); ?>
<?php if (can('block') && $may && !$me) { ?><h2 class="gap"><?= $m['blocked'] ? 'Blocked' : 'Block' ?></h2><?php if ($m['blocked']) { ?><?= $m['blocked_why'] === '' ? '' : '<p class="deck">' . e($m['blocked_why']) . '</p>' ?><?= $form('<p><button class="btn solid" name="do" value="unblock">Unblock</button></p>') ?><?php } else echo $form(Parts::field('Reason', 'why', '', 'maxlength="300" placeholder="They can read it"') . '<p><button class="btn" name="do" value="block">Block</button></p>'); } ?>
<?php if (can('settings') && $may && !$me && (int) setting('founder') !== $m['id']) { ?><h2 class="gap">Delete</h2><p class="deck">Their comments stay without the name.</p><?= $form('<p><button class="btn" name="do" value="erase" data-ask="Delete this account for good?">Delete account</button></p>') ?><?php } ?>
</div></div>
