<?php
use News\Pages\Parts;
use News\Site\Media;

$g = fn (string $k) => is_string($typed[$k] ?? null) ? $typed[$k] : ($typed && in_array($k, ['join', 'join_confirm'], true) ? '' : setting($k));
$m = (int) $g('logo') ? Media::get((int) $g('logo')) : null;
$zones = [];
foreach (\DateTimeZone::listIdentifiers() as $z) $zones[$z] = str_replace(['_', '/'], [' ', ', '], $z);
?>
<form method="post" class="sheet wide" action="<?= e(url('/desk/settings/site')) ?>"><?= form_key() ?>
<div class="pair"><?= Parts::field('Name', 'name', $g('name'), 'required maxlength="60"') . Parts::field('One line about it', 'line', $g('line'), 'maxlength="200" placeholder="Shown by search engines"') ?></div>
<div class="pair"><div class="field"><span>Logo</span><input type="hidden" name="logo" value="<?= (int) $g('logo') ?>"><div class="chosen logo-now" data-chosen><?= $m ? Media::img($m, '300px') : '' ?></div><p class="row1"><button type="button" class="btn" data-pick="picture">Pick a picture</button> <button type="button" class="btn" data-unpick<?= $m ? '' : ' hidden' ?>>Use the name</button></p></div><?= Parts::field('Largest video, in MB', 'video_mb', $g('video_mb'), 'min="1" max="8000"', 'number') ?></div>
<div class="pair"><?= Parts::pick('Time zone', 'timezone', $zones, $g('timezone')) ?><fieldset class="field"><legend>Clock</legend><?= Parts::dot('15:02', 'clock', '24', $g('clock') !== '12') . Parts::dot('3:02 pm', 'clock', '12', $g('clock') === '12') ?></fieldset></div>
<fieldset class="field"><legend>New members</legend><?= Parts::flip('People can join', 'join', $g('join') === '1') . Parts::flip('They confirm their email address first', 'join_confirm', $g('join_confirm') === '1') ?></fieldset>
<div class="save"><button class="btn solid">Save</button></div></form>
<?= view('desk/pick') ?>
