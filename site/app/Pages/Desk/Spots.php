<?php
namespace News\Pages\Desk;

use News\Core\{Response, Stop};
use News\Site\{Log, Media, Spots as Ads};

/** The screen for ads. */
final class Spots
{
    public static function open(string $bad = ''): string
    {
        Room::must('spots');
        $r = app()->req;
        $all = Ads::all();
        $by = array_fill_keys(array_keys(Ads::PLACES), []);
        foreach ($all as $s) if (isset($by[$s['place']])) $by[$s['place']][] = $s;
        $id = $r->int('id');
        $one = null;
        foreach ($all as $s) if ($s['id'] === $id) $one = $s;
        $place = $one['place'] ?? (isset($by[$r->text('place')]) ? $r->text('place') : 'menu');
        if (!$one && !$r->on('new') && !$bad) $one = $by[$place][0] ?? null;
        $files = array_column($all, 'media');
        Media::load($files);
        return Room::show('spots', 'Ads', view('desk/spots', ['by' => $by, 'one' => $one, 'place' => $place, 'bad' => $bad, 'typed' => $bad === '' ? [] : $r->post]), ['side' => '<form method="post" action="' . e(url('/desk/spots/all')) . '">' . form_key() . '<input type="hidden" name="what" value="switch">' . \News\Pages\Parts::flip('Show ads on the site', 'ads', app()->settings->on('ads'), 'data-now') . '<noscript><button class="btn">Save</button></noscript></form>', 'bad' => $bad]);
    }

    public static function save(): string|Response
    {
        need('ads');
        $r = app()->req;
        $id = $r->int('id');
        if ($r->text('do') === 'delete') { Ads::remove($id); return Response::go('/desk/spots', ['place' => $r->text('place'), 'ok' => 'deleted']); }
        return Room::attempt(function () use ($id, $r) { $n = Ads::save($id, $r->post); return Response::go('/desk/spots', ['id' => $n, 'ok' => $id ? 'saved' : 'made']); }, self::open(...));
    }

    public static function all(): Response
    {
        need('ads');
        $r = app()->req;
        $s = app()->settings;
        if ($r->text('what') === 'switch') { $s->set('ads', $r->on('ads')); Log::add($r->on('ads') ? 'Turned ads on' : 'Turned ads off'); return Response::go('/desk/spots', ['ok' => 'saved']); }
        $head = trim($r->raw('ads_head'));
        if ($head !== trim(setting('ads_head'))) need('settings');
        $s->set('ads_head', $head);
        $s->set('ads_txt', mb_substr(trim($r->raw('ads_txt')), 0, 60000));
        $s->set('ads_ask', in_array($r->text('ads_ask'), ['ask', 'company', 'none'], true) ? $r->text('ads_ask') : 'ask');
        $s->set('ads_word', $r->text('ads_word') === 'Sponsored links' ? 'Sponsored links' : 'Advertisements');
        $s->set('ads_most', (string) max(0, min(6, $r->int('ads_most', 2))));
        Log::add('Changed the settings for ads');
        return Response::go('/desk/spots', ['ok' => 'saved']);
    }
}
