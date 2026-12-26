<?php
namespace News\Pages\Desk;

use News\Core\{Response, Stop};
use News\Pages\{Parts, Show};
use News\Site\{Groups, Rights};

/** The frame around every screen of the team. */
final class Room
{
    /** @return array<string, string> address and name of every screen this person may open */
    public static function places(): array
    {
        $team = can('write') || can('change_others') || can('publish_others') || can('delete');
        return array_filter([
            'articles' => $team ? 'Articles' : '', 'files' => can('pictures') || can('video') || can('delete_files') ? 'Pictures and video' : '', 'comments' => can('hide') ? 'Comments' : '', 'reports' => can('hide') ? 'Reports' : '',
            'front' => can('front') ? 'Front page' : '', 'spots' => can('ads') ? 'Ads' : '', 'sections' => can('settings') ? 'Sections' : '', 'members' => can('block') || can('give_groups') ? 'Members' : '', 'groups' => can('change_groups') ? 'Groups' : '', 'settings' => can('settings') ? 'Settings' : '',
        ]);
    }

    public static function first(): string { return app()->me ? (string) array_key_first(self::places()) : ''; }

    public static function door(): Response
    {
        me();
        $f = self::first();
        return $f === '' ? throw new Stop(403) : Response::go("/desk/$f");
    }

    public static function must(string $place): void { me(); if (!isset(self::places()[$place])) throw new Stop(403, 'You may not do this.'); }

    private static function counts(): array
    {
        $db = app()->db;
        $n = [];
        if (can('publish_others')) $n['articles'] = (int) $db->val("SELECT COUNT(*) FROM {articles} a WHERE a.binned = 0 AND (a.state = 'waiting' OR a.work_state = 'waiting') AND " . Rights::sql('publish_others'));
        if (can('hide')) {
            $n['comments'] = (int) $db->val("SELECT COUNT(*) FROM {comments} c JOIN {articles} a ON a.id = c.article WHERE c.state = 'waiting' AND " . Rights::sql('hide'));
            $n['reports'] = (int) $db->val("SELECT COUNT(DISTINCT r.comment) FROM {reports} r JOIN {comments} c ON c.id = r.comment JOIN {articles} a ON a.id = c.article WHERE r.done = 0 AND " . Rights::sql('hide'));
        }
        return array_filter($n);
    }

    /** @param array{js?:list<string>,head?:string,side?:string,narrow?:bool} $o */
    public static function show(string $place, string $title, string $body, array $o = []): string
    {
        $n = self::counts();
        $h = '';
        foreach (self::places() as $k => $name) $h .= '<a href="' . e(url("/desk/$k")) . '"' . ($k === $place ? ' class="on" aria-current="page"' : '') . ">$name" . (isset($n[$k]) ? '<b>' . number_format($n[$k]) . '</b>' : '') . '</a>';
        $me = me();
        $said = app()->req->isPost() ? '' : app()->req->text('ok', 40);
        $said = ['saved' => 'Saved.', 'made' => 'Added.', 'deleted' => 'Deleted.', 'sent' => 'Sent to the editors.', 'published' => 'Published.', 'planned' => 'Planned.', 'down' => 'Taken down.', 'back' => 'Sent back.', 'mine' => 'It is a draft again.', 'brought' => 'Brought back.', 'binned' => 'Deleted. You find it under Deleted for 30 days.', 'dropped' => 'The changes are gone.', 'mailed' => 'The mail is on its way.'][$said] ?? '';
        $head = $title === '' ? '' : '<header class="bar1"><h1>' . e($title) . '</h1>' . ($o['side'] ?? '') . '</header>';
        return Show::shell($title === '' ? 'Team' : $title, '<div class="desk"><nav class="places" aria-label="Team">' . Parts::logo() . $h . '<p><a href="' . e(url('/me')) . '"><b>' . e($me['name']) . '</b></a><span>' . e(Groups::labels([$me['id']])[$me['id']] ?? '') . '</span></p></nav><main class="d-' . $place . "\">$head" . Parts::good($said) . Parts::bad($o['bad'] ?? '') . "$body</main></div>", ['css' => ['desk.css'], 'js' => ['core.js', 'desk.js', ...($o['js'] ?? [])], 'hide' => true, 'head' => $o['head'] ?? '']);
    }

    /** Saves and goes on, or shows the screen again with the reason. */
    public static function attempt(callable $work, callable $screen): string|Response
    {
        try { return $work(); } catch (Stop $e) {
            if ($e->status === 401 || $e->status === 404 || app()->req->wantsJson()) throw $e;
            return new Response($screen($e->getMessage()), $e->status);
        }
    }
}
