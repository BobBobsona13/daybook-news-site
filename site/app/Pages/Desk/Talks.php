<?php
namespace News\Pages\Desk;

use News\Core\{Db, Response, Stop};
use News\Site\{Articles, Comments, Log, Members, Rights, Search};

/** Comments that wait, and what readers have reported. */
final class Talks
{
    public const WHY = ['first' => 'First comment', 'links' => 'Has a link', 'words' => 'Has a bad word'];

    public static function list(): string
    {
        Room::must('comments');
        $r = app()->req;
        $db = app()->db;
        $in = $r->text('in');
        if (!in_array($in, ['waiting', 'all', 'hidden'], true)) $in = $db->val("SELECT c.id FROM {comments} c JOIN {articles} a ON a.id = c.article WHERE c.state = 'waiting' AND " . Rights::sql('hide') . ' LIMIT 1') ? 'waiting' : 'all';
        $where = [match ($in) { 'waiting' => "c.state = 'waiting'", 'hidden' => "c.state = 'hidden'", default => "c.state <> 'gone'" }, Rights::sql('hide')];
        $args = [];
        $q = $r->text('q', 100);
        foreach (Search::terms($q) as $t) { $where[] = "(LOWER(c.text) LIKE ? ESCAPE '!' OR m.name_key LIKE ? ESCAPE '!')"; array_push($args, $t, $t); }
        if ($who = $r->int('by')) { $where[] = 'c.member = ?'; $args[] = $who; }
        $page = max(1, $r->int('page', 1));
        $l = $db->all('SELECT c.*, a.headline, a.section, a.slug, m.name AS who FROM {comments} c JOIN {articles} a ON a.id = c.article LEFT JOIN {members} m ON m.id = c.member WHERE ' . implode(' AND ', $where) . ' ORDER BY c.id ' . ($in === 'waiting' ? '' : 'DESC') . ' LIMIT 31 OFFSET ' . ($page - 1) * 30, $args);
        return Room::show('comments', 'Comments', view('desk/comments', ['list' => array_slice($l, 0, 30), 'more' => count($l) > 30, 'page' => $page, 'in' => $in, 'q' => $q, 'by' => $who]));
    }

    public static function reports(): string
    {
        Room::must('reports');
        $db = app()->db;
        $l = $db->all("SELECT c.*, a.headline, a.section, a.slug, m.name AS who, COUNT(r.id) AS times FROM {reports} r JOIN {comments} c ON c.id = r.comment JOIN {articles} a ON a.id = c.article LEFT JOIN {members} m ON m.id = c.member WHERE r.done = 0 AND " . Rights::sql('hide') . ' GROUP BY c.id, a.id, m.id ORDER BY times DESC, c.id LIMIT 50');
        $ids = array_column($l, 'id');
        $why = $ids ? $db->all('SELECT r.comment, r.why, r.made, m.name FROM {reports} r LEFT JOIN {members} m ON m.id = r.member WHERE r.done = 0 AND r.comment IN ' . Db::in($ids) . ' ORDER BY r.id', $ids) : [];
        return Room::show('reports', 'Reports', view('desk/reports', ['list' => $l, 'why' => $why]));
    }

    /** "live-12", "hidden-12", "left-12" for a report that was wrong, or "live" for all that were on the screen. */
    public static function act(): Response
    {
        me();
        $r = app()->req;
        $back = $r->text('back') === 'reports' ? 'reports' : 'comments';
        $do = $r->text('do');
        $ids = $do === 'live' ? array_map('intval', array_slice(explode(',', $r->raw('ids')), 0, 60)) : [];
        if (preg_match('/^(live|hidden|left)-(\d{1,9})$/', $do, $m)) $ids = [(int) $m[2]];
        elseif ($do !== 'live') throw new Stop(422);
        $to = $m[1] ?? 'live';
        foreach ($ids as $id) {
            $c = Comments::get($id);
            $a = $c ? Articles::get($c['article']) : null;
            if (!$a || $c['state'] === 'gone') continue;
            need('hide', $a['section']);
            if ($to === 'left') app()->db->run("UPDATE {reports} SET done = ?, done_by = ?, result = 'left' WHERE comment = ? AND done = 0", [now(), me()['id'], $id]);
            elseif ($c['state'] !== $to) {
                Comments::set($c, $to);
                if ($to === 'hidden' || $c['state'] === 'hidden') Log::add($to === 'hidden' ? 'Hid a comment' : 'Showed a comment', (Members::get($c['member'])['name'] ?? '') . ': ' . short($c['text'], 120));
            }
        }
        return Response::go("/desk/$back", array_filter(['in' => $r->text('in'), 'q' => $r->text('q', 100), 'by' => $r->int('by') ?: '', 'page' => $r->int('page') > 1 ? $r->int('page') : '', 'ok' => 'saved']));
    }
}
