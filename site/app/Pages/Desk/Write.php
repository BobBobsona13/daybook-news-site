<?php
namespace News\Pages\Desk;

use News\Core\{Response, Stop};
use News\Pages\{Parts, Reading};
use News\Site\{Articles, Body, Example, Media, Members, Rights, Search, Sections, Topics};

/** Articles: the list, and the screen where they are written. */
final class Write
{
    private const LISTS = ['' => 'All', 'draft' => 'Drafts', 'waiting' => 'Waiting', 'planned' => 'Planned', 'live' => 'Live', 'down' => 'Taken down', 'deleted' => 'Deleted'];

    public static function word(array $a): string
    {
        return match (true) {
            (bool) $a['binned'] => 'Deleted', $a['state'] === 'live' && $a['published'] > now() => 'Planned for ' . moment($a['published']), $a['state'] === 'live' && $a['work_state'] === 'waiting' => 'Live, changes wait', $a['state'] === 'live' && $a['work'] !== null => 'Live, with changes',
            $a['state'] === 'live' => 'Live', $a['state'] === 'waiting' => 'Waiting', $a['state'] === 'down' => 'Taken down', default => 'Draft',
        };
    }

    public static function list(): string
    {
        Room::must('articles');
        $r = app()->req;
        $in = isset(self::LISTS[$r->text('in')]) ? $r->text('in') : '';
        $find = $r->text('q', 100);
        $page = max(1, $r->int('page', 1));
        $where = [match ($in) { 'draft' => "a.state = 'draft'", 'waiting' => "(a.state = 'waiting' OR a.work_state = 'waiting')", 'planned' => "a.state = 'live' AND a.published > " . now(), 'live' => "a.state = 'live' AND a.published <= " . now(), 'down' => "a.state = 'down'", default => '1 = 1' }, $in === 'deleted' ? 'a.binned > 0' : 'a.binned = 0', '(a.author = ' . me()['id'] . ' OR ' . implode(' OR ', array_map(Rights::sql(...), ['change_others', 'publish_others', 'delete'])) . ')'];
        $args = [];
        foreach (Search::terms($find) as $t) { $where[] = "a.words LIKE ? ESCAPE '!'"; $args[] = $t; }
        if ($r->on('mine')) $where[] = 'a.author = ' . me()['id'];
        $l = app()->db->all('SELECT a.id, a.section, a.author, a.byline, a.slug, a.headline, a.lead, a.state, a.binned, a.published, a.changed, a.talks, a.work, a.work_state FROM {articles} a WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . ($in === 'live' ? 'a.published DESC' : ($in === 'planned' ? 'a.published' : 'a.changed DESC')) . ', a.id DESC LIMIT 31 OFFSET ' . ($page - 1) * 30, $args);
        foreach ($l as &$a) { $a['now'] = Articles::doc($a + ['body' => '[]', 'topics' => '[]', 'likes_on' => 1, 'comment_likes_on' => 1, 'ads_on' => 1]); }
        unset($a);
        Media::load(array_map(fn ($a) => $a['now']['lead'], $l));
        return Room::show('articles', 'Articles', view('desk/articles', ['list' => array_slice($l, 0, 30), 'more' => count($l) > 30, 'page' => $page, 'in' => $in, 'q' => $find, 'mine' => $r->on('mine'), 'lists' => self::LISTS]), ['side' => can('write') ? '<form method="post" action="' . e(url('/desk/articles/new')) . '">' . form_key() . '<button class="btn solid">' . Parts::icon('plus', 16) . 'New article</button></form>' : '']);
    }

    public static function start(): Response { return Response::go('/desk/write/' . Articles::start()); }

    public static function examples(): Response { need('settings'); Example::remove(); return Response::go('/desk/articles', ['ok' => 'deleted']); }

    private static function mine(int $id): array
    {
        me();
        $a = Articles::get($id) ?? throw new Stop(404);
        if (!Articles::maySee($a)) throw new Stop(403, 'You may not open this article.');
        return $a;
    }

    public static function open(int $id, string $bad = ''): string
    {
        $a = self::mine($id);
        $d = Articles::doc($a);
        $files = [$d['lead'], ...Body::files($d['body'])];
        Media::load($files);
        Media::load(array_map(fn ($f) => Media::get($f)['poster'] ?? 0, $files));
        $media = [];
        foreach ($files as $f) if ($m = Media::get($f)) $media[$f] = Media::tell($m);
        $write = !$a['binned'] && Articles::mayWrite($a);
        $publish = !$a['binned'] && Articles::mayPublish($a);
        $sections = array_filter(Sections::all(), fn ($s) => $s['id'] === $d['section'] || Articles::mayWrite($a, $s['id']));
        $tell = ['id' => $id, 'rev' => $a['rev'], 'doc' => $d, 'media' => (object) $media, 'live' => $a['state'] === 'live', 'write' => $write, 'pictures' => can('pictures'), 'video' => can('video'), 'topics' => Topics::names(), 'zone' => setting('timezone')];
        $json = '<script type="application/json" id="article">' . json_encode($tell, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . '</script>';
        return Room::show('articles', '', view('desk/write', ['a' => $a, 'd' => $d, 'write' => $write, 'publish' => $publish, 'sections' => $sections, 'bad' => $bad]) . $json, ['js' => ['write.js']]);
    }

    public static function save(int $id): Response
    {
        self::mine($id);
        $rev = Articles::save($id, app()->req->data(), app()->req->int('rev'));
        return Response::json(['rev' => $rev, 'at' => clock(now())]);
    }

    public static function here(int $id): Response { $a = self::mine($id); return Response::json(['who' => Articles::present($a), 'rev' => $a['rev']]); }

    public static function act(int $id): string|Response
    {
        $a = self::mine($id);
        $r = app()->req;
        return Room::attempt(function () use ($id, $a, $r) {
            $to = "/desk/write/$id";
            switch ($r->text('do')) {
                case 'publish':
                    $when = $r->text('at') === 'later' ? (typed_time($r->text('when')) ?? throw new Stop(422, 'Write the day and the time.')) : null;
                    if ($when !== null && $when <= now()) throw new Stop(422, 'This time is over already.');
                    Articles::publish($id, $when);
                    return $when ? Response::go($to, ['ok' => 'planned']) : Response::go(Articles::path(Articles::get($id)));
                case 'send': Articles::send($id); return Response::go($to, ['ok' => 'sent']);
                case 'back': Articles::back($id, $r->raw('note')); return Response::go($to, ['ok' => $a['author'] === me()['id'] ? 'mine' : 'back']);
                case 'down': Articles::down($id); return Response::go($to, ['ok' => $a['published'] > now() ? 'mine' : 'down']);
                case 'drop': Articles::drop($id); return Response::go($to, ['ok' => 'dropped']);
                case 'bin': Articles::bin($id, true); return Response::go('/desk/articles', ['ok' => 'binned']);
                case 'restore': Articles::bin($id, false); return Response::go($to, ['ok' => 'brought']);
                case 'burn':
                    need('delete', $a['section']);
                    if (!$a['binned']) throw new Stop(422);
                    Articles::burn($id);
                    \News\Site\Log::add('Deleted an article for good', $a['headline']);
                    return Response::go('/desk/articles', ['in' => 'deleted', 'ok' => 'deleted']);
            }
            throw new Stop(422);
        }, fn ($bad) => self::open($id, $bad));
    }

    public static function preview(int $id): string
    {
        $a = self::mine($id);
        $d = Articles::doc($a);
        return Reading::show(['section' => $d['section']] + $a, $d, true);
    }

    public static function versions(int $id): string
    {
        $a = self::mine($id);
        $l = app()->db->all('SELECT v.id, v.at, v.kind, m.name AS who, v.data FROM {versions} v LEFT JOIN {members} m ON m.id = v.member WHERE v.article = ? ORDER BY v.id DESC LIMIT 100', [$id]);
        return Room::show('articles', 'Older versions', view('desk/versions', ['a' => $a, 'list' => $l]));
    }

    /** @return array{0:array,1:array} */
    private static function one(int $id): array
    {
        $v = app()->db->one('SELECT * FROM {versions} WHERE id = ?', [$id]) ?? throw new Stop(404);
        return [$v, self::mine($v['article'])];
    }

    public static function version(int $id): string
    {
        [$v, $a] = self::one($id);
        $d = json_decode($v['data'], true);
        return Room::show('articles', moment($v['at']), view('desk/version', ['v' => $v, 'a' => $a, 'd' => $d, 'lead' => $d['lead'] ? Media::get($d['lead']) : null, 'body' => Body::html($d['body'])]));
    }

    public static function bring(int $id): Response { [, $a] = self::one($id); Articles::bring($id); return Response::go("/desk/write/$a[id]", ['ok' => 'brought']); }
}
