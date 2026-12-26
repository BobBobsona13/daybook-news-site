<?php
namespace News\Pages;

use News\Core\{Response, Stop};
use News\Site\{Articles, Comments, Likes, Log, Members, Sections, Spots};

/** The comments under an article. Everything works with plain forms, a script only saves the reload. */
final class Talk
{
    /** The whole part under an article. */
    public static function section(array $a, bool $spots): string
    {
        $req = app()->req;
        $sorts = Comments::sorts($a);
        $sort = isset($sorts[$req->text('sort')]) ? $req->text('sort') : 'best';
        $page = max(1, min(5000, $req->int('page', 1)));
        $p = Comments::page($a, $sort, $page);
        $one = ($id = $req->int('comment')) && ($c = Comments::get($id)) ? Comments::thread($a, $c['parent'] ?: $c['id']) : null;
        if ($one && !self::seen($one)) $one = null;
        if ($one) $p['list'] = array_values(array_filter($p['list'], fn ($c) => $c['id'] !== $one['id']));
        $path = Articles::path($a);
        $reply = $req->int('reply');
        $h = '<section class="talks" id="comments" data-article="' . $a['id'] . '" data-sort="' . $sort . '" data-page="' . $page . '"><div class="in-talks"><h2>' . ($a['talks'] ? count_words($a['talks'], 'comment', 'comments') : 'Comments') . '</h2>' . self::box($a, $reply);
        if ($one) $h .= '<ol class="only">' . self::items($a, [$one]) . '</ol><p class="allof"><a href="' . e(url("$path#comments")) . '">All comments</a></p>';
        if ($p['list'] || $page > 1) {
            $h .= '<nav class="sorts" aria-label="Order">';
            if ($a['talks'] > 1) foreach ($sorts as $k => $name) $h .= '<a rel="nofollow" data-sort="' . $k . '"' . ($k === $sort ? ' class="on" aria-current="true"' : '') . ' href="' . e(url("$path#comments", $k === 'best' ? [] : ['sort' => $k])) . "\">$name</a>";
            $h .= '</nav>';
        }
        $h .= '<ol class="list">' . self::items($a, $p['list'], $spots) . '</ol>';
        if (!$p['list'] && !$one && Comments::state($a) === 'open') $h .= '<p class="deck none">Nobody has written here yet.</p>';
        $more = fn (int $n) => url("$path#comments", ($sort === 'best' ? [] : ['sort' => $sort]) + ($n > 1 ? ['page' => $n] : []));
        return $h . ($page > 1 ? '<a class="btn earlier" rel="prev" href="' . e($more($page - 1)) . '">Back</a> ' : '') . ($p['more'] ? '<a class="btn more" rel="next" href="' . e($more($page + 1)) . '">Show more comments</a>' : '') . '</div></section>';
    }

    /** Is there something to see in this thread for this visitor? */
    private static function seen(array $c): bool { return $c['state'] === 'live' || $c['state'] === 'waiting' && $c['member'] === (app()->me['id'] ?? 0) || in_array($c['state'], ['hidden', 'gone'], true) && $c['replies']; }

