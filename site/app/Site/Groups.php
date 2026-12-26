<?php
namespace News\Site;

use News\Core\Stop;

final class Groups
{
    /** What a new site starts with. */
    public const START = [
        ['Admin', 'admin', 1, []],
        ['Editor', '', 1, ['write', 'publish_own', 'change_others', 'publish_others', 'front', 'pictures', 'video', 'comment', 'like_articles', 'like_comments', 'pick', 'hide']],
        ['Writer', '', 1, ['write', 'pictures', 'video', 'comment', 'like_articles', 'like_comments']],
        ['Moderator', '', 1, ['comment', 'like_articles', 'like_comments', 'pick', 'hide', 'block']],
        ['Member', 'member', 0, ['comment', 'like_articles', 'like_comments']],
        ['Visitor', 'visitor', 0, []],
    ];

    public static function all(): array { return array_column(app()->db->all('SELECT g.*, (SELECT COUNT(*) FROM {group_members} x WHERE x.grp = g.id) AS people FROM {groups} g ORDER BY g.place, g.id'), null, 'id'); }

    public static function get(int $id): array { return app()->db->one('SELECT * FROM {groups} WHERE id = ?', [$id]) ?? throw new Stop(404); }

    /** May I hand this group out, or change it? */
    public static function under(array $g): bool { return Rights::covers(Rights::of(app()->me), Rights::group($g)) && ($g['kind'] !== 'admin' || self::isAdmin(app()->me)); }

    public static function isAdmin(?array $m): bool { return $m && app()->db->val("SELECT x.id FROM {group_members} x JOIN {groups} g ON g.id = x.grp WHERE x.member = ? AND g.kind = 'admin'", [$m['id']]) !== null; }

    /** @param list<string> $rights @param list<int> $sections */
    public static function save(int $id, string $name, bool $label, bool $limited, array $rights, array $sections): int
    {
        need('change_groups');
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if ($name === '' || mb_strlen($name) > 40) throw new Stop(422, 'Give the group a name with up to 40 characters.');
        $g = $id ? self::get($id) : null;
        $kind = $g['kind'] ?? '';
        if ($g && !self::under($g)) throw new Stop(403, 'This group may do things you may not. You cannot change it.');
        $rights = array_values(array_intersect(array_keys(Rights::names()), $rights));
        if (in_array($kind, ['visitor', 'admin'], true)) $rights = array_values(array_intersect($rights, ['no_ads']));
        if ($kind !== '') $limited = false;
        $sections = $limited ? array_values(array_intersect(array_map('intval', $sections), array_keys(Sections::all()))) : [];
        if ($limited && !$sections) throw new Stop(422, 'Pick at least one section.');
        if (!Rights::covers(Rights::of(app()->me), Rights::shape($rights, $limited ? $sections : null))) throw new Stop(403, 'You can only give rights you have yourself.');
        $id = app()->db->tx(function ($db) use ($id, $name, $label, $limited, $rights, $sections) {
            $row = ['name' => $name, 'label' => $label, 'limited' => $limited];
            if ($id) $db->update('groups', $row, ['id' => $id]);
            else {
                // new ones stand above Member and Visitor
                $at = (int) $db->val("SELECT MIN(place) FROM {groups} WHERE kind IN ('member', 'visitor')");
                $db->run('UPDATE {groups} SET place = place + 1 WHERE place >= ?', [$at]);
                $id = $db->insert('groups', $row + ['place' => $at]);
            }
            $db->delete('group_rights', ['grp' => $id]);
            $db->delete('group_sections', ['grp' => $id]);
            foreach ($rights as $r) $db->insert('group_rights', ['grp' => $id, 'name' => $r]);
            foreach ($sections as $s) $db->insert('group_sections', ['grp' => $id, 'section' => $s]);
            return $id;
        });
        Rights::forget();
        Log::add($g ? 'Changed a group' : 'Made a group', $name);
        return $id;
    }

    public static function remove(int $id): void
    {
        need('change_groups');
        $g = self::get($id);
        if ($g['kind'] !== '') throw new Stop(422, 'This group has to stay.');
        if (!self::under($g)) throw new Stop(403, 'This group may do things you may not. You cannot change it.');
        app()->db->tx(function ($db) use ($id) { foreach (['group_rights', 'group_sections', 'group_members'] as $t) $db->delete($t, ['grp' => $id]); $db->delete('groups', ['id' => $id]); });
        Rights::forget();
        Log::add('Deleted a group', $g['name']);
    }

    public static function give(int $group, int $member, bool $on): void
    {
        need('give_groups');
        $g = self::get($group);
        $m = Members::get($member);
        if (!$m || $m['gone']) throw new Stop(404);
        if (!in_array($g['kind'], ['', 'admin'], true)) throw new Stop(422, 'Nobody has to be put into this group.');
        if (!self::under($g)) throw new Stop(403, 'You can only give groups whose rights you have yourself.');
        if (!$on && $g['kind'] === 'admin' && $member === (int) setting('founder')) throw new Stop(422, 'The first admin stays an admin.');
        if ($member !== me()['id'] && !Members::under($m)) throw new Stop(403, 'You may not change this person.');
        $db = app()->db;
        if ($on) $db->put('group_members', ['grp' => $group, 'member' => $member], []); else $db->delete('group_members', ['grp' => $group, 'member' => $member]);
        Rights::forget();
        Log::add($on ? 'Gave a group' : 'Took a group away', "$m[name]: $g[name]");
    }

    /** @param list<int> $ids @return array<int, string> the label next to each name: the highest group that shows one */
    public static function labels(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        if (!$ids) return [];
        $out = [];
        foreach (app()->db->all('SELECT x.member, g.name FROM {group_members} x JOIN {groups} g ON g.id = x.grp WHERE g.label = 1 AND x.member IN ' . \News\Core\Db::in($ids) . ' ORDER BY g.place DESC', $ids) as $r) $out[$r['member']] = $r['name'];
        return $out;
    }
}
