<?php
namespace News\Site;

use News\Core\Stop;

final class Sections
{
    private static ?array $all = null;

    /** @return array<int, array> by number, in their order */
    public static function all(): array { return self::$all ??= array_column(app()->db->all('SELECT * FROM {sections} ORDER BY place, id'), null, 'id'); }

    public static function find(string $slug): ?array { foreach (self::all() as $s) if ($s['slug'] === $slug) return $s; return null; }

    public static function get(int $id): ?array { return self::all()[$id] ?? null; }

    /** @return array<int, array> where the person may do this */
    public static function mine(string $right): array { return array_filter(self::all(), fn ($s) => can($right, $s['id'])); }

    public static function css(): string { return Colour::rules(array_values(self::all())); }

    /** Addresses the site needs itself. */
    private static function taken(): array { return array_merge(array_unique(array_filter(array_map(fn ($r) => explode('/', trim($r[1], '/'))[0], require app()->root . '/app/routes.php'), fn ($x) => $x !== '' && $x[0] !== '{')), ['app', 'data', 'media', 'assets', 'install', 'index']); }

    public static function save(int $id, string $name, string $colour, string $about): int
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if ($name === '') throw new Stop(422, 'Give the section a name.');
        if (mb_strlen($name) > 60) throw new Stop(422, 'The name is too long.');
        if (!Colour::valid($colour = strtolower($colour))) throw new Stop(422, 'Pick a colour.');
        $db = app()->db;
        $old = self::get($id);
        $slug = slug($name, 60) ?: 'section';
        if ($old && $old['name'] === $name) $slug = $old['slug'];
        for ($try = $slug, $n = 2; in_array($try, self::taken(), true) || $db->val('SELECT id FROM {sections} WHERE slug = ? AND id <> ?', [$try, $id]); $n++) $try = "$slug-$n";
        $row = ['name' => $name, 'slug' => $try, 'colour' => $colour, 'about' => mb_substr(trim($about), 0, 300)];
        if ($old) $db->update('sections', $row, ['id' => $id]);
        else $id = $db->insert('sections', $row + ['place' => 1 + (int) $db->val('SELECT MAX(place) FROM {sections}')]);
        self::$all = null;
        return $id;
    }

    /** @param list<int> $ids */
    public static function sort(array $ids): void
    {
        $known = array_keys(self::all());
        $ids = array_values(array_unique(array_merge(array_intersect($ids, $known), $known)));
        app()->db->tx(function ($db) use ($ids) { foreach ($ids as $i => $id) $db->update('sections', ['place' => $i + 1], ['id' => $id]); });
        self::$all = null;
    }

    /** Its articles go to another section. */
    public static function remove(int $id, int $to): void
    {
        if (!self::get($id)) throw new Stop(404);
        if (count(self::all()) < 2) throw new Stop(422, 'One section has to stay.');
        if ($to === $id || !self::get($to)) throw new Stop(422, 'Pick a section for its articles.');
        app()->db->tx(function ($db) use ($id, $to) {
            $db->update('articles', ['section' => $to], ['section' => $id]);
            foreach ($db->all('SELECT id, work FROM {articles} WHERE work IS NOT NULL') as $a) {
                $w = json_decode($a['work'], true);
                if (($w['section'] ?? 0) === $id) $db->update('articles', ['work' => json_encode(['section' => $to] + $w, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], ['id' => $a['id']]);
            }
            $db->delete('group_sections', ['section' => $id]);
            $db->delete('sections', ['id' => $id]);
        });
        self::$all = null;
    }

    public static function forget(): void { self::$all = null; }
}
