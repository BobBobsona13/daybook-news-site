<?php
namespace News\Pages\Desk;

use News\Core\Response;
use News\Site\{Articles, Front as Page, Sections};

final class Front
{
    public const PARTS = ['three' => 'Three articles under the top', 'latest' => 'Latest', 'watch' => 'Watch and look', 'voice' => 'From the comments', 'talked' => 'Most discussed'];

    public static function open(): string
    {
        Room::must('front');
        $f = app()->settings->front();
        $l = Articles::cards('1 = 1', [], limit: 80);
        $has = array_column($l, 'id');
        foreach (array_filter([$f['lead'], ...$f['three']]) as $id) if (!in_array($id, $has, true) && ($a = Articles::get($id))) array_unshift($l, $a);
        $names = [];
        foreach ($l as $a) $names[$a['id']] = (Sections::get($a['section'])['name'] ?? '') . ': ' . short($a['headline'], 70) . ($a['published'] > now() ? ' (planned)' : '');
        return Room::show('front', 'Front page', view('desk/front', ['f' => $f, 'names' => $names, 'order' => Page::order($f)]), ['side' => '<a class="btn" href="' . e(url('/')) . '">See it</a>']);
    }

    public static function save(): Response { Page::save(app()->req->post); return Response::go('/desk/front', ['ok' => 'saved']); }
}
