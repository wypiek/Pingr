<?php
declare(strict_types=1);

namespace Pingr;

final class RateLimit
{
    /** Counts one attempt and stops the request if there have been more than $max in $seconds. */
    public static function hit(string $action, string $who, int $max, int $seconds): void
    {
        $now = time();
        // The bucket name is a keyed hash, so no IP addresses are stored here.
        $hits = Db::value(
            'INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (:bucket, 1, :reset)
             ON CONFLICT (bucket) DO UPDATE SET
                 hits = CASE WHEN reset_at <= :now THEN 1 ELSE hits + 1 END,
                 reset_at = CASE WHEN reset_at <= :now THEN :reset ELSE reset_at END
             RETURNING hits',
            [':bucket' => Crypto::mac('rate', $action . '|' . $who), ':reset' => $now + $seconds, ':now' => $now]
        );
        if ($hits > $max) {
            throw new HttpError(429, 'Whoa, slow down! You have done that too many times. Please wait a while and try again.');
        }
    }

    /** Groups IPv6 addresses by /64, because one person usually has a whole /64. */
    public static function network(string $ip): string
    {
        $packed = @inet_pton($ip);
        return $packed !== false && strlen($packed) === 16 ? bin2hex(substr($packed, 0, 8)) : $ip;
    }
}
