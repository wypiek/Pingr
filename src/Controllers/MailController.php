<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Auth, Db, HttpError, RateLimit, Request, Users, View};

final class MailController
{
    public static function inbox(): void
    {
        self::folder('Inbox', 'm.recipient_id = :me AND m.recipient_deleted = 0', 'm.sender_id');
    }

    public static function sent(): void
    {
        self::folder('Sent Mail', 'm.sender_id = :me AND m.sender_deleted = 0', 'm.recipient_id');
    }

    /** $where and $other are fixed strings from the two methods above. */
    private static function folder(string $title, string $where, string $other): void
    {
        $page = Request::page();
        $messages = Db::all(
            'SELECT ' . Users::CARD . ", m.id, m.subject, m.created_at, m.read_at FROM messages m JOIN users u ON u.id = $other
             WHERE $where ORDER BY m.id DESC LIMIT 26 OFFSET :offset",
            [':me' => Auth::id(), ':offset' => ($page - 1) * 25]
        );
        View::show('mail', $title, ['folder' => $title, 'messages' => array_slice($messages, 0, 25), 'page' => $page, 'more' => count($messages) > 25]);
    }

    /** Loads a message only if it is in one of my folders. */
    private static function mine(int $id): array
    {
        return Db::row(
            'SELECT * FROM messages WHERE id = :id AND ((recipient_id = :me AND recipient_deleted = 0) OR (sender_id = :me AND sender_deleted = 0))',
            [':id' => $id, ':me' => Auth::id()]
        ) ?? throw HttpError::notFound();
    }

    public static function read(int $id): void
    {
        $message = self::mine($id);
        $incoming = $message['recipient_id'] === Auth::id();
        if ($incoming && $message['read_at'] === null) {
            Db::exec('UPDATE messages SET read_at = ? WHERE id = ?', [time(), $id]);
        }
        View::show('mail-read', $message['subject'], [
            'message' => $message, 'incoming' => $incoming,
            'other' => Users::byId($incoming ? $message['sender_id'] : $message['recipient_id']),
        ]);
    }

    public static function form(string $error = ''): void
    {
        $old = ['to' => Request::raw('to'), 'subject' => Request::raw('subject'), 'body' => Request::raw('body')];
        $replyTo = Request::int('reply');
        if ($replyTo > 0 && Request::method() === 'GET') {
            $message = self::mine($replyTo);
            $old['to'] = Users::byId($message['sender_id'])['username'];
            $old['subject'] = mb_substr(str_starts_with($message['subject'], 'Re: ') ? $message['subject'] : 'Re: ' . $message['subject'], 0, 100);
            $old['body'] = "\n\n[quote]" . mb_substr($message['body'], 0, 4000) . '[/quote]';
        }
        View::show('mail-new', 'New Message', ['error' => $error, 'old' => $old]);
    }

    public static function send(): void
    {
        try {
            $subject = Request::text('subject', 100) ?: '(no subject)';
            $body = Request::required('body', 10000, 'Your message', true);
            try {
                $to = Users::other(Request::required('to', 20, 'To'));
            } catch (HttpError $e) {
                throw $e->status === 404 ? new HttpError(422, 'There is nobody here by that username.') : $e;
            }
            if ($to['pm_friends_only'] && !Auth::me()['is_admin'] && !Users::areFriends(Auth::id(), $to['id'])) {
                throw new HttpError(403, $to['display_name'] . ' only takes messages from friends.');
            }
            RateLimit::hit('mail', (string) Auth::id(), 100, 86400);
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::form($e->getMessage());
            return;
        }
        Db::exec('INSERT INTO messages (sender_id, recipient_id, subject, body, created_at) VALUES (?, ?, ?, ?, ?)', [Auth::id(), $to['id'], $subject, $body, time()]);
        Auth::flash('Your message has been sent!');
        View::redirect('/mail');
    }

    /** Deleting hides my copy. Once both sides have deleted it, it is erased. */
    public static function delete(int $id): void
    {
        $message = self::mine($id);
        $side = $message['recipient_id'] === Auth::id() ? 'recipient_deleted' : 'sender_deleted';
        Db::tx(static function () use ($id, $side): void {
            Db::exec("UPDATE messages SET $side = 1 WHERE id = ?", [$id]);
            Db::exec('DELETE FROM messages WHERE id = ? AND sender_deleted = 1 AND recipient_deleted = 1', [$id]);
        });
        View::redirect($side === 'recipient_deleted' ? '/mail' : '/mail/sent');
    }
}
