<?php
use News\Pages\{Parts, Talk};
use News\Site\{Likes, Media, Members, Spots};

$likes = Likes::on('a', ['likes_on' => $d['likes_on']] + $a) && (!$try || true);
$link = url(News\Site\Articles::path($a));
$bar = function (string $where) use ($a, $likes, $liked, $talks, $link, $try) {
    $h = '';
    if ($likes) {
        $n = $a['likes'] ? '<b>' . number_format($a['likes']) . '</b>' : '<b></b>';
        $in = Parts::icon($liked ? 'liked' : 'like', 18) . "<span>Like</span>$n";
        $h .= $try || !app()->me ? '<a class="like big" href="' . e($try ? '#' : url('/sign-in', ['to' => News\Site\Articles::path($a)])) . "\">$in</a>"
            : '<form method="post" action="' . e(url('/like')) . '">' . form_key() . '<button class="like big' . ($liked ? ' on' : '') . '" aria-pressed="' . ($liked ? 'true' : 'false') . '" name="like" value="a-' . $a['id'] . '-' . ($liked ? 0 : 1) . "\">$in</button></form>";
    }
    if ($talks !== 'off') $h .= '<a class="btn" href="#comments">' . Parts::icon('talk', 16) . '<span>Comments</span><b>' . number_format($a['talks']) . '</b></a>';
    return "<div class=\"bar $where\">$h<a class=\"btn copy\" href=\"" . e($link) . '">' . Parts::icon('link', 18) . '<span>Copy link</span></a></div>';
};
$by = '<p class="by">' . ($d['byline'] === '' ? '' : '<span>By ' . ($writer ? '<a href="' . e(url(Members::path($writer))) . '">' . e($d['byline']) . '</a>' : '<b>' . e($d['byline']) . '</b>') . '</span>') . stamp($a['published'] ?: now(), moment($a['published'] ?: now())) . ($a['updated'] ? '<span>Changed ' . stamp($a['updated'], at($a['updated'])->format('Ymd') === at($a['published'])->format('Ymd') ? clock($a['updated']) : moment($a['updated'])) . '</span>' : '') . '</p>';
$sec = '<a class="sec" href="' . e(url("/$s[slug]")) . '">' . e($s['name']) . '</a>';
$title = '<h1>' . e($d['headline'] ?: 'Without a headline') . '</h1>' . ($d['deck'] === '' ? '' : '<p class="deck">' . e($d['deck']) . '</p>');
$under = $d['lead_text'] === '' && $d['lead_credit'] === '' ? '' : '<figcaption><i>' . e($d['lead_text']) . '</i>' . ($d['lead_credit'] === '' ? '' : ' <span>Photo: ' . e($d['lead_credit']) . '</span>') . '</figcaption>';
$opening = $lead ? $d['opening'] : 'c';
$img = $lead && $opening !== 'c' ? Media::img($lead, $opening === 'b' ? '100vw' : '(max-width:1330px) 100vw, 1240px', $d['lead_alt'] ?: $lead['alt'], true, true) : '';
?>
<?php if ($try) { ?><p class="trial">Preview <a href="<?= e(url("/desk/write/$a[id]")) ?>">Back to writing</a></p><?php } ?>
<article>
<?php if ($opening === 'b') { ?>
<header class="open pic-first"><figure><div class="pic"><?= $img ?></div></figure><div class="txt"><?= $sec . $title . $by ?><?php if ($under !== '') { ?><p class="cap"><?= strip_tags($under, '<i><span>') ?></p><?php } ?></div></header>
<?php } else { ?>
<header class="open<?= $opening === 'c' ? ' words-only' : '' ?>"><?= $sec . $title . $by ?></header>
<?php if ($img !== '') { ?><figure class="fig top"><div class="pic"><?= $img ?></div><?= $under ?></figure><?php } } ?>
<div class="body"><?= $bar('up') . $body . $bar('down') ?>
<?php if ($d['topics']) { ?><p class="tags"><?php foreach ($d['topics'] as $t) { ?><a href="<?= e(url('/topic/' . slug($t, 60))) ?>"><?= e($t) ?></a><?php } ?></p><?php } ?></div><?= $end ?>
</article>
<?php if ($talks !== 'off') echo Talk::section($a, $spots); ?>
<?php if ($more) { ?><section class="next"><h2><a href="<?= e(url("/$s[slug]")) ?>">More from <?= e($s['name']) ?></a></h2><div><?php foreach ($more as $m) echo Parts::story($m, ['deck' => true, 'sec' => false]); ?></div></section><?php } ?>
