<?php
declare(strict_types=1);

namespace Pingr;

/** RFC 6238 codes (SHA-1, 6 digits, 30 seconds), as every authenticator app expects. */
final class Totp
{
    public static function newSecret(): string
    {
        return Crypto::base32(random_bytes(20));
    }

    public static function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), Crypto::base32Decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;
        return str_pad((string) ($number % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /** Returns the time step the code belongs to, or null if it is wrong. Allows 30 s of clock drift. */
    public static function match(string $secret, string $code): ?int
    {
        $code = (string) preg_replace('/\s+/', '', $code);
        $now = intdiv(time(), 30);
        $found = null;
        foreach ([$now - 1, $now, $now + 1] as $step) {
            if (hash_equals(self::code($secret, $step), $code)) {
                $found = $step;
            }
        }
        return $found;
    }

    public static function uri(string $secret, string $username): string
    {
        $issuer = Settings::get('site_name');
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $username)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer);
    }
}
