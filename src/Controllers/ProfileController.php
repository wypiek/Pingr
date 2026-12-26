<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Audit, Auth, Db, HttpError, Request, Theme, Users, View};

final class ProfileController
{
    public static function show(string $name): void
    {
        $user = Users::byName($name);
        $me = Auth::user();
        if (!Users::canViewCard($me, $user)) {
            throw HttpError::notFound();
        }
        if (strcmp($name, $user['username']) !== 0) {
            View::redirect('/u/' . $user['username']);
            return;
        }
        $full = Users::canView($me, $user);
        $isMe = $me !== null && $me['id'] === $user['id'];
        $relation = ['friends' => false, 'sent' => false, 'received' => false, 'extended' => false, 'mutual' => []];
        if ($me !== null && !$isMe) {
            $pair = [':me' => $me['id'], ':them' => $user['id']];
            $relation['friends'] = Users::areFriends($me['id'], $user['id']);
            $relation['sent'] = Db::value('SELECT 1 FROM friend_requests WHERE from_id = :me AND to_id = :them', $pair) !== null;
            $relation['received'] = Db::value('SELECT 1 FROM friend_requests WHERE from_id = :them AND to_id = :me', $pair) !== null;
            $relation['mutual'] = Db::all(
                'SELECT ' . Users::CARD . ' FROM friends a JOIN friends b ON b.user_id = a.friend_id AND b.friend_id = :them
                 JOIN users u ON u.id = a.friend_id WHERE a.user_id = :me AND ' . Users::VISIBLE . ' LIMIT 5', $pair);
            $relation['extended'] = $relation['friends'] || $relation['mutual'] !== [];
            Db::exec('UPDATE users SET profile_views = profile_views + 1 WHERE id = ?', [$user['id']]);
        }
        if ($isMe) {
            Db::exec('UPDATE users SET comments_seen_at = ? WHERE id = ?', [time(), $me['id']]);
        }

        $vars = ['user' => $user, 'me' => $me, 'isMe' => $isMe, 'full' => $full, 'relation' => $relation];
        if ($full) {
            $id = [$user['id']];
            $vars += [
                'theme' => $user,
                'posts' => Db::all('SELECT id, title, created_at FROM posts WHERE user_id = ? ORDER BY id DESC LIMIT 5', $id),
                'photoCount' => (int) Db::value('SELECT COUNT(*) FROM photos WHERE user_id = ?', $id),
                'friendCount' => 0, 'top' => [], 'comments' => [], 'commentCount' => 0,
            ];
            // Visitors who are not logged in never see other members' names on this page.
            if ($me !== null) {
                $both = [':id' => $user['id'], ':me' => $me['id']];
                $vars['friendCount'] = (int) Db::value('SELECT COUNT(*) FROM friends f JOIN users u ON u.id = f.friend_id WHERE f.user_id = :id AND ' . Users::VISIBLE, $both);
                $vars['top'] = Db::all('SELECT ' . Users::CARD . ' FROM friends f JOIN users u ON u.id = f.friend_id
                    WHERE f.user_id = :id AND ' . Users::VISIBLE . ' ORDER BY f.top_rank IS NULL, f.top_rank, f.created_at LIMIT 8', $both);
                $vars['comments'] = self::loadComments($user['id'], 10, 0);
                $vars['commentCount'] = (int) Db::value('SELECT COUNT(*) FROM profile_comments c JOIN users u ON u.id = c.author_id WHERE c.profile_id = :id AND ' . Users::VISIBLE, $both);
            }
        }
        View::show('profile', $user['display_name'], $vars);
    }

    private static function loadComments(int $profileId, int $limit, int $offset): array
    {
        return Db::all(
            'SELECT ' . Users::CARD . ', c.id, c.author_id, c.body, c.created_at FROM profile_comments c JOIN users u ON u.id = c.author_id
             WHERE c.profile_id = :id AND ' . Users::VISIBLE . ' ORDER BY c.id DESC LIMIT :limit OFFSET :offset',
            [':id' => $profileId, ':me' => Auth::id(), ':limit' => $limit, ':offset' => $offset]
        );
    }

    public static function theme(string $name): void
    {
        $user = Users::byName($name);
        Users::requireView($user);
        header('Content-Type: text/css; charset=utf-8');
        header('Cache-Control: private, max-age=86400'); // the link changes whenever the colours do
        echo Theme::css($user);
    }

    public static function friends(string $name): void
    {
        $user = Users::byName($name);
        Users::requireView($user);
        $page = Request::page();
        $friends = Db::all(
            'SELECT ' . Users::CARD . ' FROM friends f JOIN users u ON u.id = f.friend_id WHERE f.user_id = :id AND ' . Users::VISIBLE . '
             ORDER BY f.top_rank IS NULL, f.top_rank, u.display_name COLLATE NOCASE LIMIT 41 OFFSET :offset',
            [':id' => $user['id'], ':me' => Auth::id(), ':offset' => ($page - 1) * 40]
        );
        View::show('profile-friends', $user['display_name'] . "'s Friends", [
            'user' => $user, 'theme' => $user, 'friends' => array_slice($friends, 0, 40), 'page' => $page, 'more' => count($friends) > 40,
        ]);
    }

    public static function comments(string $name): void
    {
        $user = Users::byName($name);
        Users::requireView($user);
        $page = Request::page();
        $comments = self::loadComments($user['id'], 31, ($page - 1) * 30);
        View::show('profile-comments', $user['display_name'] . "'s Comments", [
            'user' => $user, 'theme' => $user, 'me' => Auth::me(), 'comments' => array_slice($comments, 0, 30),
            'canComment' => self::mayComment($user), 'page' => $page, 'more' => count($comments) > 30,
        ]);
    }

    private static function mayComment(array $user): bool
    {
        return $user['id'] === Auth::id() || (Users::canView(Auth::user(), $user) && Users::areFriends(Auth::id(), $user['id']));
    }

    public static function addComment(string $name): void
    {
        $user = Users::byName($name);
        Users::requireView($user);
        if (!self::mayComment($user)) {
            throw new HttpError(403, 'Only friends can leave comments here.');
        }
        $body = Request::required('body', 2000, 'Your comment', true);
        Db::exec('INSERT INTO profile_comments (profile_id, author_id, body, created_at) VALUES (?, ?, ?, ?)', [$user['id'], Auth::id(), $body, time()]);
        Auth::flash('Your comment has been posted!');
        View::redirect('/u/' . $user['username'] . '#comments');
    }

    /** The writer, the profile's owner and admins may delete a comment. */
    public static function deleteComment(int $id): void
    {
        $comment = Db::row('SELECT c.*, u.username FROM profile_comments c JOIN users u ON u.id = c.profile_id WHERE c.id = ?', [$id]);
        if ($comment === null || !(Auth::me()['is_admin'] || in_array(Auth::id(), [$comment['author_id'], $comment['profile_id']], true))) {
            throw HttpError::notFound();
        }
        Db::exec('DELETE FROM profile_comments WHERE id = ?', [$id]);
        if (!in_array(Auth::id(), [$comment['author_id'], $comment['profile_id']], true)) {
            Audit::log('admin.comment_deleted', Auth::id(), 'on @' . $comment['username']);
        }
        View::redirect('/u/' . $comment['username'] . '#comments');
    }
}
