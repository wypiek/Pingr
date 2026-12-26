<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Audit, Auth, Db, HttpError, Request, Settings, Users, View};

final class AdminController
{
    public static function index(): void
    {
        View::show('admin', 'Control Panel', [
            'counts' => [
                'members' => (int) Db::value('SELECT COUNT(*) FROM users'),
                'online now' => (int) Db::value('SELECT COUNT(*) FROM users WHERE last_seen_at > ?', [time() - 300]),
                'joined this week' => (int) Db::value('SELECT COUNT(*) FROM users WHERE created_at > ?', [time() - 7 * 86400]),
                'blog entries' => (int) Db::value('SELECT COUNT(*) FROM posts'),
                'photos' => (int) Db::value('SELECT COUNT(*) FROM photos'),
                'failed logins today' => (int) Db::value("SELECT COUNT(*) FROM audit_log WHERE event = 'login.failed' AND created_at > ?", [time() - 86400]),
            ],
            'reports' => Db::all('SELECT r.*, t.username AS target, b.username AS reporter FROM reports r
                LEFT JOIN users t ON t.id = r.target_user_id LEFT JOIN users b ON b.id = r.reporter_id
                WHERE r.resolved_at IS NULL ORDER BY r.id LIMIT 50'),
        ]);
    }

    public static function saveSettings(): void
    {
        $timezone = Request::raw('timezone');
        if (!in_array($timezone, timezone_identifiers_list(), true)) {
            throw new HttpError(422, 'That is not a time zone we know.');
        }
        $values = [
            'site_name' => Request::required('site_name', 40, 'The site name'),
            'registration' => Request::choice('registration', ['invite', 'open', 'closed'], 'closed'),
            'member_invites' => Request::raw('member_invites') === '1' ? '1' : '0',
            'news' => Request::text('news', 2000, true),
            'timezone' => $timezone,
        ];
        foreach ($values as $name => $value) {
            Settings::set($name, $value);
        }
        Audit::log('admin.settings', Auth::id(), 'registration: ' . $values['registration']);
        Auth::flash('Settings saved.');
        View::redirect('/admin');
    }

    public static function resolveReport(int $id): void
    {
        Db::exec('UPDATE reports SET resolved_at = ? WHERE id = ?', [time(), $id]);
        Audit::log('admin.report_closed', Auth::id(), "report $id");
        View::redirect('/admin');
    }

    public static function users(): void
    {
        $query = Request::text('q', 50);
        $page = Request::page();
        $users = Db::all(
            "SELECT *, id AS uid FROM users WHERE username LIKE :like ESCAPE '\\' OR display_name LIKE :like ESCAPE '\\' ORDER BY id DESC LIMIT 51 OFFSET :offset",
            [':like' => '%' . addcslashes($query, '%_\\') . '%', ':offset' => ($page - 1) * 50]
        );
        View::show('admin-users', 'Members', ['users' => array_slice($users, 0, 50), 'query' => $query, 'page' => $page, 'more' => count($users) > 50]);
    }

    /** Admins can only be changed from the server's command line, so one stolen admin login cannot lock out the rest. */
    private static function member(int $id): array
    {
        $user = Users::byId($id);
        if ($user['is_admin']) {
            throw new HttpError(403, 'Admins can only be managed from the command line on the server.');
        }
        return $user;
    }

    public static function ban(int $id): void
    {
        $user = self::member($id);
        Db::exec('UPDATE users SET banned_at = ? WHERE id = ?', [time(), $id]);
        Auth::endAllSessions($id);
        Audit::log('admin.ban', Auth::id(), '@' . $user['username']);
        Auth::flash('@' . $user['username'] . ' is suspended, and everything they posted is hidden.');
        View::redirect('/admin/users');
    }

    public static function unban(int $id): void
    {
        $user = self::member($id);
        Db::exec('UPDATE users SET banned_at = NULL WHERE id = ?', [$id]);
        Audit::log('admin.unban', Auth::id(), '@' . $user['username']);
        Auth::flash('@' . $user['username'] . ' is back.');
        View::redirect('/admin/users');
    }

    public static function issueRecoveryCode(int $id): void
    {
        $user = self::member($id);
        $code = Users::newRecoveryCode($id);
        Audit::log('admin.recovery_code', Auth::id(), '@' . $user['username']);
        Audit::log('recovery_code.replaced', $id, 'by an admin');
        View::show('recovery-code', 'Recovery Code', ['code' => $code, 'heading' => 'Recovery code for @' . $user['username'], 'forUser' => $user]);
    }

    public static function deleteUser(int $id): void
    {
        $user = self::member($id);
        if (strcasecmp(Request::raw('confirm'), $user['username']) !== 0) {
            throw new HttpError(422, 'Type the username to confirm. Deleting an account cannot be undone.');
        }
        Users::delete($id);
        Audit::log('admin.delete_user', Auth::id(), '@' . $user['username']);
        Auth::flash('@' . $user['username'] . ' and everything they posted has been deleted.');
        View::redirect('/admin/users');
    }

    public static function log(): void
    {
        $page = Request::page();
        $rows = Db::all('SELECT a.*, u.username FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 101 OFFSET ?', [($page - 1) * 100]);
        View::show('admin-log', 'Security Log', ['rows' => array_slice($rows, 0, 100), 'page' => $page, 'more' => count($rows) > 100]);
    }
}
