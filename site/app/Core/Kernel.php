<?php
namespace News\Core;

use News\Pages\{Setup, Show};
use News\Site\{Install, Tidy};

final class Kernel
{
    public static function serve(string $root): void
    {
        $req = Request::now();
        $file = getenv('SITE_CONFIG') ?: "$root/config.php";
        $r = null;
        try {
            $config = is_file($file) ? require $file : [];
            $app = new App($root, is_array($config) ? $config : [], $req);
            $r = $config ? self::answer($app) : Setup::answer($app, $file);
        } catch (\Throwable $e) {
            self::write($root, $e);
            $r = self::broken($e instanceof \PDOException && !isset($app));
        }
        $r->send($req->method === 'HEAD');
        if (isset($app->db) && function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        if (isset($app->db) && $r->status < 500) try { Tidy::sometimes(); } catch (\Throwable $e) { self::write($root, $e); }
    }

    private static function answer(App $app): Response
    {
        $s = $app->settings;
        try { $old = (int) $s->get('schema') < Install::latest(); } catch (\PDOException) { $old = true; }
        if ($old) self::update($app);
        $app->me = $app->session->member();
        try {
            return self::route($app);
        } catch (Stop $e) {
            return self::stopped($app, $e);
        }
    }

    private static function route(App $app): Response
    {
        $req = $app->req;
        $way = $req->method === 'HEAD' ? 'GET' : $req->method;
        $other = false;
        foreach (require $app->root . '/app/routes.php' as [$method, $pattern, $to]) {
            $re = '#^' . preg_replace(['/\{id\}/', '/\{slug\}/', '/\{key\}/', '/\{rest\}/'], ['(\d{1,9})', '([a-z0-9-]+)', '([a-f0-9]+)', '(-[^/]*)?'], $pattern) . '$#D';
            if (!preg_match($re, $req->path, $m)) continue;
            if (($method === 'FREE' ? 'POST' : $method) !== $way) { $other = true; continue; }
            if ($method === 'POST') {
                if ($req->tooBig()) throw new Stop(413, 'This is more than the server takes at once.');
                if (!$app->session->good($req->raw('form_key') ?: ($req->server['HTTP_X_FORM_KEY'] ?? ''))) throw new Stop(419, 'This page was open for too long. Try again.', ['key' => $app->session->key()]);
            }
            array_shift($m);
            $r = $to[0]::{$to[1]}(...array_map(fn ($x) => ctype_digit($x) && strlen($x) < 10 ? (int) $x : $x, $m));
            return $r instanceof Response ? $r : new Response($r);
        }
        throw new Stop($other ? 405 : 404);
    }

    private static function stopped(App $app, Stop $e): Response
    {
        $req = $app->req;
        $code = $e->status === 419 ? 403 : $e->status;      // 419 is our own, Apache would make a 500 of it
        if ($req->wantsJson()) return Response::json(['error' => $e->getMessage() ?: 'This did not work.'] + $e->more, $code);
        if ($e->status === 401 && !$req->isPost()) return Response::go('/sign-in', ['to' => $req->path]);
        // text somebody typed is never lost: it stands on the page again, ready to be sent
        return new Response(Show::error($e->status, $e->getMessage(), $e->status === 419 || isset($req->post['text']) && $e->status !== 404 ? array_filter($req->post, fn ($v, $k) => is_string($v) && !preg_match('/key|password/', $k), ARRAY_FILTER_USE_BOTH) : []), $code);
    }

    /** New files, old tables. One visitor does the work, the others wait for it. */
    private static function update(App $app): void
    {
        patient(300);
        @mkdir($app->data(), 0770, true);
        $f = fopen($app->data('update.lock'), 'c');
        flock($f, LOCK_EX);
        Install::tables($app->db);
        flock($f, LOCK_UN);
        $app->settings = new \News\Site\Settings($app->db);
    }

    private static function broken(bool $database): Response
    {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) return Response::json(['error' => 'Something went wrong on our side. Try again in a minute.'], 500);
        return new Response('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Something went wrong</title><body style="font:18px/1.5 sans-serif;max-width:32em;margin:18vh auto;padding:0 24px;color:#15212c"><h1 style="font-size:30px">' . ($database ? 'The site cannot reach its database' : 'Something went wrong') . '</h1><p>Try again in a minute.</p>', $database ? 503 : 500);
    }

    public static function write(string $root, \Throwable $e): void
    {
        try {
            $dir = isset(App::$it) ? App::$it->data('logs') : "$root/data/logs";
            if (!is_dir($dir)) @mkdir($dir, 0770, true);
            $file = "$dir/" . gmdate('Y-m') . '.php';      // a PHP file, so nobody can read it from outside
            if (!is_file($file)) @file_put_contents($file, "<?php exit; ?>\n");
            @file_put_contents($file, gmdate('Y-m-d H:i:s') . ' ' . ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . explode('?', $_SERVER['REQUEST_URI'] ?? '')[0] . "\n" . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable) {}
    }
}
