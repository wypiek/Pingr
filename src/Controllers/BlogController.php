<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Audit, Auth, Db, HttpError, Request, Users, View};

final class BlogController
{
    public static function index(string $name): void
    {
        $user = Users::byName($name);
        Users::requireView($user);
        $page = Request::page();
        $posts = Db::all(
            'SELECT p.*, (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id) AS comments,
                    (SELECT COUNT(*) FROM kudos k WHERE k.post_id = p.id) AS kudos
             FROM posts p WHERE p.user_id = ? ORDER BY p.id DESC LIMIT 11 OFFSET ?',
            [$user['id'], ($page - 1) * 10]
        );
        View::show('blog', $user['display_name'] . "'s Blog", [
            'user' => $user, 'theme' => $user, 'me' => Auth::user(), 'posts' => array_slice($posts, 0, 10), 'page' => $page, 'more' => count($posts) > 10,
        ]);
    }

    /** Loads a post and its author, but only if the visitor may see them. */
    public static function find(int $id): array
    {
        $post = Db::row('SELECT * FROM posts WHERE id = ?', [$id]) ?? throw HttpError::notFound();
        $author = Users::byId($post['user_id']);
        Users::requireView($author);
        return [$post, $author];
    }

    private static function findMine(int $id): array
    {
        return Db::row('SELECT * FROM posts WHERE id = ? AND user_id = ?', [$id, Auth::id()]) ?? throw HttpError::notFound();
    }

    public static function show(int $id): void
    {
        [$post, $author] = self::find($id);
        $me = Auth::user();
        View::show('post', $post['title'], [
            'post' => $post, 'author' => $author, 'theme' => $author, 'me' => $me,
            'kudos' => (int) Db::value('SELECT COUNT(*) FROM kudos WHERE post_id = ?', [$id]),
            'gaveKudos' => $me !== null && Db::value('SELECT 1 FROM kudos WHERE post_id = ? AND user_id = ?', [$id, $me['id']]) !== null,
            // As on profiles, visitors who are not logged in do not get to see other members' names.
            'comments' => $me === null ? [] : Db::all(
                'SELECT ' . Users::CARD . ', c.id, c.author_id, c.body, c.created_at FROM post_comments c JOIN users u ON u.id = c.author_id
                 WHERE c.post_id = :id AND ' . Users::VISIBLE . ' ORDER BY c.id LIMIT 500', [':id' => $id, ':me' => $me['id']]),
        ]);
    }

    public static function form(string $error = '', ?array $post = null): void
    {
        $typed = Request::method() === 'POST';
        $old = [];
        foreach (['title', 'body', 'mood', 'listening'] as $field) {
            $old[$field] = $typed ? Request::raw($field) : ($post[$field] ?? '');
        }
        View::show('blog-edit', $post === null ? 'New Blog Entry' : 'Edit Blog Entry', [
            'error' => $error, 'old' => $old, 'action' => $post === null ? '/blog/new' : '/blog/' . $post['id'] . '/edit',
        ]);
    }

    private static function input(): array
    {
        return [
            Request::required('title', 120, 'The title'),
            Request::required('body', 20000, 'Your entry', true),
            Request::text('mood', 40),
            Request::text('listening', 100),
        ];
    }

    public static function create(): void
    {
        try {
            $input = self::input();
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::form($e->getMessage());
            return;
        }
        $id = Db::insert('INSERT INTO posts (title, body, mood, listening, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?)', [...$input, Auth::id(), time()]);
        View::redirect('/blog/' . $id);
    }

    public static function editForm(int $id): void
    {
        self::form('', self::findMine($id));
    }

    public static function edit(int $id): void
    {
        $post = self::findMine($id);
        try {
            $input = self::input();
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::form($e->getMessage(), $post);
            return;
        }
        Db::exec('UPDATE posts SET title = ?, body = ?, mood = ?, listening = ?, updated_at = ? WHERE id = ?', [...$input, time(), $id]);
        View::redirect('/blog/' . $id);
    }

    public static function delete(int $id): void
    {
        [$post, $author] = self::find($id);
        if ($post['user_id'] !== Auth::id() && !Auth::me()['is_admin']) {
            throw HttpError::notFound();
        }
        Db::exec('DELETE FROM posts WHERE id = ?', [$id]);
        if ($post['user_id'] !== Auth::id()) {
            Audit::log('admin.post_deleted', Auth::id(), 'by @' . $author['username']);
        }
        View::redirect('/u/' . $author['username'] . '/blog');
    }

    public static function kudos(int $id): void
    {
        self::find($id);
        if (Db::exec('DELETE FROM kudos WHERE post_id = ? AND user_id = ?', [$id, Auth::id()]) === 0) {
            Db::exec('INSERT OR IGNORE INTO kudos (post_id, user_id) VALUES (?, ?)', [$id, Auth::id()]);
        }
        View::redirect('/blog/' . $id);
    }

    public static function addComment(int $id): void
    {
        self::find($id);
        $body = Request::required('body', 2000, 'Your comment', true);
        Db::exec('INSERT INTO post_comments (post_id, author_id, body, created_at) VALUES (?, ?, ?, ?)', [$id, Auth::id(), $body, time()]);
        View::redirect('/blog/' . $id . '#comments');
    }

    /** The writer, the blog's owner and admins may delete a comment. */
    public static function deleteComment(int $id): void
    {
        $comment = Db::row('SELECT c.*, p.user_id AS owner_id FROM post_comments c JOIN posts p ON p.id = c.post_id WHERE c.id = ?', [$id]);
        $isMine = $comment !== null && in_array(Auth::id(), [$comment['author_id'], $comment['owner_id']], true);
        if ($comment === null || !($isMine || Auth::me()['is_admin'])) {
            throw HttpError::notFound();
        }
        Db::exec('DELETE FROM post_comments WHERE id = ?', [$id]);
        if (!$isMine) {
            Audit::log('admin.comment_deleted', Auth::id(), 'on blog entry ' . $comment['post_id']);
        }
        View::redirect('/blog/' . $comment['post_id'] . '#comments');
    }
}
