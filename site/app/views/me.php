<?php
use News\Pages\Parts;
use News\Site\Members;

$form = fn (string $part, string $in, string $button, string $class = '') => '<form method="post" class="sheet" action="' . e(url("/me/$part")) . '">' . form_key() . $in . "<p><button class=\"btn $class\">$button</button></p></form>";
$now = Parts::field('Your password', 'now', '', 'required autocomplete="current-password"', 'password');
?>
<section class="small-page account"><h1><?= e($m['name']) ?><?php if ($label !== '') { ?> <span class="badge"><?= e($label) ?></span><?php } ?></h1>
<?= Parts::bad($bad) . Parts::good($good) ?>
<?php if ($m['blocked']) { ?><p class="bad">You are blocked. You can read, but not write or like.<?= $m['blocked_why'] === '' ? '' : ' ' . e($m['blocked_why']) ?></p><?php } ?>
<?php if (!$m['confirmed']) { ?><div class="ask"><p>Your email address <?= e($m['mail']) ?> is not confirmed yet.</p><?= $form('again', '', 'Send the mail again') ?></div><?php } ?>
<p class="bar"><a class="btn" href="<?= e(url(Members::path($m))) ?>">Your page</a><?php if (News\Pages\Desk\Room::first()) { ?><a class="btn" href="<?= e(url('/desk')) ?>">Team</a><?php } ?><button class="btn" form="out">Sign out</button></p>
<form method="post" action="<?= e(url('/sign-out')) ?>" id="out"><?= form_key() ?></form>
<h2>Profile</h2>
<?= $form('profile', Parts::field('Name', 'name', $typed('name'), 'required maxlength="40"') . Parts::area('About you', 'about', $typed('about'), 3, 'maxlength="1000"'), 'Save', 'solid') ?>
<h2>Email</h2>
<?= $form('mail', Parts::field('Email', 'mail', $typed('mail'), 'required maxlength="190" autocomplete="email"', 'email') . $now, 'Change email') ?>
<h2>Password</h2>
<?= $form('password', $now . Parts::field('New password', 'password', '', 'required minlength="8" autocomplete="new-password"', 'password'), 'Change password') ?>
<?= $form('out', '', 'Sign out everywhere else') ?>
<?php if ((int) setting('founder') !== $m['id']) { ?><h2>Delete account</h2>
<p class="deck">Your comments stay without your name. This cannot be undone.</p>
<?= $form('delete', $now . Parts::tick('Delete my account', 'sure', false), 'Delete account') ?><?php } ?>
</section>
