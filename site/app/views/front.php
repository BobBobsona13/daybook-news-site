<?php
use News\Pages\Parts;
use News\Site\{Comments, Likes, Sections, Spots};

/** @var ?array $lead @var list<array> $three @var list<array> $latest @var list<array> $watch @var array $rows @var ?array $voice @var list<array> $talked @var string $box */
if (!$lead) { ?>
<section class="small-page"><h1>Nothing here yet</h1><p class="deck">The first article will stand here.</p><?php if (can('write')) { ?><p class="bar"><a class="btn solid" href="<?= e(url('/desk/articles')) ?>">Write an article</a></p><?php } ?></section>
<?php return; }
$pic = Parts::pic($lead, '(max-width:1180px) 100vw, 72vw', true);
$aside = ($latest ? '<h2>Latest</h2>' . Parts::latest($latest) : '') . $box;
$html = [];
foreach ($rows as $i => [$s, $l]) {
    $main = array_shift($l);
    $tint = $i % 2 === 1;
    $html[] = "<section class=\"row " . ($tint ? 'tint' : 'plain') . " s-$s[id]" . ($l ? '' : ' alone') . '"><h2 style="--n:' . max(8, ...array_map(mb_strlen(...), preg_split('/[\s-]+/u', $s['name']))) . '"><a href="' . e(url("/$s[slug]")) . '">' . e($s['name']) . '</a></h2>'
        . Parts::story($main, ['deck' => true, 'sec' => false, 'cls' => 'main', 'pic' => $tint ? '(max-width:1180px) 100vw, 45vw' : '(max-width:1180px) 60vw, 33vw'])
        . ($l ? '<div class="side">' . implode('', array_map(fn ($a) => Parts::story($a, ['deck' => true, 'sec' => false, 'pic' => false]), $l)) . '</div>' : '') . '</section>' . Spots::show('rows', $s['id'], $s['id'], 'between');
}
if ($watch) array_splice($html, 2, 0, ['<section class="watch"><h2>Watch and look</h2><div>' . Parts::story($watch[0], ['deck' => true, 'cls' => 'wide', 'pic' => '(max-width:720px) 100vw, 60vw']) . Parts::story($watch[1], ['deck' => true, 'pic' => '(max-width:720px) 100vw, 35vw']) . '</div></section>']);
if ($voice || $talked) {
    $v = '';
    if ($voice) {
        $on = $voice['on'];
        $v = "<div><h2>From the comments</h2><figure class=\"said s-$on[section]\"><blockquote>" . nl2br(e($voice['text']), false) . '</blockquote><figcaption><b>' . e($voice['who']) . '</b> on <a href="' . e(url("/comment/$voice[id]")) . '">' . e($on['headline']) . '</a></figcaption><p class="meta">'
            . (Likes::on('c', $on) && $voice['likes'] ? '<span class="talk">' . Parts::icon('like', 18) . number_format($voice['likes']) . '</span>' : '') . ($voice['replies'] ? '<a href="' . e(url("/comment/$voice[id]")) . '">' . count_words($voice['replies'], 'reply', 'replies') . '</a>' : '') . '</p></figure></div>';
    }
    $t = $talked ? '<div><h2>Most discussed</h2><ol class="talked">' . implode('', array_map(fn ($a) => "<li class=\"s-$a[section]\"><a href=\"" . e(url(News\Site\Articles::path($a))) . '">' . e($a['headline']) . '</a>' . Parts::talk($a) . '</li>', $talked)) . '</ol></div>' : '';
    array_splice($html, $watch ? 4 : 2, 0, ['<section class="readers' . ($v === '' || $t === '' ? ' one' : '') . "\">$v$t</section>"]);
}
?>
<h1 class="unseen"><?= e(setting('name')) ?></h1>
<section class="lead s-<?= $lead['section'] ?><?= $pic === '' ? ' nopic' : '' ?><?= $aside === '' ? ' noside' : '' ?>"><?= $pic ?><div class="txt"><h2 class="big"><a href="<?= e(url(News\Site\Articles::path($lead))) ?>"><?= e($lead['headline']) ?></a></h2><?php if ($lead['deck'] !== '') { ?><p class="deck"><?= e($lead['deck']) ?></p><?php } ?><?= Parts::meta($lead) ?></div><?php if ($aside !== '') { ?><aside><?= $aside ?></aside><?php } ?></section>
<?php if ($three) { ?><section class="three n<?= count($three) ?>"><?php foreach ($three as $a) echo Parts::story($a, ['deck' => true]); ?></section><?php } ?>
<?= implode("\n", $html) ?>