    private static function box(array $a, int $reply = 0): string
    {
        $state = Comments::state($a);
        $me = app()->me;
        if ($state !== 'open') return '<p class="deck shut">Comments are closed.</p>';
        $back = ['to' => Articles::path($a)];
        if (!$me) return '<p class="shut"><a class="btn solid" href="' . e(url('/sign-in', $back)) . '">Sign in to comment</a>' . (app()->settings->on('join') ? ' <a class="btn" href="' . e(url('/join', $back)) . '">Join</a>' : '') . '</p>';
        if ($me['blocked']) return '<p class="deck shut">You are blocked and cannot write here.</p>';
        if (!can('comment', $a['section'])) return $me['confirmed'] ? '<p class="deck shut">You cannot write comments here.</p>' : '<p class="deck shut">Confirm your email address to write a comment. <a href="' . e(url('/me')) . '">Send the mail again</a></p>';
        $to = $reply ? Comments::get($reply) : null;
        $to = $to && $to['article'] === $a['id'] && $to['state'] === 'live' && app()->settings->on('replies') ? $to : null;
        $rules = app()->db->val("SELECT id FROM {pages} WHERE slug = 'comment-rules'");
        return '<form class="write" id="write" method="post" action="' . e(url('/comment')) . '">' . form_key() . "<input type=\"hidden\" name=\"article\" value=\"$a[id]\">" . '<input type="hidden" name="parent" value="' . ($to['id'] ?? 0) . '"><label for="comment-text">' . ($to ? 'Reply to ' . e(Members::get($to['member'])['name'] ?? '') : 'Write a comment') . '</label><textarea id="comment-text" name="text" rows="3" maxlength="' . Comments::MOST . '" required></textarea><div><button class="btn solid">' . ($to ? 'Post reply' : 'Post comment') . '</button>' . ($rules ? '<a href="' . e(url('/page/comment-rules')) . '">Comment rules</a>' : '') . '</div></form>';
    }

    /** @param list<array> $list */
    public static function items(array $a, array $list, bool $spots = false): string
    {
        $with = Comments::people($list) + ['a' => $a, 'likes' => Likes::on('c', $a), 'may' => ['pick' => can('pick', $a['section']), 'hide' => can('hide', $a['section']), 'like' => can('like_comments', $a['section'])], 'open' => Comments::state($a) === 'open' && app()->settings->on('replies') && (!app()->me || can('comment', $a['section']))];
        $h = '';
        foreach ($list as $i => $c) $h .= self::item($c, $with) . ($i === 2 && $spots && count($list) > 3 && ($s = Spots::show('talks', $a['section'])) !== '' ? "<li>$s</li>" : '');
        return $h;
    }

    private static function item(array $c, array $w, bool $reply = false): string
    {
        $a = $w['a'];
        $me = app()->me;
        $kids = '';
        foreach ($c['replies'] ?? [] as $r) $kids .= self::item($r, $w, true);
        $kids = $kids === '' ? '' : "<ol>$kids</ol>";
        if (in_array($c['state'], ['hidden', 'gone'], true)) return "<li class=\"say away\" id=\"c-$c[id]\"><p class=\"words\">" . ($c['state'] === 'gone' ? 'This comment was deleted.' : 'This comment was hidden.') . "</p>$kids</li>";
        $who = $w['who'][$c['member']] ?? ['id' => 0, 'name' => 'Former member', 'gone' => 1];
        $label = $w['labels'][$c['member']] ?? '';
        $mine = $me && $c['member'] === $me['id'];
        $live = $c['state'] === 'live';
        $best = $c['picked'] && !$reply;
        $h = '<li class="say' . ($best ? ' best' : '') . ($live ? '' : ' waits') . "\" id=\"c-$c[id]\">" . ($c['picked'] ? '<p class="picked">Picked by the editors</p>' : '') . ($live ? '' : '<p class="picked">Waits for approval. Only you see it.</p>')
            . '<p class="who">' . ($who['gone'] ? '<b>' . e($who['name']) . '</b>' : '<a href="' . e(url(Members::path($who))) . '"><b>' . e($who['name']) . '</b></a>') . ($label === '' ? '' : '<span class="badge">' . e($label) . '</span>')
            . '<a class="when" rel="nofollow" href="' . e(url("/comment/$c[id]")) . '">' . stamp($c['made']) . '</a>' . ($c['changed'] ? '<span class="when">changed</span>' : '') . '</p><div class="words">' . plain($c['text']) . '</div>';
        $b = '';
        $act = fn (string $do, string $word, string $more = '') => '<button formaction="' . e(url("/comment/$c[id]/$do")) . "\" data-do=\"$do\" $more>$word</button>";
        if ($live && $w['likes']) {
            $on = isset($w['mine'][$c['id']]);
            $in = Parts::icon($on ? 'liked' : 'like', 18) . '<span>' . number_format($c['likes']) . '</span>';
            $b .= $me && $w['may']['like'] && !$me['blocked'] ? '<button class="like' . ($on ? ' on' : '') . '" aria-label="Like" aria-pressed="' . ($on ? 'true' : 'false') . '" formaction="' . e(url('/like')) . "\" name=\"like\" value=\"c-$c[id]-" . ($on ? 0 : 1) . "\">$in</button>" : ($me ? "<span class=\"like\">$in</span>" : '<a class="like" rel="nofollow" aria-label="Like" href="' . e(url('/sign-in', ['to' => Articles::path($a)])) . "\">$in</a>");
        }
        if ($live && $w['open']) $b .= '<a class="reply" rel="nofollow" data-reply="' . $c['id'] . '" href="' . e($me ? url(Articles::path($a, '#write'), ['reply' => $c['id']]) : url('/sign-in', ['to' => Articles::path($a)])) . '">Reply</a>';
        if ($live && $w['may']['pick']) $b .= $act('pick', $c['picked'] ? 'Unpick' : 'Pick', 'name="on" value="' . ($c['picked'] ? 0 : 1) . '"');
        if ($mine && Comments::mayChange($c)) $b .= '<a class="change" data-change="' . $c['id'] . '" href="' . e(url("/comment/$c[id]/change")) . '">Change</a>';
        if ($mine) $b .= $act('delete', 'Delete', 'data-ask="Delete this comment?"');
        if ($w['may']['hide'] && !$mine) $b .= $act('hide', 'Hide', 'name="on" value="1"');
        if ($live && !$mine && !$w['may']['hide'] && !($me['blocked'] ?? false)) $b .= '<a class="quiet" rel="nofollow" data-report="' . $c['id'] . '" href="' . e(url("/comment/$c[id]/report")) . '">Report</a>';
        $raw = $mine && Comments::mayChange($c) ? ' data-text="' . e($c['text']) . '"' : '';
        return "$h<form class=\"acts\" method=\"post\"$raw>" . ($me ? form_key() : '') . "$b</form>$kids</li>";
    }

