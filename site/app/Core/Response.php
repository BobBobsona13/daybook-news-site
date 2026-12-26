<?php
namespace News\Core;

final class Response
{
    public array $headers = ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'private, no-store'];

    public function __construct(public string $body = '', public int $status = 200) {}

    public static function go(string $path, array $query = [], int $status = 303): self { return (new self('', $status))->with('Location', url($path, $query)); }

    public static function away(string $address): self
    {
        return (new self('', 302))->with('Location', preg_replace_callback('/[^\x21-\x7e]/', fn ($m) => rawurlencode($m[0]), $address))->with('X-Robots-Tag', 'noindex');
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return (new self(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $status))->with('Content-Type', 'application/json; charset=utf-8');
    }

    public static function text(string $body, string $type = 'text/plain'): self { return (new self($body))->with('Content-Type', "$type; charset=utf-8")->with('Cache-Control', 'public, max-age=600'); }

    public function with(string $name, string $value): self { $this->headers[$name] = $value; return $this; }

    public function send(bool $head = false): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header_remove('X-Powered-By');
            $scripts = (App::$it->foreign ?? false) ? '' : "default-src 'self'; script-src 'self' 'nonce-" . (App::$it->nonce ?? '') . "'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; frame-src https://www.youtube-nocookie.com https://player.vimeo.com; ";
            $all = $this->headers + [
                'Content-Security-Policy' => $scripts . "object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'",
                'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'strict-origin-when-cross-origin', 'X-Frame-Options' => 'SAMEORIGIN',
            ];
            // said in both ways: web servers with rules about how long to keep things only leave alone what has a date
            $keep = preg_match('/max-age=(\d+)/', $all['Cache-Control'], $m) ? now() + (int) $m[1] : 0;
            foreach ($all + ['Expires' => gmdate('D, d M Y H:i:s', $keep) . ' GMT'] as $k => $v) header("$k: $v");
        }
        if (!$head) echo $this->body;
    }
}
