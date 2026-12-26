<?php
namespace News\Pages;

use News\Core\{App, Db, Kernel, Response, Stop};
use News\Site\{Example, Install, Members};

/** The first page of a new site. It is gone as soon as config.php is there. */
final class Setup
{
    public static function answer(App $app, string $file): Response
    {
        $r = $app->req;
        if ($r->path === '/setup-check') return Response::text('yes')->with('Cache-Control', 'no-store');
        $why = self::missing($app, $file);
        if (!$r->isPost()) return $r->path === '/' || $r->path === '/setup' ? new Response(self::page($app, $why)) : (new Response("", 302))->with('Location', $r->base . '/');
        if ($why) return new Response(self::page($app, $why), 422);
        try { self::run($app, $file); } catch (Stop $e) { return new Response(self::page($app, [], $e->getMessage()), $e->status); }
        return (new Response('', 303))->with('Location', $r->base . '/');
    }

    /** @return list<string> what has to be put right first */
    private static function missing(App $app, string $file): array
    {
        $l = [];
        if (!extension_loaded('pdo_mysql') && !getenv('SITE_LITE')) $l[] = 'PHP needs the extension pdo_mysql. Your web host can turn it on.';
        if (!function_exists('imagecreatefromjpeg')) $l[] = 'PHP needs GD with JPEG. Your web host can turn it on.';
        foreach (['data' => $app->data(), 'media' => $app->media()] as $n => $d) if (!is_dir($d) && !@mkdir($d, 0755, true) || !is_writable($d)) $l[] = "The folder $n cannot be written. Set its rights to 775.";
        if (!is_writable(dirname($file))) $l[] = 'The folder of the site cannot be written, so config.php cannot be made. Set its rights to 775 until this is done.';
        return $l;
    }

