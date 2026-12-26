<?php
namespace News\Site;

final class Topics
{
    /** "Wind power, Electricity" as a list. */
    public static function read(string|array $s): array
    {
        $out = [];
        foreach (is_array($s) ? $s : explode(',', $s) as $t) {
            $t = is_string($t) ? mb_substr(trim(preg_replace('/\s+/u', ' ', $t)), 0, 60) : '';
            if ($t !== '' && slug($t, 60) !== '') $out[slug($t, 60)] ??= $t;
        }
        return array_slice(array_values($out), 0, 12);
    }

    public static function set(int $article, array $names): void
    {
        $db = app()->db;
        $db->delete('article_topics', ['article' => $article]);
        foreach ($names as $n) {
            $s = slug($n, 60);
            $id = $db->val('SELECT id FROM {topics} WHERE slug = ?', [$s]) ?? $db->insert('topics', ['slug' => $s, 'name' => $n]);
            $db->put('article_topics', ['article' => $article, 'topic' => $id], []);
        }
    }

    public static function find(string $slug): ?array { return app()->db->one('SELECT * FROM {topics} WHERE slug = ?', [$slug]); }

    /** @return list<string> for the box on the writing screen */
    public static function names(): array { return app()->db->column('SELECT t.name FROM {topics} t JOIN {article_topics} x ON x.topic = t.id GROUP BY t.id, t.name ORDER BY COUNT(*) DESC, t.name LIMIT 200'); }
}
