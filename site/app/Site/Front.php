<?php
namespace News\Site;

/** What stands on the front page. Editors pin what goes on top, the rest fills itself with the newest. */
final class Front
{
    /** @return array{lead:?array,three:list<array>,latest:list<array>,watch:list<array>,rows:list<array{0:array,1:list<array>}>,voice:?array,talked:list<array>} */
    public static function build(int $latest = 9): array
    {
        $f = app()->settings->front();
        $p = $f['parts'];
        $pool = Articles::cards('1 = 1', [], limit: 40);
        $pins = array_filter([$f['lead'], ...$f['three']]);
        $pinned = $pins ? array_column(Articles::cards('a.id IN (' . implode(',', $pins) . ')'), null, 'id') : [];
        $used = [];
        $next = function (bool $picture = false) use (&$used, $pool, $pinned): ?array {
            $free = array_values(array_filter($pool, fn ($a) => !isset($used[$a['id']]) && !isset($pinned[$a['id']])));
            if ($picture) foreach (array_slice($free, 0, 8) as $a) if ($a['lead'] && $a['opening'] !== 'c') return $a;
            return $free[0] ?? null;
        };
        $lead = $pinned[$f['lead']] ?? $next(true) ?? reset($pinned) ?: null;
        if ($lead) $used[$lead['id']] = true;
        $three = [];
        if ($p['three']) foreach ($f['three'] as $id) {
            $a = isset($pinned[$id]) && !isset($used[$id]) ? $pinned[$id] : $next();
            if (!$a) continue;
            $used[$a['id']] = true;
            $three[] = $a;
        }
        $watch = [];
        $not = function () use (&$used): string { return $used ? 'a.id NOT IN (' . implode(',', array_keys($used)) . ')' : '1 = 1'; };
        if ($p['watch']) {
            $watch = Articles::cards("a.mark <> '' AND a.lead <> 0 AND " . $not(), [], limit: 2);
            if (count($watch) < 2) $watch = [];
            // a video gets the big place
            elseif ($watch[1]['mark'][0] === 'v' && $watch[0]['mark'][0] !== 'v') $watch = array_reverse($watch);
            foreach ($watch as $a) $used[$a['id']] = true;
        }
        $rows = [];
        foreach (self::order($f) as $id) {
            if (in_array($id, $f['off'], true)) continue;
            $l = Articles::cards("a.section = $id AND " . $not(), [], limit: 3);
            if (!$l) continue;
            // the big one is the newest that has a picture
            foreach ($l as $i => $a) if ($a['lead'] && $a['opening'] !== 'c') { array_splice($l, $i, 1); array_unshift($l, $a); break; }
            $rows[] = [Sections::get($id), $l];
        }
        return ['lead' => $lead, 'three' => $three, 'latest' => $p['latest'] ? array_slice(array_values(array_filter($pool, fn ($a) => $a['id'] !== ($lead['id'] ?? 0))), 0, $latest) : [], 'watch' => $watch, 'rows' => $rows, 'voice' => $p['voice'] ? self::voice() : null, 'talked' => $p['talked'] ? self::talked() : []];
    }

    /** @return list<int> the sections in the order of the front page, new ones at the end */
    public static function order(array $f): array { $all = array_keys(Sections::all()); return array_values(array_unique(array_merge(array_values(array_intersect($f['rows'], $all)), $all))); }

    /** A comment the editors have picked, short enough to stand there in big letters. */
    private static function voice(): ?array
    {
        if (!app()->settings->on('comments')) return null;
        $c = app()->db->one("SELECT c.*, m.name AS who FROM {comments} c JOIN {articles} a ON a.id = c.article JOIN {members} m ON m.id = c.member WHERE c.picked = 1 AND c.state = 'live' AND c.made > ? AND CHAR_LENGTH(c.text) <= 240 AND a.comments_on <> 'off' AND " . Articles::live() . ' ORDER BY c.likes DESC, c.made DESC LIMIT 1', [now() - 86400 * 45]);
        if (!$c) return null;
        $c['on'] = Articles::get($c['article']);
        $c['replies'] = (int) app()->db->val("SELECT COUNT(*) FROM {comments} WHERE article = ? AND parent = ? AND state = 'live'", [$c['article'], $c['id']]);
        return $c;
    }

    private static function talked(): array
    {
        if (!app()->settings->on('comments')) return [];
        return Articles::cards("a.talks > 0 AND a.comments_on <> 'off' AND a.published > ?", [now() - 86400 * 14], 'a.talks DESC, a.published DESC', 5);
    }

    public static function save(array $in): void
    {
        need('front');
        $now = app()->settings->front();
        $live = fn ($id) => ($a = Articles::get((int) $id)) && $a['state'] === 'live' && !$a['binned'] ? $a['id'] : 0;
        $lead = $live($in['lead'] ?? 0);
        $three = array_map($live, array_slice(array_pad(array_values((array) ($in['three'] ?? [])), 3, 0), 0, 3));
        foreach ($three as $i => $id) if ($id && ($id === $lead || in_array($id, array_slice($three, 0, $i), true))) $three[$i] = 0;
        $parts = [];
        foreach ($now['parts'] as $k => $v) $parts[$k] = isset($in['parts'][$k]) && $in['parts'][$k];
        $all = array_keys(Sections::all());
        $rows = array_values(array_intersect(array_map('intval', (array) ($in['rows'] ?? [])), $all));
        $on = array_map('intval', (array) ($in['on'] ?? []));
        app()->settings->set('front', json_encode(['lead' => $lead, 'three' => $three, 'parts' => $parts, 'rows' => $rows, 'off' => array_values(array_diff($all, $on))]));
        Log::add('Changed the front page');
    }
}