    private static function run(App $app, string $file): void
    {
        $r = $app->req;
        patient(300);
        $lock = fopen($app->data('setup.lock'), 'c');
        if (!flock($lock, LOCK_EX | LOCK_NB)) throw new Stop(409, 'This is running already. Wait a moment, then open the front page.');
        if (is_file($file)) throw new Stop(409, 'The site is set up already.');
        $name = $r->text('name', 60);
        if ($name === '') throw new Stop(422, 'Give the site a name.');
        Members::name($r->text('who', 60));
        Members::mail($r->text('mail', 200));
        if (mb_strlen($r->raw('password')) < 8) throw new Stop(422, 'Your password needs at least 8 characters.');
        $sections = array_values(array_unique(array_filter(array_map(fn ($s) => mb_substr(trim(preg_replace('/\s+/u', ' ', $s)), 0, 60), preg_split('/[,\n]/', $r->raw('sections'))), fn ($s) => $s !== '')));
        if (!$sections) throw new Stop(422, 'Write at least one section.');
        if (count($sections) > 30) throw new Stop(422, 'Start with up to 30 sections.');
        $prefix = $r->text('db_prefix', 20);
        if (!preg_match('/^[a-z0-9_]*$/i', $prefix)) throw new Stop(422, 'The start of the table names has letters, numbers and _.');
        if (getenv('SITE_LITE')) $db = ['type' => 'sqlite', 'file' => getenv('SITE_LITE'), 'prefix' => $prefix];
        else {
            [$host, $port] = preg_match('/^([^:]+):(\d+)$/', $r->text('db_host', 200), $m) ? [$m[1], (int) $m[2]] : [$r->text('db_host', 200) ?: 'localhost', 0];
            $db = ['type' => 'mysql', 'host' => $host, 'port' => $port, 'name' => $r->text('db_name', 100), 'user' => $r->text('db_user', 100), 'password' => $r->raw('db_password'), 'prefix' => $prefix];
            if ($db['name'] === '' || $db['user'] === '') throw new Stop(422, 'Write the name and the user of the database.');
        }
        try { $d = Db::open($db); } catch (\PDOException $e) {
            throw new Stop(422, match (true) { str_contains($e->getMessage(), '1045') => 'The database does not take this user and password.', str_contains($e->getMessage(), '1049') || str_contains($e->getMessage(), '1044') => 'There is no database with this name for this user.', default => 'The database cannot be reached: ' . short(preg_replace('/^SQLSTATE\S*\s*/', '', $e->getMessage()), 200) });
        }
        $config = ['db' => $db, 'address' => self::address($app), 'secret' => bin2hex(random_bytes(32)), 'pretty' => $r->text('pretty') === '1'] + (getenv('SITE_MAIL') ? ['mail' => getenv('SITE_MAIL')] : []);
        foreach (['data', 'media'] as $k) if (isset($app->config[$k])) $config[$k] = $app->config[$k];
        $new = new App($app->root, $config, $r);
        try {
            Install::tables($d);
            if ($d->val("SELECT value FROM {settings} WHERE name = 'founder'")) throw new Stop(422, 'There is a site in this database already. Use another start for the table names.');
            // what a broken try before this one left behind
            foreach (['groups', 'group_rights', 'group_members', 'sections', 'pages', 'members'] as $t) $d->run("DELETE FROM {{$t}}");
            $new->settings->set('name', $name);
            $zone = $r->text('zone', 60);
            if (in_array($zone, \DateTimeZone::listIdentifiers(), true)) $new->settings->set('timezone', $zone);
            $new->settings->set('mail_from', $r->text('mail', 200));
            $id = Install::fill($r->text('who', 60), $r->text('mail', 200), $r->raw('password'), $sections);
            $new->me = Members::get($id);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), '1142') || str_contains($e->getMessage(), '1044')) throw new Stop(422, 'The database user may not make tables. Give it all rights on this database.');
            throw $e;
        }
        $tmp = $app->data('config.' . bin2hex(random_bytes(6)) . '.php');
        if (@file_put_contents($tmp, "<?php\n// Made by the setup. Keep it secret.\nreturn " . var_export($config, true) . ";\n") === false || !(@rename($tmp, $file) || @copy($tmp, $file) && @unlink($tmp))) throw new Stop(500, 'config.php could not be written.');
        @chmod($file, 0640);
        if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
        $new->session->start($id, true);
        // the site is there now, so a slow host that stops in the middle of this does no harm
        if ($r->on('example')) try { Example::add(); } catch (\Throwable $e) { Kernel::write($app->root, $e); }
        flock($lock, LOCK_UN);
        fclose($lock);
        @unlink($app->data('setup.lock'));
    }

    private static function address(App $app): string { return ($app->req->https() ? 'https' : 'http') . '://' . $app->req->host() . $app->req->base; }

    /** @param list<string> $why */
    private static function page(App $app, array $why, string $bad = ''): string
    {
        $r = $app->req;
        $v = fn (string $k, string $start = '') => e($r->isPost() ? $r->text($k, 2000) : $start);
        $f = fn (string $label, string $k, string $start = '', string $more = '', string $type = 'text') => "<label class=\"field\"><span>$label</span><input type=\"$type\" name=\"$k\" value=\"" . ($type === 'password' ? '' : $v($k, $start)) . "\" $more></label>";
        $css = $r->base . '/assets/css/site.css?' . SITE;
        $h = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><link rel="icon" href="data:,"><title>Set up your news site</title><link rel="stylesheet" href="' . e($css) . '"></head><body class="setup"><main><section class="small-page"><h1>Set up your news site</h1>';
        if ($why) return $h . '<p class="deck">This has to be put right first:</p><ul class="todo">' . implode('', array_map(fn ($w) => '<li>' . e($w) . '</li>', $why)) . '</ul><p><a class="btn solid" href="">Look again</a></p></section></main></body></html>';
        $h .= Parts::bad($bad) . '<form method="post" class="sheet" action="' . e($r->base . '/index.php?/setup') . '"><input type="hidden" name="pretty" value="' . $v('pretty', '0') . '"><input type="hidden" name="zone" value="' . $v('zone') . '">';
        if (!getenv('SITE_LITE')) $h .= '<fieldset><h2>Database</h2><p class="hint">You find these at your web host, under MySQL or MariaDB.</p>' . $f('Server', 'db_host', 'localhost', 'required') . $f('Name', 'db_name', '', 'required') . $f('User', 'db_user', '', 'required') . $f('Password', 'db_password', '', 'autocomplete="off"', 'password') . $f('Table names start with', 'db_prefix', 'news_') . '</fieldset>';
        $h .= '<fieldset><h2>Site</h2>' . $f('Name', 'name', '', 'required maxlength="60"') . '<label class="field"><span>Sections</span><textarea name="sections" rows="3" required>' . $v('sections', 'World, City, Business, Climate, Science, Sport, Culture') . '</textarea></label><p class="hint">With commas between them. You can change them later.</p>' . Parts::tick('Example articles', 'example', !$r->isPost() || $r->on('example')) . '</fieldset>'
            . '<fieldset><h2>You</h2>' . $f('Name', 'who', '', 'required maxlength="40" autocomplete="username"') . $f('Email', 'mail', '', 'required autocomplete="email"', 'email') . $f('Password', 'password', '', 'required minlength="8" autocomplete="new-password"', 'password') . '</fieldset><p><button class="btn solid">Set up</button></p></form></section></main>';
        return $h . "<script nonce=\"$app->nonce\">var f=document.forms[0];try{f.zone.value=Intl.DateTimeFormat().resolvedOptions().timeZone}catch(e){}fetch(" . json_encode($r->base . '/setup-check', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ").then(function(r){return r.ok?r.text():''}).then(function(t){f.pretty.value=t==='yes'?1:0}).catch(function(){});f.addEventListener('submit',function(){var b=f.querySelector('.solid');b.textContent='One moment';setTimeout(function(){b.disabled=true})})</script></body></html>";
    }
}
