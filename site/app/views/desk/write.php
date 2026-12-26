<?php
use News\Pages\{Parts};
use News\Pages\Desk\Write;
use News\Site\{Articles, Members};

/** @var array $a @var array $d @var bool $write @var bool $publish @var array $sections @var string $bad */
$I = Parts::icon(...);
$live = Articles::isLive($a);
$planned = $a['state'] === 'live' && !$live && !$a['binned'];
$waits = $a['state'] === 'waiting' || $a['work_state'] === 'waiting';
$work = $a['work'] !== null;
$own = $a['author'] === me()['id'];
$do = fn (string $what, string $word, string $class = 'btn', string $more = '') => "<button class=\"$class\" name=\"do\" value=\"$what\" form=\"act\" $more>$word</button>";
$off = $write ? '' : ' disabled';
?>
<form id="act" method="post" action="<?= e(url("/desk/write/$a[id]/do")) ?>"><?= form_key() ?></form>
<div class="paper" id="paper"><form class="sheet page s-<?= $d['section'] ?>" id="page" autocomplete="off">
<?= Parts::bad($bad) ?><div id="notes"></div>
<?php if ($a['note'] !== '') { ?><div class="note from"><p><b>Note from the editors</b><br><?= nl2br(e($a['note']), false) ?></p></div><?php } ?>
<textarea class="t1" name="headline" rows="1" aria-label="Headline" placeholder="Headline" maxlength="200"<?= $off ?>><?= e($d['headline']) ?></textarea><textarea class="t2" name="deck" rows="1" aria-label="Short text" placeholder="Short text, one or two sentences" maxlength="400"<?= $off ?>><?= e($d['deck']) ?></textarea>
<div id="lead"></div>
<?php if ($write) { ?><div class="forms" id="forms" role="toolbar" aria-label="Text"><button type="button" data-f="bold" aria-label="Bold" title="Bold"><b>B</b></button><button type="button" data-f="italic" aria-label="Italic" title="Italic"><i>I</i></button><button type="button" data-f="link" aria-label="Link" title="Link"><?= $I('link', 18) ?></button><button type="button" data-f="head">Subheading</button><button type="button" data-f="list" aria-label="List" title="List"><?= $I('list', 20) ?></button><button type="button" data-f="numbers" aria-label="Numbered list" title="Numbered list"><?= $I('numbers', 20) ?></button></div><?php } ?>
<div class="prose" id="prose" role="textbox" aria-multiline="true" aria-label="Text"<?= $write ? ' contenteditable="true"' : '' ?>></div>
<?php if ($write) { ?><div class="adds"><button type="button" class="btn" data-add="pic"><?= $I('pic', 16) ?>Picture</button><button type="button" class="btn" data-add="gallery"><?= $I('pics', 16) ?>Gallery</button><button type="button" class="btn" data-add="video"><?= $I('film', 16) ?>Video</button><button type="button" class="btn" data-add="quote"><?= $I('quote', 16) ?>Quote</button></div><?php } ?>
</form>
<aside class="set" id="set">
<?php if ($a['binned']) { ?>
<div class="go one"><?= $do('restore', 'Bring back', 'btn solid') ?></div><p class="hint">Deleted <?= e(day($a['binned'])) ?>. It is gone for good after 30 days.</p><?php if (can('delete', $a['section'])) echo '<div class="go one">' . $do('burn', 'Delete for good', 'btn', 'data-ask="Delete this article and its comments for good?"') . '</div>'; ?>
<?php } else { ?>
<div class="go"><?php
    if ($publish) echo $do('publish', $live ? 'Publish changes' : ($planned ? 'Save plan' : 'Publish'), 'btn solid', 'id="publish"' . ($live && !$work ? ' data-still="1"' : ''));
    elseif ($write && !$waits) echo $do('send', $live ? 'Send changes' : 'Send to editors', 'btn solid', $live && !$work ? 'data-still="1"' : '');
    elseif ($waits && $own) echo $do('back', 'Take back', 'btn solid');
    ?><a class="btn" id="preview" target="_blank" href="<?= e(url("/desk/write/$a[id]/preview")) ?>">Preview</a></div>
<p class="hint" id="saved" role="status"><?= e(Write::word($a)) ?><?= $write && $a['state'] !== 'live' ? ', saved at ' . e(at($a['changed'])->format('Ymd') === at(now())->format('Ymd') ? clock($a['changed']) : day($a['changed'])) : '' ?></p>
<?php if ($publish && $waits) { ?><details class="field"><summary class="btn">Send back</summary><label class="field"><span>Note for the writer</span><textarea name="note" rows="3" form="act" maxlength="1000"></textarea></label><?= $do('back', 'Send back') ?></details><?php } ?>
<?php } ?>
<fieldset class="set" form="page"<?= $off ?>>
<label class="field"><span>Section</span><select name="section" form="page"><?php foreach ($sections as $s) { ?><option value="<?= $s['id'] ?>"<?= $s['id'] === $d['section'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php } ?></select></label>
<label class="field"><span>Written by</span><input name="byline" form="page" value="<?= e($d['byline']) ?>" maxlength="80"></label>
<fieldset class="field"><legend>Top of the article</legend><div class="tops"><?php foreach (['a' => 'Headline first', 'b' => 'Picture first', 'c' => 'Words only'] as $k => $n) { ?><label class="opening <?= $k ?>"><input type="radio" name="opening" form="page" value="<?= $k ?>"<?= $d['opening'] === $k ? ' checked' : '' ?>><i><u></u><s></s></i><em><?= $n ?></em></label><?php } ?></div></fieldset>
<?php if ($publish && !$live && !$a['binned']) { ?><fieldset class="field" id="when"><legend>When</legend><?= Parts::dot('Now', 'at', 'now', !$planned, 'form="act"') . Parts::dot('Later', 'at', 'later', $planned, 'form="act"') ?><input type="datetime-local" name="when" form="act" aria-label="Day and time" value="<?= e(at($planned ? $a['published'] : intdiv(now(), 3600) * 3600 + 7200)->format('Y-m-d\TH:i')) ?>"></fieldset><?php } ?>
<fieldset class="field"><legend>Readers can</legend><?= Parts::flip('Like this article', 'likes_on', $d['likes_on'], 'form="page"' . (app()->settings->on('likes_articles') ? '' : ' disabled')) . Parts::flip('Like comments', 'comment_likes_on', $d['comment_likes_on'], 'form="page"' . (app()->settings->on('likes_comments') ? '' : ' disabled')) ?><?php if (!app()->settings->on('likes_articles') || !app()->settings->on('likes_comments')) { ?><p class="hint">Turned off for the whole site in Settings.</p><?php } ?></fieldset>
<fieldset class="field"><legend>Comments</legend><?php foreach (['open' => 'Open', 'closed' => 'Closed', 'off' => 'Off'] as $k => $n) echo Parts::dot($n, 'comments_on', $k, $d['comments_on'] === $k, 'form="page"' . (app()->settings->on('comments') ? '' : ' disabled')); ?></fieldset>
<?php if (app()->settings->on('ads')) { ?><fieldset class="field"><legend>Ads</legend><?= Parts::flip('Show ads in this article', 'ads_on', $d['ads_on'], 'form="page"') ?></fieldset><?php } ?>
<label class="field"><span>Topics</span><input name="topics" form="page" value="<?= e(implode(', ', $d['topics'])) ?>" placeholder="Wind power, Electricity"></label><div id="known" class="known"></div>
</fieldset>
<?php if (!$a['binned']) { ?><div class="rest"><?php if ($live) { ?><a href="<?= e(url(Articles::path($a))) ?>">See it on the site</a><?php } ?><a href="<?= e(url("/desk/write/$a[id]/versions")) ?>">Older versions</a><?php
    if ($work && ($write || $publish)) echo $do('drop', 'Forget the changes', '', 'data-ask="Forget everything that was changed since it was published?"');
    if ($publish && $a['state'] === 'live') echo $do('down', $planned ? 'Do not publish' : 'Take down', '', $planned ? '' : 'data-ask="Take this article off the site?"');
    if (Articles::mayBin($a)) echo $do('bin', 'Delete', '', 'data-ask="Delete this article?"'); ?></div><?php } ?>
</aside></div>
<?= view('desk/pick') ?>
