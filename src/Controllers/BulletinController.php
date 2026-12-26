<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Audit, Auth, Db, HttpError, RateLimit, Request, Users, View};

/** Short notices that go out to all of your friends. */
final class BulletinController
{
    public static function index(): void
    {
        $page = Request::page();
        $bulletins = Db::all(
            'SELECT ' . Users::CARD . ', b.id, b.subject, b.created_at FROM bulletins b JOIN users u ON u.id = b.user_id
             WHERE (b.user_id = :me OR b.user_id IN (SELECT friend_id FROM friends WHERE user_id = :me)) AND ' . Users::VISIBLE . '
             ORDER BY b.id DESC LIMIT 26 OFFSET :offset',
            [':me' => Auth::id(), ':offset' => ($page - 1) * 25]
        );
        View::show('bulletins', 'Bulletin Board', ['bulletins' => array_slice($bulletins, 0, 25), 'page' => $page, 'more' => count($bulletins) > 25]);
    }

    /** Only the writer, their friends and admins can open a bulletin, whatever the profile's visibility. */
    public static function find(int $id): array
    {
        $bulletin = Db::row('SELECT * FROM bulletins WHERE id = ?', [$id]) ?? throw HttpError::notFound();
        $author = Users::byId($bulletin['user_id']);
        $allowed = Auth::me()['is_admin'] || $author['id'] === Auth::id()
            || ($author['banned_at'] === null && Users::areFriends(Auth::id(), $author['id']));
        return $allowed ? [$bulletin, $author] : throw HttpError::notFound();
    }

    public static function show(int $id): void
    {
        [$bulletin, $author] = self::find($id);
        View::show('bulletin', $bulletin['subject'], ['bulletin' => $bulletin, 'author' => $author, 'me' => Auth::me()]);
    }

    public static function form(string $error = ''): void
    {
        View::show('bulletin-new', 'Post Bulletin', ['error' => $error, 'subject' => Request::raw('subject'), 'body' => Request::raw('body')]);
    }

    public static function create(): void
    {
        try {
            $subject = Request::required('subject', 100, 'The subject');
            $body = Request::required('body', 5000, 'Your bulletin', true);
            RateLimit::hit('bulletin', (string) Auth::id(), 20, 86400);
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::form($e->getMessage());
            return;
        }
        Db::exec('INSERT INTO bulletins (user_id, subject, body, created_at) VALUES (?, ?, ?, ?)', [Auth::id(), $subject, $body, time()]);
        Auth::flash('Your bulletin is up! All your friends can see it.');
        View::redirect('/bulletins');
    }

    public static function delete(int $id): void
    {
        [$bulletin, $author] = self::find($id);
        if ($bulletin['user_id'] !== Auth::id() && !Auth::me()['is_admin']) {
            throw HttpError::notFound();
        }
        Db::exec('DELETE FROM bulletins WHERE id = ?', [$id]);
        if ($bulletin['user_id'] !== Auth::id()) {
            Audit::log('admin.bulletin_deleted', Auth::id(), 'by @' . $author['username']);
        }
        View::redirect('/bulletins');
    }
}
