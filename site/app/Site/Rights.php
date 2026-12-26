<?php
namespace News\Site;

/** Groups give rights. They add up, and nothing takes one away again except being blocked. */
final class Rights
{
    public const ALL = [
        'Articles' => ['write' => 'Write articles', 'publish_own' => 'Publish own articles', 'change_others' => 'Change other people’s articles', 'publish_others' => 'Publish other people’s articles', 'delete' => 'Delete articles', 'front' => 'Arrange the front page'],
        'Pictures and video' => ['pictures' => 'Add pictures', 'video' => 'Add video', 'delete_files' => 'Delete other people’s files'],
        'Comments' => ['comment' => 'Write comments', 'like_articles' => 'Like articles', 'like_comments' => 'Like comments', 'pick' => 'Pick the best comments', 'hide' => 'Hide comments'],
        'Site' => ['block' => 'Block members', 'give_groups' => 'Give people groups', 'change_groups' => 'Change groups', 'ads' => 'Change ads', 'settings' => 'Change settings', 'no_ads' => 'See no ads'],
    ];
    /** What a group for some sections is limited in. Everything else is about the whole site. */
    public const BY_SECTION = ['write', 'publish_own', 'change_others', 'publish_others', 'delete', 'comment', 'like_articles', 'like_comments', 'pick', 'hide'];

    private static array $known = [];

    public static function names(): array { return array_merge(...array_values(self::ALL)); }

    /** @return array<string, true|list<int>> each right with true for everywhere, or with its sections */
    public static function of(?array $m): array
    {
        return self::$known[(int) ($m['id'] ?? 0)] ??= self::work($m);
    }

    /** What somebody could do without being blocked. */
    public static function power(array $m): array { return self::work(['blocked' => 0, 'confirmed' => 1] + $m); }

    private static function work(?array $m): array
    {
        $id = (int) ($m['id'] ?? 0);
        $db = app()->db;
        if ($m && ($m['blocked'] || $m['gone'])) return [];
        $groups = $m ? $db->all("SELECT * FROM {groups} WHERE kind = 'member' OR id IN (SELECT grp FROM {group_members} WHERE member = ?)", [$id]) : $db->all("SELECT * FROM {groups} WHERE kind = 'visitor'");
        // somebody who has not confirmed the mail yet only reads, unless a group was given by hand
        if ($m && !$m['confirmed']) $groups = array_filter($groups, fn ($g) => $g['kind'] !== 'member');
        $all = [];
        foreach ($groups as $g) $all = self::add($all, self::group($g));
        return $all;
    }

    /** @return array<string, true|list<int>> */
    public static function group(array $g): array
    {
        $db = app()->db;
        $has = $db->column('SELECT name FROM {group_rights} WHERE grp = ?', [$g['id']]);
        if ($g['kind'] === 'admin') $has = array_merge(array_diff(array_keys(self::names()), ['no_ads']), array_intersect($has, ['no_ads']));
        $in = $g['limited'] && $g['kind'] === '' ? array_map('intval', $db->column('SELECT section FROM {group_sections} WHERE grp = ?', [$g['id']])) : null;
        return self::shape($has, $in);
    }

    /** @param ?list<int> $sections null is everywhere */
    public static function shape(array $rights, ?array $sections): array
    {
        $r = [];
        foreach ($rights as $k) if ($sections === null || !in_array($k, self::BY_SECTION, true)) $r[$k] = true; elseif ($sections) $r[$k] = $sections;
        return $r;
    }

    private static function add(array $a, array $b): array
    {
        foreach ($b as $k => $v) $a[$k] = $v === true || ($a[$k] ?? null) === true ? true : array_values(array_unique(array_merge($a[$k] ?? [], $v)));
        return $a;
    }

    /** Without a section: at least somewhere. */
    public static function can(?array $m, string $right, ?int $section = null): bool
    {
        $r = self::of($m)[$right] ?? false;
        return $r === true || ($r && ($section === null || in_array($section, $r, true)));
    }

    /** @return true|list<int> where */
    public static function where(string $right): bool|array { return self::of(app()->me)[$right] ?? []; }

    /** SQL for "in a section where I may", for a list. */
    public static function sql(string $right, string $column = 'a.section'): string
    {
        $w = self::where($right);
        return $w === true ? '1 = 1' : ($w ? "$column IN (" . implode(',', array_map('intval', $w)) . ')' : '1 = 0');
    }

    /** Is everything in $theirs also in $mine? "See no ads" is not a power. */
    public static function covers(array $mine, array $theirs): bool
    {
        unset($theirs['no_ads']);
        foreach ($theirs as $k => $v) {
            $m = $mine[$k] ?? [];
            if ($m !== true && ($v === true || array_diff($v, $m))) return false;
        }
        return true;
    }

    public static function forget(): void { self::$known = []; }
}
