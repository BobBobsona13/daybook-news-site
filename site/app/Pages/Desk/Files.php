<?php
namespace News\Pages\Desk;

use News\Core\{Response, Stop};
use News\Pages\Parts;
use News\Site\Media;

/** Pictures and videos. */
final class Files
{
    public static function list(): string|Response
    {
        $r = app()->req;
        me();
        if (!can('pictures') && !can('video') && !can('delete_files') && !can('ads') && !can('settings') && !can('write')) throw new Stop(403);
        $kind = in_array($r->text('kind'), ['picture', 'video'], true) ? $r->text('kind') : '';
        $page = max(1, $r->int('page', 1));
        [$l, $more] = Media::shelf($kind, $r->text('q', 100), $page, $r->on('mine'));
        if ($r->wantsJson()) return Response::json(['list' => array_map(Media::tell(...), $l), 'more' => $more]);
        Room::must('files');
        $side = can('pictures') || can('video') ? '<label class="btn solid">' . Parts::icon('plus', 16) . '<span>Add files</span><input type="file" id="add" multiple accept="' . (can('pictures') ? 'image/*' : '') . (can('video') ? ',video/mp4,video/webm' : '') . '"></label>' : '';
        return Room::show('files', 'Pictures and video', view('desk/files', ['list' => $l, 'more' => $more, 'page' => $page, 'kind' => $kind, 'q' => $r->text('q', 100), 'mine' => $r->on('mine')]), ['side' => $side]);
    }

    public static function start(): Response { $r = app()->req; return Response::json(Media::start($r->text('kind'), $r->text('name', 190), $r->int('size'))); }

    public static function piece(): Response { patient(120); $r = app()->req; return Response::json(Media::piece($r->text('token', 40), $r->int('at'), is_array($r->files['piece'] ?? null) ? $r->files['piece'] : [])); }

    public static function link(): Response { return Response::json(['done' => Media::tell(Media::get(Media::link(app()->req->text('link', 500))))]); }

    public static function one(int $id, string $bad = ''): string
    {
        Room::must('files');
        $m = Media::get($id) ?? throw new Stop(404);
        return Room::show('files', $m['name'], view('desk/file', ['m' => $m, 'may' => Media::mayChange($m), 'uses' => Media::uses($id), 'who' => \News\Site\Members::get($m['member']), 'gone' => $m['member'] === me()['id'] || can('delete_files')]), ['bad' => $bad]);
    }

    public static function change(int $id): string|Response
    {
        me();
        $m = Media::change($id, app()->req->post);
        return app()->req->wantsJson() ? Response::json(['done' => Media::tell($m)]) : Response::go("/desk/file/$id", ['ok' => 'saved']);
    }

    public static function delete(int $id): string|Response
    {
        me();
        return Room::attempt(function () use ($id) { Media::remove($id); return app()->req->wantsJson() ? Response::json([]) : Response::go('/desk/files', ['ok' => 'deleted']); }, fn ($bad) => self::one($id, $bad));
    }
}