    /* ---------- what comes in ---------- */

    /** @return array{0:array,1:array} a comment and its article, both there for readers or for the team */
    private static function both(int $id): array
    {
        $c = Comments::get($id) ?? throw new Stop(404, 'This comment is gone.');
        $a = Articles::get($c['article']);
        if (!$a || !Articles::isLive($a) || Comments::state($a) === 'off') throw new Stop(404, 'This comment is gone.');
        return [$c, $a];
    }

    /** The thread as it is now, or back to the page. */
    private static function answer(int $article, int $comment, int $root, string $note = ''): Response
    {
        $a = Articles::get($article);
        if (!app()->req->wantsJson()) return Response::go($comment && self::there($comment) ? "/comment/$comment" : Articles::path($a, '#comments'));
        $t = Comments::thread($a, $root);
        return Response::json(['root' => $root, 'html' => $t && self::seen($t) ? self::items($a, [$t]) : '', 'count' => $a['talks'], 'title' => $a['talks'] ? count_words($a['talks'], 'comment', 'comments') : 'Comments', 'note' => $note]);
    }

    private static function there(int $id): bool { $c = Comments::get($id); return $c && in_array($c['state'], ['live', 'waiting'], true); }

    public static function part(int $id): Response
    {
        $a = Articles::get($id);
        if (!$a || !Articles::isLive($a) || Comments::state($a) === 'off') throw new Stop(404);
        $sort = app()->req->text('sort');
        $p = Comments::page($a, isset(Comments::sorts($a)[$sort]) ? $sort : 'best', max(1, min(5000, app()->req->int('page', 1))));
        return Response::json(['html' => self::items($a, $p['list']), 'more' => $p['more']]);
    }

