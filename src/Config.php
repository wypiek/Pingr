<?php
declare(strict_types=1);

namespace Pingr;

/** Settings come from the environment first, then config.ini, then the defaults below. */
final class Config
{
    private static ?array $file = null;

    private static function get(string $name, string $default): string
    {
        $value = getenv($name);
        if ($value !== false && $value !== '') {
            return $value;
        }
        if (self::$file === null) {
            $path = ROOT . '/config.ini';
            self::$file = is_file($path) ? (parse_ini_file($path, false, INI_SCANNER_RAW) ?: []) : [];
        }
        return (string) (self::$file[$name] ?? $default);
    }

    /** e.g. "https://social.example.com" */
    public static function url(): string
    {
        return strtolower(rtrim(self::get('PINGR_URL', 'http://localhost:8080'), '/'));
    }

    public static function isHttps(): bool
    {
        return str_starts_with(self::url(), 'https://');
    }

    /** Host as the browser sends it, including any non-standard port. */
    public static function host(): string
    {
        return (string) preg_replace(['#^https?://#', self::isHttps() ? '/:443$/' : '/:80$/'], '', self::url());
    }

    public static function dataDir(): string
    {
        return rtrim(self::get('PINGR_DATA', ROOT . '/data'), '/');
    }

    /** @return list<string> */
    public static function trustedProxies(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', self::get('PINGR_TRUSTED_PROXIES', '')))));
    }
}
