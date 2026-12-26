<?php
namespace News\Site;

use News\Core\Db;

final class Settings
{
    public const START = [
        'schema' => '0', 'founder' => '0', 'name' => 'Daybook', 'line' => '', 'logo' => '0', 'timezone' => 'UTC', 'clock' => '24',
        'join' => '1', 'join_confirm' => '1',
        'likes_articles' => '1', 'likes_comments' => '1', 'comments' => '1', 'replies' => '1', 'hold_first' => '1', 'hold_links' => '0', 'close_after' => '14', 'comment_seconds' => '15', 'bad_words' => '',
        'video_mb' => '500',
        'ads' => '1', 'ads_ask' => 'ask', 'ads_word' => 'Advertisements', 'ads_head' => '', 'ads_txt' => '', 'ads_most' => '2',
        'front' => '', 'example' => '0', 'tidied' => '0',
        'mail_how' => 'mail', 'mail_from' => '', 'smtp_host' => '', 'smtp_port' => '465', 'smtp_secure' => 'tls', 'smtp_user' => '', 'smtp_password' => '',
    ];

    private ?array $all = null;

    public function __construct(private Db $db) {}

    public function get(string $name): string
    {
        $this->all ??= array_column($this->db->all('SELECT name, value FROM {settings}'), 'value', 'name');
        return $this->all[$name] ?? self::START[$name] ?? '';
    }

    public function on(string $name): bool { return $this->get($name) === '1'; }

    public function set(string $name, string|int|bool $value): void
    {
        $this->db->put('settings', ['name' => $name], ['value' => is_bool($value) ? (string) (int) $value : (string) $value]);
        $this->all = null;
    }

    /** @return array{lead:int,three:list<int>,parts:array<string,bool>,rows:list<int>,off:list<int>} */
    public function front(): array
    {
        $f = json_decode($this->get('front'), true) ?: [];
        $int = fn ($l) => array_values(array_map('intval', is_array($l) ? $l : []));
        $three = $int($f['three'] ?? []);
        return ['lead' => (int) ($f['lead'] ?? 0), 'three' => array_slice(array_pad($three, 3, 0), 0, 3), 'parts' => array_map(fn ($k) => (bool) ($f['parts'][$k] ?? true), ['latest' => 'latest', 'three' => 'three', 'watch' => 'watch', 'voice' => 'voice', 'talked' => 'talked']), 'rows' => $int($f['rows'] ?? []), 'off' => $int($f['off'] ?? [])];
    }
}
