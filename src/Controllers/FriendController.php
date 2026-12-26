<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Auth, Db, RateLimit, Request, Users, View};

final class FriendController
{
    public static function index(): void
    {
        $id = [':me' => Auth::id()];
        View::show('friends', 'My Friends', [
            'requests' => Db::all('SELECT ' . Users::CARD . ', u.headline FROM friend_requests r JOIN users u ON u.id = r.from_id WHERE r.to_id = :me AND ' . Users::VISIBLE . ' ORDER BY r.created_at', $id),
            'sent' => Db::all('SELECT ' . Users::CARD . ' FROM friend_requests r JOIN users u ON u.id = r.to_id WHERE r.from_id = :me AND ' . Users::VISIBLE . ' ORDER BY r.created_at', $id),
            'friends' => Db::all('SELECT ' . Users::CARD . ', f.top_rank FROM friends f JOIN users u ON u.id = f.friend_id WHERE f.user_id = :me AND ' . Users::VISIBLE . ' ORDER BY u.display_name COLLATE NOCASE', $id),
        ]);
    }

    public static function saveTop(): void
    {
        $chosen = [];
        for ($rank = 1; $rank <= 8; $rank++) {
            $friend = Request::int("top$rank");
            if ($friend > 0 && !in_array($friend, $chosen, true)) {
                $chosen[$rank] = $friend;
            }
        }
        Db::tx(static function () use ($chosen): void {
            Db::exec('UPDATE friends SET top_rank = NULL WHERE user_id = ?', [Auth::id()]);
            foreach ($chosen as $rank => $friend) {
                Db::exec('UPDATE friends SET top_rank = ? WHERE user_id = ? AND friend_id = ?', [$rank, Auth::id(), $friend]);
            }
        });
        Auth::flash('Your Top 8 has been saved. Hope nobody gets upset!');
        View::redirect('/friends');
    }

    /** Sends a request, or accepts one if they already asked. */
    public static function add(string $name): void
    {
        $user = Users::other($name);
        RateLimit::hit('friend', (string) Auth::id(), 60, 86400);
        $message = Db::tx(static function () use ($user): string {
            if (Users::areFriends(Auth::id(), $user['id'])) {
                return 'You are already friends!';
            }
            if (Db::value('SELECT 1 FROM friend_requests WHERE from_id = ? AND to_id = ?', [$user['id'], Auth::id()]) !== null) {
                Users::befriend(Auth::id(), $user['id']);
                return $user['display_name'] . ' is now your friend!';
            }
            Db::exec('INSERT OR IGNORE INTO friend_requests (from_id, to_id, created_at) VALUES (?, ?, ?)', [Auth::id(), $user['id'], time()]);
            return 'Friend request sent!';
        });
        Auth::flash($message);
        View::redirect(Request::next('/u/' . $user['username']));
    }

    /** Turns down their request, or takes back mine. */
    public static function deny(string $name): void
    {
        $user = Users::byName($name);
        Db::exec('DELETE FROM friend_requests WHERE (from_id = :a AND to_id = :b) OR (from_id = :b AND to_id = :a)', [':a' => Auth::id(), ':b' => $user['id']]);
        View::redirect('/friends');
    }

    public static function remove(string $name): void
    {
        Users::unfriend(Auth::id(), Users::byName($name)['id']);
        View::redirect('/friends');
    }

    public static function ping(string $name): void
    {
        $user = Users::other($name);
        RateLimit::hit('ping', (string) Auth::id(), 60, 3600);
        Db::tx(static function () use ($user): void {
            Db::exec('DELETE FROM pings WHERE from_id = ? AND to_id = ?', [$user['id'], Auth::id()]); // a ping back answers theirs
            Db::exec('INSERT INTO pings (from_id, to_id, created_at) VALUES (:a, :b, :now)
                      ON CONFLICT (from_id, to_id) DO UPDATE SET created_at = :now', [':a' => Auth::id(), ':b' => $user['id'], ':now' => time()]);
        });
        Auth::flash('You pinged ' . $user['display_name'] . '!');
        View::redirect(Request::next('/u/' . $user['username']));
    }

    public static function clearPing(string $name): void
    {
        Db::exec('DELETE FROM pings WHERE from_id = ? AND to_id = ?', [Users::byName($name)['id'], Auth::id()]);
        View::redirect('/');
    }

    public static function block(string $name): void
    {
        $user = Users::byName($name);
        if ($user['id'] !== Auth::id()) {
            $pair = [':a' => Auth::id(), ':b' => $user['id']];
            Db::tx(static function () use ($pair): void {
                Db::exec('INSERT OR IGNORE INTO blocks (user_id, blocked_id, created_at) VALUES (:a, :b, :now)', $pair + [':now' => time()]);
                Users::unfriend($pair[':a'], $pair[':b']);
                foreach (['friend_requests', 'pings'] as $table) {
                    Db::exec("DELETE FROM $table WHERE (from_id = :a AND to_id = :b) OR (from_id = :b AND to_id = :a)", $pair);
                }
            });
            Auth::flash('Blocked. They cannot see your profile or contact you while they are logged in.');
        }
        View::redirect('/settings/privacy');
    }

    public static function unblock(string $name): void
    {
        Db::exec('DELETE FROM blocks WHERE user_id = ? AND blocked_id = ?', [Auth::id(), Users::byName($name)['id']]);
        View::redirect('/settings/privacy');
    }
}
