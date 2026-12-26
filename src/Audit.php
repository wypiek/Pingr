<?php
declare(strict_types=1);

namespace Pingr;

final class Audit
{
    public const KEEP_DAYS = 90;

    public static function log(string $event, ?int $userId, string $detail = ''): void
    {
        Db::exec(
            'INSERT INTO audit_log (user_id, event, detail, ip, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $event, mb_substr($detail, 0, 200), PHP_SAPI === 'cli' ? 'console' : Request::ip(), time()]
        );
    }
}
