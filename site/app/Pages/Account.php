<?php
namespace News\Pages;

use News\Core\{Db, Limiter, Response, Stop};
use News\Site\{Comments, Log, Members};

final class Account
{
    private static function to(): string { $t = app()->req->text('to', 300); return preg_match('~^/(?![/\\\\])[^\s\\\\]*$~u', $t) ? $t : '/'; }

    private static function limit(string $key, int $max, int $seconds, string $why): void { if (!(new Limiter(app()->db))->hit($key, $max, $seconds)) throw new Stop(429, $why); }

    /** Runs the work, or shows the form again with the reason and what was typed. */
    private static function attempt(callable $work, callable $form): string|Response
    {
        try { return $work(); } catch (Stop $e) { if (!in_array($e->status, [422, 429], true)) throw $e; return new Response($form($e->getMessage()), $e->status); }
    }

    private static function hidden(): string { return form_key() . '<input type="hidden" name="to" value="' . e(self::to()) . '">'; }

    /* ---------- joining ---------- */

    /** Says when the form was opened, so a script that fills it in at once is noticed. */
    private static function mark(int $t): string { return $t . '.' . substr(hash_hmac('sha256', "join|$t", app()->config['secret']), 0, 20); }

    public static function joinForm(string $bad = ''): string|Response
    {
        if (app()->me) return Response::go('/me');
        if (!app()->settings->on('join')) throw new Stop(403, 'New members cannot join at the moment.');
        $r = app()->req;
        return Show::small('Join', Parts::bad($bad) . '<form method="post" class="sheet" action="' . e(url('/join')) . '">' . self::hidden() . '<input type="hidden" name="when" value="' . self::mark(now()) . '"><div class="trap" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>'
            . Parts::field('Name', 'name', $r->isPost() ? $r->text('name', 60) : '', 'required maxlength="40" autocomplete="username"') . Parts::field('Email', 'mail', $r->isPost() ? $r->text('mail', 190) : '', 'required maxlength="190" autocomplete="email"', 'email') . Parts::field('Password', 'password', '', 'required minlength="8" autocomplete="new-password"', 'password')
            . '<p><button class="btn solid">Join</button></p></form><p class="deck other">Here before? <a href="' . e(url('/sign-in', ['to' => self::to()])) . '">Sign in</a></p>');
    }

    public static function join(): string|Response
    {
        return self::attempt(function () {
            $r = app()->req;
            if (app()->me) return Response::go('/me');
            if (!app()->settings->on('join')) throw new Stop(403, 'New members cannot join at the moment.');
            $t = (int) strstr($r->text('when'), '.', true);      // (int) alone would read "12.3e4" as a power
            if ($r->text('website') !== '' || !hash_equals(self::mark($t), $r->text('when')) || now() - $t < 2 || now() - $t > 86400) throw new Stop(422, 'That was too fast. Send it once more.');
            Members::name($r->text('name', 60));
            Members::mail($r->text('mail', 200));
            if (mb_strlen($r->raw('password')) < 8) throw new Stop(422, 'A password has at least 8 characters.');
            self::limit('join|' . $r->net(), 5, 3600, 'Too many new accounts from your network. Try again in an hour.');
            $ask = app()->settings->on('join_confirm');
            $id = Members::add($r->text('name', 60), $r->text('mail', 200), $r->raw('password'), !$ask);
            app()->session->start($id, true);
            app()->me = app()->session->member();
            $sent = !$ask || Members::sendConfirm(app()->me);
            return $ask ? Response::go('/me', ['new' => $sent ? '1' : '2']) : Response::go(self::to());
        }, self::joinForm(...));
    }

    public static function confirm(string|int $key): string|Response
    {
        $t = Members::look('confirm', (string) $key) ?? throw new Stop(404, 'This link has been used or is too old. Ask for a new one in your account.');
        $db = app()->db;
        $m = Members::get($t['member']);
        try {
            // the same link also carries a new address
            $db->update('members', ['confirmed' => 1, 'mail' => $t['data'], 'mail_key' => Members::key($t['data'])], ['id' => $t['member']]);
        } catch (\PDOException $e) { throw Db::duplicate($e) ? new Stop(422, 'There is another account with this email address.') : $e; }
        $db->delete('tokens', ['id' => $t['id']]);
        return Show::small('Email confirmed', '<p class="deck">Thank you, ' . e($m['name']) . '.</p><p class="bar"><a class="btn solid" href="' . e(url('/')) . '">Front page</a></p>');
    }

