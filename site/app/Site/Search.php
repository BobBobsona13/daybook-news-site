<?php
namespace News\Site;

final class Search
{
    /** @return list<string> each word ready for LIKE ... ESCAPE '!' */
    public static function terms(string $find): array
    {
        $w = array_slice(array_filter(preg_split('/[\s,;"]+/u', mb_strtolower(trim($find))), fn ($x) => $x !== ''), 0, 6);
        return array_values(array_map(fn ($x) => '%' . strtr($x, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%', $w));
    }

    /** Every word has to be there. What has them in the headline comes first. @return array{0:list<array>,1:bool} */
    public static function articles(string $find, int $page, int $each = 20): array
    {
        $t = self::terms($find);
        if (!$t) return [[], false];
        $in = implode(' AND ', array_fill(0, count($t), "a.words LIKE ? ESCAPE '!'"));
        $top = implode(' AND ', array_fill(0, count($t), "LOWER(a.headline) LIKE ? ESCAPE '!'"));
        $l = Articles::cards($in, $t, "CASE WHEN $top THEN 0 ELSE 1 END, a.published DESC, a.id DESC", $each + 1, ($page - 1) * $each, $t);
        return [array_slice($l, 0, $each), count($l) > $each];
    }
}
