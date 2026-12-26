<?php
namespace News\Pages\Desk;

use News\Core\{Response, Safe, Stop};
use News\Site\{Colour, Log, Media, Sections};

/** Sections, settings, plain pages and the log. */
final class Rules
{
    public const TABS = ['site' => 'Site', 'talk' => 'Comments and likes', 'pages' => 'Pages', 'mail' => 'Mail', 'log' => 'Log'];

    /* ---------- sections ---------- */

    public static function sections(string $bad = ''): string
    {
        Room::must('sections');
        $id = app()->req->int('id');
        $n = array_column(app()->db->all('SELECT section, COUNT(*) AS n FROM {articles} WHERE binned = 0 GROUP BY section'), 'n', 'section');
        return Room::show('sections', 'Sections', view('desk/sections', ['one' => $id ? (Sections::get($id) ?? throw new Stop(404)) : null, 'new' => app()->req->on('new') || ($bad !== '' && !$id), 'count' => $n, 'typed' => $bad === '' || !isset(app()->req->post['name']) ? [] : app()->req->post]), ['side' => '<a class="btn solid" href="' . e(url('/desk/sections', ['new' => 1])) . '">' . \News\Pages\Parts::icon('plus', 16) . 'New section</a>', 'bad' => $bad]);
    }

    public static function saveSection(): string|Response
    {
        need('settings');
        $r = app()->req;
        return Room::attempt(function () use ($r) {
            $id = $r->int('id');
            switch ($r->text('do')) {
                case 'sort': Sections::sort(array_map('intval', (array) ($r->post['ids'] ?? []))); return Response::go('/desk/sections', ['ok' => 'saved']);
                case 'delete':
                    $name = Sections::get($id)['name'] ?? '';
                    Sections::remove($id, $r->int('to'));
                    Log::add('Deleted a section', $name);
                    return Response::go('/desk/sections', ['ok' => 'deleted']);
            }
            $n = Sections::save($id, $r->text('name', 100), $r->text('colour', 7), $r->raw('about'));
            Log::add($id ? 'Changed a section' : 'Made a section', $r->text('name', 60));
            return Response::go('/desk/sections', ['id' => $n, 'ok' => $id ? 'saved' : 'made']);
        }, self::sections(...));
    }

    /* ---------- settings ---------- */

    public static function settings(string $tab = 'site', string $bad = ''): string|Response
    {
        Room::must('settings');
        if ($tab === 'log') return Response::go('/desk/log');
        if (!isset(self::TABS[$tab])) throw new Stop(404);
        $h = '<nav class="kinds" aria-label="Settings">';
        foreach (self::TABS as $k => $n) $h .= '<a' . ($k === $tab ? ' class="on" aria-current="page"' : '') . ' href="' . e(url($k === 'log' ? '/desk/log' : "/desk/settings/$k")) . "\">$n</a>";
        return Room::show('settings', 'Settings', "$h</nav>" . view("desk/set-$tab", ['typed' => $bad === '' ? [] : app()->req->post]), ['bad' => $bad]);
    }

    public static function log(): string
    {
        Room::must('settings');
        $p = max(1, app()->req->int('page', 1));
        $l = app()->db->all('SELECT l.*, m.name FROM {log} l LEFT JOIN {members} m ON m.id = l.member ORDER BY l.id DESC LIMIT 51 OFFSET ' . ($p - 1) * 50);
        $h = '<nav class="kinds" aria-label="Settings">';
        foreach (self::TABS as $k => $n) $h .= '<a' . ($k === 'log' ? ' class="on" aria-current="page"' : '') . ' href="' . e(url($k === 'log' ? '/desk/log' : "/desk/settings/$k")) . "\">$n</a>";
        return Room::show('settings', 'Settings', "$h</nav>" . view('desk/log', ['list' => array_slice($l, 0, 50), 'more' => count($l) > 50, 'page' => $p]));
    }

