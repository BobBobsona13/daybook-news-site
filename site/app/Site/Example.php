<?php
namespace News\Site;

/** The made-up articles of a new site. */
final class Example
{
    public static function add(): void
    {
        patient(300);
        [$pictures, $stories] = require app()->root . '/app/example/stories.php';
        $db = app()->db;
        app()->settings->set('example', 1);
        $by = array_change_key_case(array_column(Sections::all(), 'id', 'name'));
        $first = array_key_first(Sections::all());
        $id = [];
        foreach ($pictures as $name => [$fx, $fy, $credit, $alt]) $id[$name] = Media::picture(app()->root . "/app/example/$name.webp", "$name.webp", ['fx' => $fx, 'fy' => $fy, 'credit' => $credit, 'alt' => $alt, 'example' => 1]);
        $film = app()->data('sky.part');
        copy(app()->root . '/app/example/sky.mp4', $film);
        $id['sky'] = Media::video($film, 'sky.mp4', ['seconds' => 12, 'poster' => $id['stars'], 'credit' => 'Noor Halim', 'example' => 1]);
        $top = [];
        // sections with other names share the articles between them
        $spare = array_values(array_diff(array_column(Sections::all(), 'id'), array_intersect_key($by, array_flip(array_map('mb_strtolower', array_column($stories, 0))))));
        $given = [];
        foreach (array_unique(array_column($stories, 0)) as $s) $given[$s] = $by[mb_strtolower($s)] ?? ($spare ? $spare[count($given) % count($spare)] : $first);
        foreach (array_reverse($stories) as $i => [$section, $hours, $byline, $lead, $headline, $deck, $topics, $text]) {
            $body = [];
            foreach ($text as $t) {
                if (is_array($t)) {
                    $body[] = $t[0] === 'gallery' ? ['t' => 'gallery', 'title' => $t[1], 'i' => array_map(fn ($g) => ['m' => $id[$g[0]], 'text' => $g[1], 'credit' => $pictures[$g[0]][2]], array_slice($t, 2))] : ($t[0] === 'sky' ? ['t' => 'video', 'm' => $id['sky'], 'text' => $t[1], 'credit' => 'Noor Halim'] : ['t' => 'pic', 'm' => $id[$t[0]], 'text' => $t[1], 'credit' => $pictures[$t[0]][2], 'wide' => false]);
                } elseif ($t[0] === '#') $body[] = ['t' => 'h', 'x' => substr($t, 2)];
                elseif ($t[0] === '>') { [$x, $who] = explode(' | ', substr($t, 2)); $body[] = ['t' => 'quote', 'x' => $x, 'by' => $who]; }
                else $body[] = ['t' => 'p', 'h' => $t];
            }
            $a = Articles::start();
            $at = now() - $hours * 3600 + ($i * 7 % 50) * 60 - 1800;
            Articles::save($a, ['section' => $given[$section], 'byline' => $byline, 'headline' => $headline, 'deck' => $deck, 'lead' => $lead === '' ? 0 : $id[$lead], 'lead_credit' => $lead === '' ? '' : $pictures[$lead][2], 'lead_alt' => $lead === '' ? '' : $pictures[$lead][3], 'topics' => $topics, 'body' => $body], 1);
            Articles::publish($a);
            $db->update('articles', ['example' => 1, 'published' => $at, 'changed' => $at, 'updated' => 0], ['id' => $a]);
            $top[$headline] = $a;
        }
        $pin = fn (string $h) => current(array_filter($top, fn ($k) => str_contains($k, $h), ARRAY_FILTER_USE_KEY)) ?: 0;
        $db->put('settings', ['name' => 'front'], ['value' => json_encode(['lead' => $pin('strait bridge'), 'three' => [$pin('Wind met'), $pin('night buses'), $pin('old docks')]])]);
        $db->delete('log', ['member' => me()['id']]);
        app()->settings = new Settings($db);
        app()->settings->set('example', 1);
    }

    /** Takes them away again, but keeps what somebody has made their own. */
    public static function remove(): int
    {
        $db = app()->db;
        $n = 0;
        foreach ($db->column('SELECT id FROM {articles} WHERE example = 1') as $id) { Articles::burn($id); $n++; }
        foreach ($db->all('SELECT * FROM {media} WHERE example = 1') as $m) if (!Media::uses($m['id']) && (int) setting('logo') !== $m['id'] && !$db->val('SELECT id FROM {spots} WHERE media = ?', [$m['id']])) { $db->delete('media', ['id' => $m['id']]); Media::wipe($m); }
        $db->run('DELETE FROM {topics} WHERE id NOT IN (SELECT topic FROM {article_topics})');
        app()->settings->set('example', 0);
        Media::forget();
        Log::add('Deleted the example articles');
        return $n;
    }
}
