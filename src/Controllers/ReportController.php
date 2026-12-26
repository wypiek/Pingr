<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Auth, Db, HttpError, RateLimit, Request, Text, Users, View};

final class ReportController
{
    /**
     * Returns [who is reported, a copy of what they wrote]. People can only report what they can see.
     * The copy is what lets an admin judge a private message, which admins cannot otherwise open.
     */
    private static function target(string $kind, int $id): array
    {
        $visible = static function (array $user): int {
            if (!Users::canViewCard(Auth::user(), $user)) {
                throw HttpError::notFound();
            }
            return $user['id'];
        };
        switch ($kind) {
            case 'user':
                $user = Users::byId($id);
                // The rest of a friends-only profile must not show up in the preview of what is being reported.
                return [$visible($user), $user['headline'] . (Users::canView(Auth::user(), $user) ? "\n" . $user['about'] : '')];
            case 'post':
                [$post, $author] = BlogController::find($id);
                return [$author['id'], $post['title'] . "\n" . $post['body']];
            case 'bulletin':
                [$bulletin, $author] = BulletinController::find($id);
                return [$author['id'], $bulletin['subject'] . "\n" . $bulletin['body']];
            case 'photo':
                [$photo, $owner] = PhotoController::find($id);
                return [$owner['id'], $photo['caption']];
            case 'message':
                $message = Db::row('SELECT * FROM messages WHERE id = ? AND recipient_id = ? AND recipient_deleted = 0', [$id, Auth::id()]) ?? throw HttpError::notFound();
                return [$message['sender_id'], $message['subject'] . "\n" . $message['body']];
            case 'comment':
                $comment = Db::row('SELECT * FROM profile_comments WHERE id = ?', [$id]) ?? throw HttpError::notFound();
                Users::requireView(Users::byId($comment['profile_id']));
                return [$visible(Users::byId($comment['author_id'])), $comment['body']];
            case 'postcomment':
                $comment = Db::row('SELECT * FROM post_comments WHERE id = ?', [$id]) ?? throw HttpError::notFound();
                BlogController::find($comment['post_id']);
                return [$visible(Users::byId($comment['author_id'])), $comment['body']];
        }
        throw HttpError::notFound();
    }

    public static function form(string $kind, int $id): void
    {
        [$userId, $copy] = self::target($kind, $id);
        View::show('report', 'Report', ['kind' => $kind, 'id' => $id, 'user' => Users::byId($userId), 'excerpt' => Text::excerpt($copy, 300)]);
    }

    public static function send(string $kind, int $id): void
    {
        [$userId, $copy] = self::target($kind, $id);
        $reason = Request::required('body', 1000, 'The reason', true);
        RateLimit::hit('report', (string) Auth::id(), 20, 86400);
        Db::exec('INSERT INTO reports (reporter_id, target_user_id, kind, target_id, excerpt, reason, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [Auth::id(), $userId, $kind, $id, mb_substr($copy, 0, 3000), $reason, time()]);
        Auth::flash('Thanks. Your report has been sent to the people who run this site.');
        View::redirect('/');
    }
}
