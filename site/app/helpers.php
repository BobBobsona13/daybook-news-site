<?php
use News\Core\{App, Stop};
use News\Site\Rights;

function app(): App { return App::$it; }

function now(): int { return App::$time ?? time(); }

function setting(string $name): string { return app()->settings->get($name); }

/** Every value printed on a page goes through here. */
function e(string|int|float|null $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8'); }

/** The only way links are made, so the site also works in a folder and on servers without rewriting. */
function url(string $path = '/', array $query = []): string
{
    [$path, $hash] = array_pad(explode('#', $path, 2), 2, null);
    $q = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    $p = implode('/', array_map('rawurlencode', explode('/', $path)));
    $u = app()->req->base . (app()->config['pretty'] ?? false ? $p . ($q ? "?$q" : '') : ($path === '/' ? '/' . ($q ? "?$q" : '') : "/index.php?$p" . ($q ? "&$q" : '')));
    return $u . ($hash === null ? '' : "#$hash");
}

/** A full address for mails, feeds and shared links. Uses what was saved at install, never what the browser claims. */
function full_url(string $path = '/', array $query = []): string { return rtrim(app()->config['address'], '/') . substr(url($path, $query), strlen(app()->req->base)); }

function asset(string $file): string { return app()->req->base . "/assets/$file?" . SITE; }

/** The readable part of an address. */
function slug(string $name, int $max = 70): string
{
    static $t = null;
    if (class_exists(\Transliterator::class)) $t ??= \Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
    $s = str_replace(['’', "'"], '', $name);
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $t ? (string) $t->transliterate($s) : strtolower($s)), '-');
    return strlen($s) <= $max ? $s : trim(preg_replace('/-[^-]*$/', '', substr($s, 0, $max + 1)), '-');
}

function can(string $right, ?int $section = null): bool { return Rights::can(app()->me, $right, $section); }

/** Ends here when the person may not do this. */
function need(string $right, ?int $section = null): void
{
    if (can($right, $section)) return;
    throw app()->me ? new Stop(403, 'You may not do this.') : new Stop(401, 'Sign in first.');
}

function me(): array { return app()->me ?? throw new Stop(401, 'Sign in first.'); }

function cookie(string $name, string $value, int $until): void
{
    if (headers_sent()) return;
    setcookie($name, $value, ['expires' => $until, 'path' => app()->req->base . '/', 'secure' => app()->req->https(), 'httponly' => true, 'samesite' => 'Lax']);
}

function form_key(): string { return '<input type="hidden" name="form_key" value="' . app()->session->key() . '">'; }

/** A page part from views/. */
function view(string $_name, array $_data = []): string
{
    extract($_data, EXTR_SKIP);
    ob_start();
    try { require app()->root . "/app/views/$_name.php"; } catch (\Throwable $x) { ob_end_clean(); throw $x; }
    return ob_get_clean();
}

/** Longer work than a normal page. */
function patient(int $seconds): void { if (function_exists('set_time_limit')) @set_time_limit($seconds); }

function count_words(int $n, string $one, string $many): string { return number_format($n) . ' ' . ($n === 1 ? $one : $many); }

/** Text somebody typed in a plain box: paragraphs, line breaks, and addresses that can be pressed. */
function plain(string $text, bool $links = true): string
{
    $out = '';
    foreach (preg_split('/\n{2,}/', trim($text)) as $p) {
        $p = e($p);
        if ($links) $p = preg_replace_callback('~https?://[^\s<]+?(?=[.,;:!?)]*(?:\s|$|&quot;|&\#039;|&apos;))~u', fn ($m) => "<a href=\"$m[0]\" rel=\"nofollow ugc noopener\">" . (mb_strlen($m[0]) > 60 ? mb_substr($m[0], 0, 56) . '…' : $m[0]) . '</a>', $p);
        $out .= '<p>' . nl2br($p, false) . '</p>';
    }
    return $out;
}

/** The start of a text, cut at a word. */
function short(string $text, int $max): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    return mb_strlen($text) <= $max ? $text : rtrim(preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, $max)), ' ,.;:') . '…';
}

/* ---------- time, in the zone of the site ---------- */

function at(int $t): \DateTimeImmutable
{
    static $zones = [];
    $z = setting('timezone');
    return (new \DateTimeImmutable("@$t"))->setTimezone($zones[$z] ??= new \DateTimeZone($z));
}

function clock(int $t): string { return at($t)->format(setting('clock') === '12' ? 'g:i a' : 'H:i'); }

function day(int $t, bool $week = false): string { return at($t)->format(($week ? 'l ' : '') . 'j F' . (at($t)->format('Y') === at(now())->format('Y') ? '' : ' Y')); }

function moment(int $t): string { return day($t, true) . ', ' . clock($t); }

function ago(int $t): string
{
    $s = now() - $t;
    if ($s < -59) return moment($t);
    if ($s < 60) return 'Just now';
    if ($s < 3600) return count_words(intdiv($s, 60), 'minute', 'minutes') . ' ago';
    if ($s < 86400 && ($s < 43200 || at($t)->format('Y-m-d') === at(now())->format('Y-m-d'))) return count_words(intdiv($s, 3600), 'hour', 'hours') . ' ago';
    if (at($t)->format('Y-m-d') === at(now())->modify('-1 day')->format('Y-m-d')) return 'Yesterday';
    return day($t);
}

function stamp(int $t, ?string $text = null, string $class = ''): string { return '<time datetime="' . gmdate('Y-m-d\TH:i:s\Z', $t) . '"' . ($class ? " class=\"$class\"" : '') . '>' . e($text ?? ago($t)) . '</time>'; }

/** "2026-12-25T15:02" as it was typed, in the zone of the site. */
function typed_time(string $s): ?int
{
    $d = preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d/', $s) ? \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', substr($s, 0, 16), new \DateTimeZone(setting('timezone'))) : false;
    return $d ? $d->getTimestamp() : null;
}

function length(int $s): string { return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s, 60) % 60, $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60); }
