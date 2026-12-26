<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Audit, Auth, Db, HttpError, Images, RateLimit, Request, Users, View};

/** Photo files live outside the web root. The only way to one is through the privacy check in send(). */
final class PhotoController
{
    private const MAX_PHOTOS = 200;

    public static function index(string $name): void
    {
        $user = Users::byName($name);
        Users::requireView($user);
        View::show('photos', $user['display_name'] . "'s Photos", [
            'user' => $user, 'theme' => $user, 'isMe' => Auth::user() !== null && $user['id'] === Auth::id(),
            'photos' => Db::all('SELECT * FROM photos WHERE user_id = ? ORDER BY id DESC', [$user['id']]),
        ]);
    }

    public static function upload(): void
    {
        $caption = Request::text('caption', 200);
        if (Db::value('SELECT COUNT(*) FROM photos WHERE user_id = ?', [Auth::id()]) >= self::MAX_PHOTOS) {
            throw new HttpError(422, 'Your photo album is full (' . self::MAX_PHOTOS . ' pictures). Delete some first.');
        }
        RateLimit::hit('upload', (string) Auth::id(), 60, 86400);
        $file = Images::store('photo');
        $id = Db::insert('INSERT INTO photos (user_id, file, caption, created_at) VALUES (?, ?, ?, ?)', [Auth::id(), $file, $caption, time()]);
        Db::exec('UPDATE users SET avatar_photo_id = ? WHERE id = ? AND avatar_photo_id IS NULL', [$id, Auth::id()]);
        Auth::flash('Your photo has been uploaded!');
        View::redirect('/u/' . Auth::me()['username'] . '/photos');
    }

    public static function find(int $id): array
    {
        $photo = Db::row('SELECT * FROM photos WHERE id = ?', [$id]) ?? throw HttpError::notFound();
        $owner = Users::byId($photo['user_id']);
        Users::requireView($owner);
        return [$photo, $owner];
    }

    public static function show(int $id): void
    {
        [$photo, $owner] = self::find($id);
        View::show('photo', $photo['caption'] ?: 'Photo', [
            'photo' => $photo, 'owner' => $owner, 'theme' => $owner, 'me' => Auth::user(),
            'newer' => Db::value('SELECT MIN(id) FROM photos WHERE user_id = ? AND id > ?', [$owner['id'], $id]),
            'older' => Db::value('SELECT MAX(id) FROM photos WHERE user_id = ? AND id < ?', [$owner['id'], $id]),
        ]);
    }

    public static function full(int $id): void
    {
        self::send(self::find($id)[0], false);
    }

    /** A profile picture is visible to all members, even when the profile itself is friends-only. */
    public static function thumb(int $id): void
    {
        $photo = Db::row('SELECT * FROM photos WHERE id = ?', [$id]) ?? throw HttpError::notFound();
        $owner = Users::byId($photo['user_id']);
        $allowed = $owner['avatar_photo_id'] === $id ? Users::canViewCard(Auth::user(), $owner) : Users::canView(Auth::user(), $owner);
        if (!$allowed) {
            throw HttpError::notFound();
        }
        self::send($photo, true);
    }

    private static function send(array $photo, bool $thumb): void
    {
        $path = Images::path($photo['file'], $thumb);
        if (!is_file($path)) {
            throw HttpError::notFound();
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=3600');
        ob_end_clean();
        readfile($path);
        ob_start();
    }

    private static function findMine(int $id): array
    {
        return Db::row('SELECT * FROM photos WHERE id = ? AND user_id = ?', [$id, Auth::id()]) ?? throw HttpError::notFound();
    }

    public static function makeAvatar(int $id): void
    {
        self::findMine($id);
        Db::exec('UPDATE users SET avatar_photo_id = ? WHERE id = ?', [$id, Auth::id()]);
        Auth::flash('That is your new profile picture!');
        View::redirect('/u/' . Auth::me()['username']);
    }

    public static function delete(int $id): void
    {
        [$photo, $owner] = self::find($id);
        if ($owner['id'] !== Auth::id() && !Auth::me()['is_admin']) {
            throw HttpError::notFound();
        }
        Db::exec('DELETE FROM photos WHERE id = ?', [$id]);
        Images::delete($photo['file']);
        if ($owner['id'] !== Auth::id()) {
            Audit::log('admin.photo_deleted', Auth::id(), 'by @' . $owner['username']);
        }
        View::redirect('/u/' . $owner['username'] . '/photos');
    }
}
