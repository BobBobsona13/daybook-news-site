<p class="bar"><a class="btn" href="<?= e(url("/desk/write/$a[id]")) ?>">Back to writing</a></p>
<ul class="stack plainer"><?php foreach ($list as $v) { $d = json_decode($v['data'], true); ?>
<li><div><h2><a href="<?= e(url("/desk/version/$v[id]")) ?>"><?= e(moment($v['at'])) ?></a></h2><p class="meta"><span><?= e($v['who'] ?? '') ?></span><span class="state"><?= ['publish' => 'Published', 'send' => 'Sent to the editors', 'save' => 'Saved'][$v['kind']] ?? '' ?></span><span><?= e(short($d['headline'] ?: 'Without a headline', 80)) ?></span><span><?= count_words((int) preg_match_all('/[\p{L}\p{N}]+(?:[’\'.-][\p{L}\p{N}]+)*/u', News\Site\Body::words($d['body'])), 'word', 'words') ?></span></p></div></li>
<?php } ?></ul>
