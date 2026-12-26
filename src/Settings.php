<?php
declare(strict_types=1);

namespace Pingr;

/** Site-wide options an admin can change from the control panel. */
final class Settings
{
    private const DEFAULTS = [
        'site_name' => 'Pingr',
        'registration' => 'invite',   // invite | open | closed
        'member_invites' => '1',      // may ordinary members create invites?
        'news' => '',
        'timezone' => 'UTC',
    ];
    private static ?array $cache = null;

    public static function get(string $name): string
    {
        self::$cache ??= array_column(Db::all('SELECT name, value FROM settings'), 'value', 'name') + self::DEFAULTS;
        return self::$cache[$name];
    }

    public static function set(string $name, string $value): void
    {
        if (!isset(self::DEFAULTS[$name])) {
            throw new \InvalidArgumentException('Unknown setting ' . $name);
        }
        Db::exec('INSERT INTO settings (name, value) VALUES (?, ?)
                  ON CONFLICT (name) DO UPDATE SET value = excluded.value', [$name, $value]);
        self::$cache = null;
    }
}
