<?php
declare(strict_types=1);

namespace Pingr;

/** Everything read from the visitor goes through here, so it is always a clean, bounded string or int. */
final class Request
{
    public static function method(): string
    {
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        return $method === 'HEAD' ? 'GET' : $method;
    }

    public static function path(): string
    {
        return rawurldecode(explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0]);
    }

    /** The visitor's address. Forwarded headers only count when they come from a trusted proxy. */
    public static function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $hops = explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
        while (self::isTrustedProxy($ip) && $hops !== []) {
            $next = trim((string) array_pop($hops));
            if (filter_var($next, FILTER_VALIDATE_IP) === false) {
                break;
            }
            $ip = $next;
        }
        return $ip;
    }

    private static function isTrustedProxy(string $ip): bool
    {
        foreach (Config::trustedProxies() as $range) {
            [$base, $bits] = explode('/', $range, 2) + [1 => null];
            $a = @inet_pton($ip);
            $b = @inet_pton($base);
            if ($a === false || $b === false || strlen($a) !== strlen($b)) {
                continue;
            }
            $bits = $bits === null ? strlen($a) * 8 : (int) $bits;
            $bytes = intdiv($bits, 8);
            $mask = 0xFF << (8 - $bits % 8) & 0xFF;
            if (substr($a, 0, $bytes) === substr($b, 0, $bytes)
                && ($bits % 8 === 0 || (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask))) {
                return true;
            }
        }
        return false;
    }

    /** A text field exactly as typed. Use for passwords; use text() for everything else. */
    public static function raw(string $name): string
    {
        $value = $_POST[$name] ?? $_GET[$name] ?? '';
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? $value : '';
    }

    /** A cleaned text field: no control or direction-override characters, trimmed, at most $max long. */
    public static function text(string $name, int $max, bool $multiline = false): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", self::raw($name));
        if (!$multiline) {
            $value = str_replace(["\n", "\t"], ' ', $value);
        }
        $value = trim((string) preg_replace(
            '/[\x{0}-\x{8}\x{B}-\x{1F}\x{7F}-\x{9F}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u',
            '',
            $value
        ));
        if (mb_strlen($value) > $max) {
            throw new HttpError(422, "That is too long. The limit is $max characters.");
        }
        return $value;
    }

    /** Same as text(), but the field has to be filled in. */
    public static function required(string $name, int $max, string $label, bool $multiline = false): string
    {
        $value = self::text($name, $max, $multiline);
        if ($value === '') {
            throw new HttpError(422, "$label cannot be empty.");
        }
        return $value;
    }

    public static function int(string $name): int
    {
        $value = filter_var(self::raw($name), FILTER_VALIDATE_INT);
        return $value === false ? 0 : $value;
    }

    public static function choice(string $name, array $allowed, string $default): string
    {
        $value = self::raw($name);
        return in_array($value, $allowed, true) ? $value : $default;
    }

    public static function page(): int
    {
        return min(10_000, max(1, self::int('page')));
    }

    /** A path on this site to go to afterwards. Anything that could leave the site becomes $default. */
    public static function next(string $default): string
    {
        $next = self::raw('next');
        return preg_match('#^/(?:[A-Za-z0-9_][A-Za-z0-9_/?=&.-]*)?$#D', $next) === 1 ? $next : $default;
    }
}
