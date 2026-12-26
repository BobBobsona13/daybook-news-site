<?php
namespace News\Site;

/** Small chores, once an hour, after a page has gone out. */
final class Tidy
{
    public static function sometimes(): void
    {
        $s = app()->settings;
        if ((int) $s->get('tidied') > now() - 3600) return;
        $s->set('tidied', now());
        $db = app()->db;
        foreach ($db->column('SELECT id FROM {articles} WHERE binned > 0 AND binned < ? LIMIT 20', [now() - 86400 * 30]) as $id) Articles::burn($id);
        // drafts nobody ever wrote anything in
        foreach ($db->column("SELECT a.id FROM {articles} a WHERE a.state = 'draft' AND a.headline = '' AND a.deck = '' AND a.lead = 0 AND a.body = '[]' AND a.changed < ? LIMIT 20", [now() - 86400 * 2]) as $id) Articles::burn($id);
        $db->run('DELETE FROM {sessions} WHERE until < ?', [now()]);
        $db->run('DELETE FROM {tokens} WHERE until < ?', [now()]);
        $db->run('DELETE FROM {log} WHERE at < ?', [now() - 86400 * 365]);
    }
}