    /* ---------- signing in ---------- */

    public static function signInForm(string $bad = ''): string|Response
    {
        if (app()->me) return Response::go(self::to());
        return Show::small('Sign in', Parts::bad($bad) . '<form method="post" class="sheet" action="' . e(url('/sign-in')) . '">' . self::hidden() . Parts::field('Name or email', 'who', app()->req->isPost() ? app()->req->text('who', 190) : '', 'required autocomplete="username"') . Parts::field('Password', 'password', '', 'required autocomplete="current-password"', 'password') . Parts::tick('Stay signed in', 'stay', app()->req->isPost() ? app()->req->on('stay') : true)
            . '<p class="bar"><button class="btn solid">Sign in</button><a class="btn" href="' . e(url('/forgot')) . '">Forgot password</a></p></form>' . (app()->settings->on('join') ? '<p class="deck other">New here? <a href="' . e(url('/join', ['to' => self::to()])) . '">Join</a></p>' : ''));
    }

    public static function signIn(): string|Response
    {
        return self::attempt(function () {
            $r = app()->req;
            $who = $r->text('who', 190);
            $wait = 'Too many tries. Wait 15 minutes, then try again.';
            self::limit('in|' . $r->net(), 30, 900, $wait);
            self::limit('in|' . $r->net() . '|' . Members::key($who), 8, 900, $wait);
            $m = Members::find($who);
            if (!Members::fits($m, $r->raw('password'))) throw new Stop(422, 'The name or the password is wrong.');
            if (password_needs_rehash($m['password'], PASSWORD_DEFAULT)) app()->db->update('members', ['password' => password_hash($r->raw('password'), PASSWORD_DEFAULT)], ['id' => $m['id']]);
            (new Limiter(app()->db))->clear('in|' . $r->net() . '|' . Members::key($who));
            app()->session->start($m['id'], $r->on('stay'));
            return Response::go(self::to());
        }, self::signInForm(...));
    }

    public static function signOut(): Response { app()->session->end(); return Response::go('/'); }

    public static function forgotForm(string $bad = ''): string
    {
        return Show::small('Forgot password', Parts::bad($bad) . '<form method="post" class="sheet" action="' . e(url('/forgot')) . '">' . form_key() . Parts::field('Email', 'mail', app()->req->isPost() ? app()->req->text('mail', 190) : '', 'required autocomplete="email"', 'email') . '<p><button class="btn solid">Send me a link</button></p></form>');
    }

    public static function forgot(): string|Response
    {
        return self::attempt(function () {
            $mail = Members::mail(app()->req->text('mail', 200));
            self::limit('forgot|' . app()->req->net(), 8, 3600, 'Too many tries. Wait an hour, then try again.');
            $m = Members::find($mail);
            if ($m && (new Limiter(app()->db))->hit("forgot|$m[id]", 3, 3600)) {
                $t = Members::token('reset', $m['id'], 7200);
                app()->mailer()->send($m['mail'], 'New password', "Hello $m[name],\n\nopen this link to choose a new password:\n" . full_url("/reset/$t") . "\n\nIt works for two hours. If you did not ask for this, ignore this mail.\n");
            }
            return Show::small('Look into your mail', '<p class="deck">If there is an account with this address, a link is on its way.</p>');
        }, self::forgotForm(...));
    }

    public static function resetForm(string|int $key, string $bad = ''): string
    {
        Members::look('reset', (string) $key) ?? throw new Stop(404, 'This link has been used or is too old. Ask for a new one.');
        return Show::small('New password', Parts::bad($bad) . '<form method="post" class="sheet">' . form_key() . Parts::field('New password', 'password', '', 'required minlength="8" autocomplete="new-password"', 'password') . '<p><button class="btn solid">Save</button></p></form>');
    }

    public static function reset(string|int $key): string|Response
    {
        return self::attempt(function () use ($key) {
            $t = Members::look('reset', (string) $key) ?? throw new Stop(404, 'This link has been used or is too old. Ask for a new one.');
            app()->db->update('members', ['password' => Members::password(app()->req->raw('password')), 'confirmed' => 1], ['id' => $t['member'], 'gone' => 0]);
            app()->db->delete('tokens', ['id' => $t['id']]);
            app()->session->endAll($t['member']);
            app()->session->start($t['member'], true);
            return Response::go('/me', ['ok' => 'password']);
        }, fn ($bad) => self::resetForm($key, $bad));
    }

