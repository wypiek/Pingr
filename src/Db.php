<?php
declare(strict_types=1);

namespace Pingr;

use PDO;
use PDOStatement;

/** Thin wrapper over SQLite. Values are only ever passed as bound parameters. */
final class Db
{
    private static ?PDO $pdo = null;
    private static bool $inTransaction = false;

    public static function path(): string
    {
        return Config::dataDir() . '/pingr.sqlite';
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dir = Config::dataDir();
            if (!is_dir($dir)) {
                mkdir($dir, 0700, true);
            }
            $old = umask(0077);
            self::$pdo = new PDO('sqlite:' . self::path(), null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
            self::$pdo->exec('PRAGMA journal_mode = WAL');
            self::$pdo->exec('PRAGMA synchronous = NORMAL');
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo->exec('PRAGMA secure_delete = ON'); // deleted messages are really gone
            self::$pdo->exec('PRAGMA trusted_schema = OFF');
            self::migrate();
            umask($old);
        }
        return self::$pdo;
    }

    /** Applies migrations/NNN_*.sql files newer than the database. Upgrades need no extra step. */
    private static function migrate(): void
    {
        $files = glob(ROOT . '/migrations/[0-9][0-9][0-9]_*.sql') ?: [];
        $latest = $files === [] ? 0 : (int) substr(basename((string) end($files)), 0, 3);
        if ((int) self::$pdo->query('PRAGMA user_version')->fetchColumn() >= $latest) {
            return;
        }
        self::tx(static function () use ($files): void {
            // Read again now that we hold the write lock: another request may have just done it.
            $current = (int) self::$pdo->query('PRAGMA user_version')->fetchColumn();
            foreach ($files as $file) {
                $number = (int) substr(basename($file), 0, 3);
                if ($number > $current) {
                    self::$pdo->exec((string) file_get_contents($file));
                    self::$pdo->exec('PRAGMA user_version = ' . $number);
                }
            }
        });
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $statement = self::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue(
                is_int($key) ? $key + 1 : $key,
                is_bool($value) ? (int) $value : $value,
                match (true) {
                    $value === null => PDO::PARAM_NULL,
                    is_int($value), is_bool($value) => PDO::PARAM_INT,
                    default => PDO::PARAM_STR,
                }
            );
        }
        $statement->execute();
        return $statement;
    }

    /** Runs a write and returns how many rows it changed. */
    public static function exec(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    /** Runs an INSERT and returns the new id. */
    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function row(string $sql, array $params = []): ?array
    {
        $statement = self::run($sql, $params);
        $row = $statement->fetch();
        $statement->closeCursor();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $row = self::row($sql, $params);
        return $row === null ? null : reset($row);
    }

    /** Takes the write lock up front, so checks made inside $work cannot go stale. */
    public static function tx(callable $work): mixed
    {
        $pdo = self::pdo();
        if (self::$inTransaction) {
            return $work();
        }
        $pdo->exec('BEGIN IMMEDIATE');
        self::$inTransaction = true;
        try {
            $result = $work();
            $pdo->exec('COMMIT');
            return $result;
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        } finally {
            self::$inTransaction = false;
        }
    }
}
