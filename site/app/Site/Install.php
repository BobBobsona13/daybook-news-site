<?php
namespace News\Site;

use News\Core\{Db, Limiter, Schema};

final class Install
{
    public const PAGES = [
        ['about', 'About', "This is a news site. Tell your readers here who writes it and why."],
        ['contact', 'Contact', "Write here how people can reach you."],
        ['comment-rules', 'Comment rules', "Be kind. Talk about the story, not about each other.\n\nNo insults, no threats, no advertising. Do not post private things about other people.\n\nComments that break these rules are hidden."],
        ['privacy', 'Privacy', "We keep your name, your email address and what you write here. Your email address is never shown.\n\nThis site uses one cookie to keep you signed in. Ad companies may use cookies of their own if you allow it.\n\nYou can delete your account at any time in your settings."],
    ];

    public static function latest(): int { return max(array_keys(require app()->root . '/app/tables.php')); }

    /** Brings the tables up to date. Safe to run twice at once and again after it broke off. */
    public static function tables(Db $db): void
    {
        $steps = require app()->root . '/app/tables.php';
        $s = new Schema($db);
        $at = in_array('settings', $s->tables(), true) ? (int) $db->val("SELECT value FROM {settings} WHERE name = 'schema'") : 0;
        foreach ($steps as $n => $step) {
            if ($n <= $at) continue;
            $step($s, $db);
            $db->put('settings', ['name' => 'schema'], ['value' => (string) $n]);
        }
    }

    /** Groups, sections, pages and the first admin. @param list<string> $sections names */
    public static function fill(string $name, string $mail, string $password, array $sections): int
    {
        $db = app()->db;
        return $db->tx(function ($db) use ($name, $mail, $password, $sections) {
            foreach (Groups::START as $i => [$g, $kind, $label, $rights]) {
                $id = $db->insert('groups', ['name' => $g, 'kind' => $kind, 'place' => $i + 1, 'label' => $label]);
                if ($kind === 'admin') $admin = $id;
                foreach ($rights as $r) $db->insert('group_rights', ['grp' => $id, 'name' => $r]);
            }
            foreach (array_values($sections) as $i => $s) Sections::save(0, $s, Colour::START[$i % count(Colour::START)], '');
            foreach (self::PAGES as $i => [$slug, $title, $text]) $db->insert('pages', ['slug' => $slug, 'title' => $title, 'text' => $text, 'place' => $i + 1]);
            $me = Members::add($name, $mail, $password, true);
            $db->insert('group_members', ['grp' => $admin, 'member' => $me]);
            app()->settings->set('founder', $me);
            return $me;
        });
    }
}