    /* ---------- my account ---------- */

    private const SAID = ['profile' => 'Saved.', 'password' => 'The new password is saved.', 'out' => 'You are signed out everywhere else.', 'mail' => 'Open the link in the mail we have just sent.', 'again' => 'The mail is on its way.', 'failed' => 'The mail could not be sent. Try again later.'];

    public static function me(string $bad = ''): string
    {
        $m = me();
        $r = app()->req;
        $new = $r->isPost() ? '' : $r->text('new');
        $good = $r->isPost() ? '' : ($new === '1' ? 'Welcome. Open the link in the mail we have just sent to confirm your address.' : ($new === '2' ? 'Welcome. The mail with your link could not be sent, try it again below.' : (self::SAID[$r->text('ok')] ?? '')));
        return Show::page($m['name'], view('me', ['m' => $m, 'typed' => fn (string $k) => $r->isPost() && is_string($r->post[$k] ?? null) ? $r->post[$k] : $m[$k], 'bad' => $bad, 'good' => $good, 'label' => \News\Site\Groups::labels([$m['id']])[$m['id']] ?? '']), ['hide' => true]);
    }

    public static function save(string $part): string|Response
    {
        $m = me();
        return self::attempt(function () use ($part, $m) {
            $r = app()->req;
            $db = app()->db;
            $sure = function () use ($m, $r) { self::limit("sure|$m[id]", 10, 900, 'Too many tries. Wait 15 minutes, then try again.'); if (!Members::fits($m, $r->raw('now'))) throw new Stop(422, 'Your password is wrong.'); };
            switch ($part) {
                case 'profile':
                    $name = Members::name($r->text('name', 60));
                    if ($name !== $m['name']) {
                        self::limit("name|$m[id]", 3, 86400, 'You have changed your name often today. Try again tomorrow.');
                        Members::rename($m['id'], $name);
                        $db->run('UPDATE {articles} SET byline = ? WHERE author = ? AND byline = ?', [$name, $m['id'], $m['name']]);
                        // also where changes are not published yet
                        foreach ($db->all('SELECT id, work FROM {articles} WHERE author = ? AND work IS NOT NULL', [$m['id']]) as $a) if (($w = json_decode($a['work'], true)) && ($w['byline'] ?? '') === $m['name']) $db->update('articles', ['work' => json_encode(['byline' => $name] + $w, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], ['id' => $a['id']]);
                    }
                    $db->update('members', ['about' => mb_substr($r->text('about', 1000), 0, 1000)], ['id' => $m['id']]);
                    return Response::go('/me', ['ok' => 'profile']);
                case 'password':
                    $sure();
                    $db->update('members', ['password' => Members::password($r->raw('password'))], ['id' => $m['id']]);
                    app()->session->endAll($m['id'], true);
                    return Response::go('/me', ['ok' => 'password']);
                case 'mail':
                    $sure();
                    $mail = Members::mail($r->text('mail', 200));
                    if (Members::key($mail) !== $m['mail_key'] && Members::find($mail)) throw new Stop(422, 'There is another account with this email address.');
                    self::limit("mail|$m[id]", 5, 3600, 'Wait an hour, then try again.');
                    return Response::go('/me', ['ok' => Members::sendConfirm(['mail' => $mail] + $m) ? 'mail' : 'failed']);
                case 'again':
                    if ($m['confirmed']) return Response::go('/me');
                    self::limit("mail|$m[id]", 5, 3600, 'Wait an hour, then try again.');
                    return Response::go('/me', ['ok' => Members::sendConfirm($m) ? 'again' : 'failed']);
                case 'out':
                    app()->session->endAll($m['id'], true);
                    return Response::go('/me', ['ok' => 'out']);
                case 'delete':
                    $sure();
                    if (!$r->on('sure')) throw new Stop(422, 'Tick the box first.');
                    Members::erase($m['id']);
                    app()->session->end();
                    Log::add('Account deleted', $m['name']);
                    return Response::go('/');
            }
            throw new Stop(404);
        }, self::me(...));
    }
}
