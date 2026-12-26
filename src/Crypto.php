<?php
declare(strict_types=1);

namespace Pingr;

final class Crypto
{
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private static ?string $key = null;

    /** 32 random bytes in data/secret.key, created on first use. */
    private static function key(): string
    {
        if (self::$key === null) {
            $path = Config::dataDir() . '/secret.key';
            if (!is_file($path)) {
                if (!is_dir(dirname($path))) {
                    mkdir(dirname($path), 0700, true);
                }
                // link() fails if the file already exists, so two first requests cannot make two keys.
                $temp = $path . '.' . bin2hex(random_bytes(6));
                $old = umask(0077);
                file_put_contents($temp, bin2hex(random_bytes(32)));
                umask($old);
                @link($temp, $path);
                unlink($temp);
            }
            $key = hex2bin(trim((string) file_get_contents($path)));
            if ($key === false || strlen($key) !== 32) {
                throw new \RuntimeException('data/secret.key is damaged. Restore it from a backup.');
            }
            self::$key = $key;
        }
        return self::$key;
    }

    /** $purpose keeps MACs made for one use from being valid for another. */
    public static function mac(string $purpose, string $value): string
    {
        return hash_hmac('sha256', $purpose . "\0" . $value, self::key());
    }

    public static function token(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    public static function decrypt(string $boxed): string
    {
        $raw = (string) base64_decode($boxed, true);
        $plain = sodium_crypto_secretbox_open(
            substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            self::key()
        );
        if ($plain === false) {
            throw new \RuntimeException('Could not decrypt: data/secret.key does not match this database.');
        }
        return $plain;
    }

    public static function base32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::BASE32[(int) bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    public static function base32Decode(string $text): string
    {
        $bits = '';
        foreach (str_split($text) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::BASE32, $char)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $out .= chr((int) bindec($chunk));
            }
        }
        return $out;
    }

    /** 125 random bits, shown to the user once: "ABCDE-FGHIJ-KLMNO-PQRST-UVWXY". */
    public static function recoveryCode(): string
    {
        return implode('-', str_split(substr(self::base32(random_bytes(16)), 0, 25), 5));
    }

    /** A plain fast hash is fine here because the code is random, not something a person chose. */
    public static function recoveryHash(string $code): string
    {
        return hash('sha256', (string) preg_replace('/[^A-Z2-7]/', '', strtoupper($code)));
    }
}
