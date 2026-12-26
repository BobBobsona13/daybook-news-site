<?php
namespace News\Pages\Desk;

use News\Core\{Db, Response, Stop};
use News\Pages\Parts;
use News\Site\{Groups, Log, Members, Rights, Search, Sections};

/** Members and groups. */
final class People
{
    public static function members(): string
    {
        Room::must('members');
        $r = app()->req;
        $q = $r->text('q', 100);
        $in = in_array($r->text('in'), ['team', 'blocked', 'unconfirmed'], true) ? $r->text('in') : '';
        $where = ['m.gone = 0', match ($in) { 'team' => 'm.id IN (SELECT member FROM {group_members})', 'blocked' => 'm.blocked = 1', 'unconfirmed' => 'm.confirmed = 0', default => '1 = 1' }];
        $args = [];
        foreach (Search::terms($q) as $t) { $where[] = "(m.name_key LIKE ? ESCAPE '!'" . (can('settings') ? " OR m.mail_key LIKE ? ESCAPE '!'" : '') . ')'; $args[] = $t; if (can('settings')) $args[] = $t; }
        $page = max(1, $r->int('page', 1));
        $l = app()->db->all('SELECT m.* FROM {members} m WHERE ' . implode(' AND ', $where) . ' ORDER BY m.id DESC LIMIT 41 OFFSET ' . ($page - 1) * 40, $args);
        $ids = array_column($l, 'id');
        $g = [];
        if ($ids) foreach (app()->db->all('SELECT x.member, g.name FROM {group_members} x JOIN {groups} g ON g.id = x.grp WHERE x.member IN ' . Db::in($ids) . ' ORDER BY g.place', $ids) as $x) $g[$x['member']][] = $x['name'];
        return Room::show('members', 'Members', view('desk/members', ['list' => array_slice($l, 0, 40), 'more' => count($l) > 40, 'page' => $page, 'q' => $q, 'in' => $in, 'groups' => $g]));
    }

    public static function member(int $id, string $bad = ''): string
    {
        Room::must('members');
        $m = Members::get($id);
        if (!$m || $m['gone']) throw new Stop(404);
        $db = app()->db;
        $has = $db->column('SELECT grp FROM {group_members} WHERE member = ?', [$id]);
        $n = ['comments' => (int) $db->val("SELECT COUNT(*) FROM {comments} WHERE member = ? AND state <> 'gone'", [$id]), 'articles' => (int) $db->val('SELECT COUNT(*) FROM {articles} WHERE author = ? AND binned = 0', [$id])];
        return Room::show('members', $m['name'], view('desk/member', ['m' => $m, 'has' => $has, 'n' => $n, 'all' => array_filter(Groups::all(), fn ($g) => in_array($g['kind'], ['', 'admin'], true)), 'may' => $id === me()['id'] || Members::under($m)]), ['bad' => $bad]);
    }

    public static function saveMember(int $id): string|Response
    {
        Room::must('members');
        $r = app()->req;
        $m = Members::get($id);
        if (!$m || $m['gone']) throw new Stop(404);
        return Room::attempt(function () use ($id, $m, $r) {
            switch ($r->text('do')) {
                case 'groups':
                    need('give_groups');
                    $want = array_map('intval', (array) ($r->post['groups'] ?? []));
                    $has = app()->db->column('SELECT grp FROM {group_members} WHERE member = ?', [$id]);
                    foreach (Groups::all() as $g) if (in_array($g['kind'], ['', 'admin'], true) && in_array($g['id'], $want, true) !== in_array($g['id'], $has, true) && Groups::under($g)) Groups::give($g['id'], $id, in_array($g['id'], $want, true));
                    break;
                case 'block': Members::block($id, true, $r->text('why', 300)); break;
                case 'unblock': Members::block($id, false); break;
                case 'confirm':
                    if (!Members::under($m)) throw new Stop(403, 'You may not change this person.');
                    app()->db->update('members', ['confirmed' => 1], ['id' => $id]);
                    Log::add('Confirmed a member', $m['name']);
                    break;
                case 'erase':
                    need('settings');
                    if (!Members::under($m) || $id === me()['id']) throw new Stop(403, 'You may not change this person.');
                    Members::erase($id);
                    Log::add('Deleted an account', $m['name']);
                    return Response::go('/desk/members', ['ok' => 'deleted']);
                default: throw new Stop(422);
            }
            // somebody who takes a group from themselves may not come back to this screen
            Rights::forget();
            return Response::go(can('block') || can('give_groups') ? "/desk/member/$id" : '/desk', ['ok' => 'saved']);
        }, fn ($bad) => self::member($id, $bad));
    }

    public static function groups(string $bad = ''): string
    {
        Room::must('groups');
        $r = app()->req;
        $all = Groups::all();
        $id = $r->int('id') ?: ($r->on('new') || $bad !== '' ? 0 : (int) (array_key_first(array_filter($all, fn ($g) => $g['kind'] === '')) ?? array_key_first($all)));
        $g = $id ? ($all[$id] ?? throw new Stop(404)) : null;
        $db = app()->db;
        $data = ['all' => $all, 'g' => $g, 'members' => (int) $db->val('SELECT COUNT(*) FROM {members} WHERE gone = 0'), 'may' => !$g || Groups::under($g),
            'has' => $g ? $db->column('SELECT name FROM {group_rights} WHERE grp = ?', [$id]) : [], 'in' => $g ? $db->column('SELECT section FROM {group_sections} WHERE grp = ?', [$id]) : [],
            'people' => $g ? $db->all('SELECT m.id, m.name FROM {group_members} x JOIN {members} m ON m.id = x.member WHERE x.grp = ? ORDER BY m.name LIMIT 200', [$id]) : [], 'typed' => $bad === '' || !isset($r->post['name']) ? null : $r->post, 'who' => $r->isPost() ? $r->text('who', 190) : ''];
        return Room::show('groups', 'Groups', view('desk/groups', $data), ['side' => '<a class="btn" href="' . e(url('/desk/groups', ['new' => 1])) . '">' . Parts::icon('plus', 16) . 'New group</a>', 'bad' => $bad]);
    }

    public static function saveGroup(): string|Response
    {
        need('change_groups');
        $r = app()->req;
        return Room::attempt(function () use ($r) {
            $id = $r->int('id');
            if ($r->text('do') === 'delete') { Groups::remove($id); return Response::go('/desk/groups', ['ok' => 'deleted']); }
            if ($r->text('do') === 'add') {
                $m = Members::find($r->text('who', 190)) ?? throw new Stop(422, 'Nobody has this name.');
                Groups::give($id, $m['id'], true);
                return Response::go('/desk/groups', ['id' => $id, 'ok' => 'saved']);
            }
            if (preg_match('/^out-(\d+)$/', $r->text('do'), $x)) {
                Groups::give($id, (int) $x[1], false);
                return Response::go(can('change_groups') ? '/desk/groups' : '/desk', ['id' => $id, 'ok' => 'saved']);
            }
            $list = fn (string $k) => array_values(array_filter((array) ($r->post[$k] ?? []), 'is_string'));
            $n = Groups::save($id, $r->text('name', 60), $r->on('label'), $r->text('where') === 'some', $list('rights'), array_map('intval', $list('sections')));
            return Response::go('/desk/groups', ['id' => $n, 'ok' => $id ? 'saved' : 'made']);
        }, self::groups(...));
    }
}
