<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Auth, Db, Request, Users, View};

final class HomeController
{
    public static function index(): void
    {
        $me = Auth::user();
        if ($me === null) {
            View::show('welcome', 'Welcome', [
                'members' => (int) Db::value('SELECT COUNT(*) FROM users WHERE banned_at IS NULL'),
                'cool' => Db::all('SELECT ' . Users::CARD . " FROM users u WHERE u.visibility = 'public' AND u.banned_at IS NULL ORDER BY u.id DESC LIMIT 4"),
            ]);
            return;
        }
        $id = [':me' => $me['id']];
        $visible = Users::VISIBLE;
        View::show('home', 'Home', [
            'me' => $me,
            'friendCount' => (int) Db::value("SELECT COUNT(*) FROM friends f JOIN users u ON u.id = f.friend_id WHERE f.user_id = :me AND $visible", $id),
            'newComments' => (int) Db::value(
                "SELECT COUNT(*) FROM profile_comments c JOIN users u ON u.id = c.author_id
                 WHERE c.profile_id = :me AND c.author_id <> :me AND c.created_at > :seen AND $visible",
                $id + [':seen' => $me['comments_seen_at']]
            ),
            'pings' => Db::all('SELECT ' . Users::CARD . ", p.created_at FROM pings p JOIN users u ON u.id = p.from_id
                WHERE p.to_id = :me AND $visible ORDER BY p.created_at DESC LIMIT 20", $id),
            'bulletins' => Db::all('SELECT ' . Users::CARD . ", b.id, b.subject, b.created_at FROM bulletins b JOIN users u ON u.id = b.user_id
                WHERE (b.user_id = :me OR b.user_id IN (SELECT friend_id FROM friends WHERE user_id = :me)) AND $visible ORDER BY b.id DESC LIMIT 6", $id),
            'posts' => Db::all('SELECT ' . Users::CARD . ", p.id, p.title, p.body, p.created_at FROM posts p JOIN users u ON u.id = p.user_id
                WHERE p.user_id IN (SELECT friend_id FROM friends WHERE user_id = :me) AND $visible ORDER BY p.id DESC LIMIT 5", $id),
            'online' => Db::all('SELECT ' . Users::CARD . " FROM users u JOIN friends f ON f.friend_id = u.id
                WHERE f.user_id = :me AND $visible ORDER BY u.last_seen_at DESC LIMIT 4", $id),
            'newPeople' => Db::all('SELECT ' . Users::CARD . " FROM users u WHERE u.id <> :me AND $visible ORDER BY u.id DESC LIMIT 4", $id),
        ]);
    }

    public static function about(): void
    {
        View::show('about', 'About');
    }

    public static function browse(): void
    {
        $query = Request::text('q', 50);
        $onlineOnly = Request::raw('online') === '1';
        $page = Request::page();
        $like = '%' . addcslashes($query, '%_\\') . '%';
        $people = Db::all(
            'SELECT ' . Users::CARD . ', u.headline, u.location FROM users u
             WHERE ' . Users::VISIBLE . " AND (u.username LIKE :like ESCAPE '\\' OR u.display_name LIKE :like ESCAPE '\\')
               AND u.last_seen_at > :since
             ORDER BY u.last_seen_at DESC, u.id DESC LIMIT 25 OFFSET :offset",
            [':me' => Auth::id(), ':like' => $like, ':since' => $onlineOnly ? time() - 300 : -1, ':offset' => ($page - 1) * 24]
        );
        View::show('browse', 'Browse', [
            'people' => array_slice($people, 0, 24), 'more' => count($people) > 24,
            'page' => $page, 'query' => $query, 'onlineOnly' => $onlineOnly,
        ]);
    }
}