    public static function add(): Response
    {
        $r = app()->req;
        $a = Articles::get($r->int('article'));
        if (!$a || !Articles::isLive($a) || Comments::state($a) === 'off') throw new Stop(404, 'This article is gone.');
        $c = Comments::add($a, $r->int('parent'), $r->raw('text'));
        return self::answer($a['id'], $c['id'], $c['parent'] ?: $c['id'], $c['state'] === 'waiting' ? 'Your comment waits for approval.' : '');
    }

    public static function one(int $id): Response
    {
        [$c, $a] = self::both($id);
        return Response::go(Articles::path($a, "#c-$id"), ['comment' => $id], 302);
    }

    public static function changeForm(int $id): string
    {
        [$c] = self::both($id);
        me();
        if (!Comments::mayChange($c)) throw new Stop(403, 'A comment can only be changed in the first 15 minutes.');
        return Show::small('Change comment', '<form method="post" class="sheet">' . form_key() . Parts::area('Your comment', 'text', $c['text'], 6, 'required maxlength="' . Comments::MOST . '"') . '<p><button class="btn solid">Save</button></p></form>');
    }

    public static function change(int $id): Response
    {
        [$c, $a] = self::both($id);
        me();
        Comments::change($c, $a, app()->req->raw('text'));
        return self::answer($a['id'], $id, $c['parent'] ?: $id, Comments::get($id)['state'] === 'waiting' ? 'Your comment waits for approval.' : '');
    }

    public static function delete(int $id): Response
    {
        [$c, $a] = self::both($id);
        me();
        if (!Comments::mayDelete($c)) throw new Stop(403, 'You can only delete your own comments.');
        Comments::set($c, 'gone');
        return self::answer($a['id'], 0, $c['parent'] ?: $id);
    }

    public static function pick(int $id): Response
    {
        [$c, $a] = self::both($id);
        need('pick', $a['section']);
        Comments::pick($c, app()->req->int('on') === 1);
        return self::answer($a['id'], $id, $c['parent'] ?: $id);
    }

    public static function hide(int $id): Response
    {
        [$c, $a] = self::both($id);
        need('hide', $a['section']);
        if ($c['state'] === 'gone') throw new Stop(404);
        $on = app()->req->int('on') === 1;
        Comments::set($c, $on ? 'hidden' : 'live');
        Log::add($on ? 'Hid a comment' : 'Showed a comment', (Members::get($c['member'])['name'] ?? '') . ': ' . short($c['text'], 120));
        return self::answer($a['id'], $id, $c['parent'] ?: $id);
    }

    public static function reportForm(int $id): string
    {
        [$c] = self::both($id);
        me();
        if ($c['state'] !== 'live') throw new Stop(404);
        return Show::small('Report a comment', '<blockquote class="cited">' . plain(short($c['text'], 400), false) . '</blockquote><form method="post" class="sheet">' . form_key() . Parts::area('What is wrong with it?', 'why', '', 3, 'maxlength="300"') . '<p><button class="btn solid">Report</button></p></form>');
    }

    public static function report(int $id): string|Response
    {
        [$c, $a] = self::both($id);
        me();
        if (!(new \News\Core\Limiter(app()->db))->hit('report|' . me()['id'], 20, 3600)) throw new Stop(429, 'You have reported a lot. Try again in an hour.');
        Comments::report($c, app()->req->raw('why'));
        if (app()->req->wantsJson()) return Response::json(['note' => 'Thank you. The team will look at it.']);
        return Show::small('Thank you', '<p class="deck">The team will look at it.</p><p class="bar"><a class="btn solid" href="' . e(url("/comment/$id")) . '">Back to the article</a></p>');
    }

    public static function like(): Response
    {
        if (!preg_match('/^([ac])-(\d{1,9})-([01])$/', app()->req->raw('like'), $m)) throw new Stop(422);
        me();
        $n = Likes::set($m[1], (int) $m[2], $m[3] === '1');
        if (app()->req->wantsJson()) return Response::json(['likes' => $n, 'on' => $m[3] === '1']);
        return $m[1] === 'c' ? Response::go("/comment/$m[2]") : Response::go(Articles::path(Articles::get((int) $m[2])));
    }
}
