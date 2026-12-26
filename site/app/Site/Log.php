<?php
namespace News\Site;

/** What the team did. */
final class Log
{
    public static function add(string $what, string $about = ''): void
    {
        app()->db->insert('log', ['member' => (int) (app()->me['id'] ?? 0), 'what' => $what, 'about' => mb_substr($about, 0, 300), 'at' => now()]);
    }
}