    public static function saveSettings(string $tab): string|Response
    {
        need('settings');
        $r = app()->req;
        $s = app()->settings;
        return Room::attempt(function () use ($tab, $r, $s) {
            $go = ['ok' => 'saved'];
            switch ($tab) {
                case 'site':
                    $name = $r->text('name', 60);
                    if ($name === '') throw new Stop(422, 'Give the site a name.');
                    if (!in_array($r->text('timezone', 60), \DateTimeZone::listIdentifiers(), true)) throw new Stop(422, 'Pick a time zone.');
                    $logo = $r->int('logo');
                    $s->set('name', $name);
                    $s->set('line', $r->text('line', 200));
                    $s->set('logo', $logo && (Media::get($logo)['kind'] ?? '') === 'picture' ? $logo : 0);
                    $s->set('timezone', $r->text('timezone', 60));
                    $s->set('clock', $r->text('clock') === '12' ? '12' : '24');
                    foreach (['join', 'join_confirm'] as $k) $s->set($k, $r->on($k));
                    $s->set('video_mb', max(1, min(8000, $r->int('video_mb', 500))));
                    break;
                case 'talk':
                    foreach (['likes_articles', 'likes_comments', 'comments', 'replies', 'hold_first', 'hold_links'] as $k) $s->set($k, $r->on($k));
                    $s->set('close_after', max(0, min(3650, $r->int('close_after'))));
                    $s->set('comment_seconds', max(0, min(3600, $r->int('comment_seconds'))));
                    $s->set('bad_words', mb_substr($r->raw('bad_words'), 0, 20000));
                    break;
                case 'mail':
                    if (!filter_var($r->text('mail_from', 190), FILTER_VALIDATE_EMAIL)) throw new Stop(422, 'Write the address the mails come from.');
                    $s->set('mail_how', $r->text('mail_how') === 'smtp' ? 'smtp' : 'mail');
                    $s->set('mail_from', $r->text('mail_from', 190));
                    $s->set('smtp_host', $r->text('smtp_host', 190));
                    $s->set('smtp_port', max(1, min(65535, $r->int('smtp_port', 465))));
                    $s->set('smtp_secure', in_array($r->text('smtp_secure'), ['tls', 'starttls', 'none'], true) ? $r->text('smtp_secure') : 'tls');
                    $s->set('smtp_user', $r->text('smtp_user', 190));
                    if ($r->raw('smtp_password') !== '') $s->set('smtp_password', (new Safe(app()->config['secret']))->shut($r->raw('smtp_password')));
                    if ($r->text('do') === 'try') {
                        $m = app()->mailer();
                        if (!$m->send(me()['mail'], 'A test', 'This mail comes from ' . setting('name') . ". Mail works.\n")) throw new Stop(422, $m->why ?: 'The mail could not be sent.');
                        $go = ['ok' => 'mailed'];
                    }
                    break;
                case 'pages':
                    return self::savePage();
                default: throw new Stop(404);
            }
            Log::add('Changed settings', self::TABS[$tab]);
            return Response::go("/desk/settings/$tab", $go);
        }, fn ($bad) => self::settings($tab, $bad));
    }

    private static function savePage(): Response
    {
        $r = app()->req;
        $db = app()->db;
        $id = $r->int('id');
        $old = $id ? ($db->one('SELECT * FROM {pages} WHERE id = ?', [$id]) ?? throw new Stop(404)) : null;
        if ($r->text('do') === 'delete') {
            if ($old) { $db->delete('pages', ['id' => $id]); Log::add('Deleted a page', $old['title']); }
            return Response::go('/desk/settings/pages', ['ok' => 'deleted']);
        }
        $title = $r->text('title', 80);
        if ($title === '') throw new Stop(422, 'Give the page a title.');
        $slug = $old['slug'] ?? (slug($title, 50) ?: 'page');
        if (!$old) for ($s = $slug, $n = 2; $db->val('SELECT id FROM {pages} WHERE slug = ?', [$slug]); $n++) $slug = "$s-$n";
        $row = ['title' => $title, 'text' => mb_substr(trim($r->raw('text')), 0, 200000), 'foot' => $r->on('foot')];
        if ($old) $db->update('pages', $row, ['id' => $id]); else $id = $db->insert('pages', $row + ['slug' => $slug, 'place' => 1 + (int) $db->val('SELECT MAX(place) FROM {pages}')]);
        Log::add($old ? 'Changed a page' : 'Made a page', $title);
        return Response::go('/desk/settings/pages', ['id' => $id, 'ok' => $old ? 'saved' : 'made']);
    }
}
