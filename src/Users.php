<?php
declare(strict_types=1);

namespace Pingr;

/** Looking people up, and the rules for who may see and do what. All privacy checks live here. */
final class Users
{
    /** The columns the avatar(), user_link() and user_card() helpers need. */
    public const CARD = 'u.id AS uid, u.username, u.display_name, u.avatar_photo_id, u.last_seen_at';
    private const RESERVED = ['admin', 'administrator', 'moderator', 'mod', 'support', 'root', 'system', 'staff', 'security', 'pingr', 'help'];

    /** SQL condition: user "u" is not banned, and neither side has blocked the other. Bind :me. */
    public const VISIBLE = 'u.banned_at IS NULL AND NOT EXISTS (
        SELECT 1 FROM blocks b WHERE (b.user_id = u.id AND b.blocked_id = :me) OR (b.user_id = :me AND b.blocked_id = u.id))';

    public static function byName(string $username): array
    {
        $user = Db::row('SELECT *, id AS uid FROM users WHERE username = ?', [$username]);
        return $user ?? throw HttpError::notFound();
    }

    public static function byId(int $id): array
    {
        return Db::row('SELECT *, id AS uid FROM users WHERE id = ?', [$id]) ?? throw HttpError::notFound();
    }

    /** Someone the logged-in user may know exists and deal with: not themselves, not banned, not blocked. */
    public static function other(string $username): array
    {
        $user = self::byName($username);
        if ($user['id'] === Auth::id()) {
            throw new HttpError(422, 'You cannot do that to yourself, silly.');
        }
        if ($user['banned_at'] !== null || self::blocked(Auth::id(), $user['id'])) {
            throw HttpError::notFound();
        }
        return $user;
    }

    public static function areFriends(int $a, int $b): bool
    {
        return Db::value('SELECT 1 FROM friends WHERE user_id = ? AND friend_id = ?', [$a, $b]) !== null;
    }

    public static function blocked(int $a, int $b): bool
    {
        return Db::value(
            'SELECT 1 FROM blocks WHERE (user_id = :a AND blocked_id = :b) OR (user_id = :b AND blocked_id = :a)',
            [':a' => $a, ':b' => $b]
        ) !== null;
    }

    /** May $viewer (null = not logged in) see this person's profile, blog and photos? */
    public static function canView(?array $viewer, array $user): bool
    {
        if ($viewer !== null && ($viewer['is_admin'] || $viewer['id'] === $user['id'])) {
            return true;
        }
        if ($user['banned_at'] !== null || ($viewer !== null && self::blocked($viewer['id'], $user['id']))) {
            return false;
        }
        return match ($user['visibility']) {
            'public' => true,
            'members' => $viewer !== null,
            default => $viewer !== null && self::areFriends($viewer['id'], $user['id']),
        };
    }

    /** May $viewer see the name and picture? Members see these even when the profile is friends-only. */
    public static function canViewCard(?array $viewer, array $user): bool
    {
        return self::canView($viewer, $user)
            || ($viewer !== null && $user['banned_at'] === null && !self::blocked($viewer['id'], $user['id']));
    }

    public static function requireView(array $user): void
    {
        if (!self::canView(Auth::user(), $user)) {
            throw HttpError::notFound();
        }
    }

    /**
     * Creates an account and returns [id, recovery code]. The code cannot be looked up again.
     * $alsoDo gets the new id and runs in the same transaction: if it throws, no account is made.
     */
    public static function create(string $username, string $password, bool $admin = false, ?callable $alsoDo = null): array
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]{2,19}$/D', $username) !== 1) {
            throw new HttpError(422, 'Usernames are 3 to 20 letters, numbers or underscores, and start with a letter.');
        }
        if (!$admin && in_array(strtolower($username), self::RESERVED, true)) {
            throw new HttpError(422, 'That username is reserved. Please pick another.');
        }
        Auth::checkNewPassword($password, $username);
        $code = Crypto::recoveryCode();
        $hash = Auth::hashPassword($password);
        $id = Db::tx(static function () use ($username, $hash, $code, $admin, $alsoDo): int {
            if (Db::value('SELECT 1 FROM users WHERE username = ?', [$username]) !== null) {
                throw new HttpError(422, 'Somebody already has that username. Please pick another.');
            }
            $id = Db::insert(
                'INSERT INTO users (username, display_name, password_hash, recovery_hash, is_admin, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$username, $username, $hash, Crypto::recoveryHash($code), $admin, time()]
            );
            if ($alsoDo !== null) {
                $alsoDo($id);
            }
            return $id;
        });
        Audit::log('account.created', $id);
        return [$id, $code];
    }

    /** Replaces the recovery code and returns the new one. */
    public static function newRecoveryCode(int $id): string
    {
        $code = Crypto::recoveryCode();
        Db::exec('UPDATE users SET recovery_hash = ? WHERE id = ?', [Crypto::recoveryHash($code), $id]);
        return $code;
    }

    public static function befriend(int $a, int $b): void
    {
        Db::tx(static function () use ($a, $b): void {
            foreach ([[$a, $b], [$b, $a]] as $pair) {
                Db::exec('INSERT OR IGNORE INTO friends (user_id, friend_id, created_at) VALUES (?, ?, ?)', [...$pair, time()]);
                Db::exec('DELETE FROM friend_requests WHERE from_id = ? AND to_id = ?', $pair);
            }
        });
    }

    public static function unfriend(int $a, int $b): void
    {
        Db::exec('DELETE FROM friends WHERE (user_id = :a AND friend_id = :b) OR (user_id = :b AND friend_id = :a)', [':a' => $a, ':b' => $b]);
    }

    /** Deletes the account and, through foreign keys, everything that belongs to it. */
    public static function delete(int $id): void
    {
        $files = array_column(Db::all('SELECT file FROM photos WHERE user_id = ?', [$id]), 'file');
        Db::exec('DELETE FROM users WHERE id = ?', [$id]);
        array_map(Images::delete(...), $files);
    }
}
