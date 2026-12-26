<?php
namespace News\Core;

use News\Site\Settings;

/** What every part of the site may ask for. */
final class App
{
    public static App $it;
    /** Set by tests to stand still in time. */
    public static ?int $time = null;
    public Db $db;
    public Session $session;
    public Settings $settings;
    public ?array $me = null;
    /** Pages with code from an ad company cannot limit scripts. */
    public bool $foreign = false;
    public string $nonce;

    public function __construct(public readonly string $root, public readonly array $config, public readonly Request $req)
    {
        self::$it = $this;
        $this->nonce = bin2hex(random_bytes(12));
        if (!$config) return;
        $this->db = Db::open($config['db']);
        $this->settings = new Settings($this->db);
        $this->session = new Session($this->db, $req);
    }

    public function data(string $path = ''): string { return rtrim($this->config['data'] ?? "$this->root/data", '/') . ($path === '' ? '' : "/$path"); }

    public function media(string $path = ''): string { return rtrim($this->config['media'] ?? "$this->root/media", '/') . ($path === '' ? '' : "/$path"); }

    public function mailer(): Mailer
    {
        $s = $this->settings;
        $how = $this->config['mail'] ?? $s->get('mail_how');
        return new Mailer($how, $s->get('mail_from'), $s->get('name'), $this->data(), ['host' => $s->get('smtp_host'), 'port' => (int) $s->get('smtp_port'), 'secure' => $s->get('smtp_secure'), 'user' => $s->get('smtp_user'), 'password' => $s->get('smtp_password') === '' ? '' : (new Safe($this->config['secret']))->open($s->get('smtp_password'))], $this->config['address']);
    }
}
