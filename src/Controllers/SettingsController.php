<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Audit, Auth, Crypto, Db, HttpError, Request, Settings, Theme, Totp, Users, View};

final class SettingsController
{
    /** field => [label, maximum length, large box?] */
    public const PROFILE_FIELDS = [
        'display_name' => ['Display name', 40, false],
        'headline' => ['Headline', 100, false],
        'mood' => ['Mood', 40, false],
        'location' => ['Location', 60, false],
        'about' => ['About me', 4000, true],
        'meet' => ["Who I'd like to meet", 2000, true],
        'likes_general' => ['General interests', 1000, true],
        'likes_music' => ['Music', 1000, true],
        'likes_movies' => ['Movies', 1000, true],
        'likes_books' => ['Books', 1000, true],
        'likes_heroes' => ['Heroes', 1000, true],
    ];
    public const RELATIONSHIPS = ['', 'Single', 'In a Relationship', 'Engaged', 'Married', 'Divorced', "It's Complicated"];
    public const HERE_FOR = ['', 'Friends', 'Dating', 'Networking', 'Friends and Networking', 'Just Looking Around'];

    // --- Profile --------------------------------------------------------------------------------

    public static function profileForm(): void
    {
        View::show('settings-profile', 'Edit Profile', ['me' => Auth::me()]);
    }

    public static function saveProfile(): void
    {
        $values = [];
        foreach (self::PROFILE_FIELDS as $field => [$label, $max, $large]) {
            $values[$field] = $field === 'display_name' ? Request::required($field, $max, $label) : Request::text($field, $max, $large);
        }
        $values['relationship'] = Request::choice('relationship', self::RELATIONSHIPS, '');
        $values['here_for'] = Request::choice('here_for', self::HERE_FOR, '');
        // Column names come from the constants above, never from the form.
        $set = implode(', ', array_map(static fn (string $f): string => "$f = :$f", array_keys($values)));
        $params = [':id' => Auth::id()];
        foreach ($values as $field => $value) {
            $params[":$field"] = $value;
        }
        Db::exec("UPDATE users SET $set WHERE id = :id", $params);
        Auth::flash('Your profile has been updated!');
        View::redirect('/u/' . Auth::me()['username']);
    }

    // --- Theme ----------------------------------------------------------------------------------

    public static function themeForm(): void
    {
        View::show('settings-theme', 'Pimp My Profile', ['colours' => Theme::colours(Auth::me()), 'theme' => Auth::me()]);
    }

    public static function saveTheme(): void
    {
        $preset = Theme::PRESETS[Request::raw('preset')] ?? null;
        $colours = [];
        foreach (array_keys(Theme::PARTS) as $part) {
            $colours[$part] = $preset[$part] ?? Request::raw($part);
        }
        Db::exec('UPDATE users SET theme = ? WHERE id = ?', [Theme::encode($colours), Auth::id()]);
        Auth::flash('Your new colors are live. Looking good!');
        View::redirect('/settings/theme');
    }

    // --- Privacy --------------------------------------------------------------------------------

    public static function privacyForm(): void
    {
        View::show('settings-privacy', 'Privacy', [
            'me' => Auth::me(),
            'blocked' => Db::all('SELECT ' . Users::CARD . ' FROM blocks b JOIN users u ON u.id = b.blocked_id WHERE b.user_id = ? ORDER BY u.username', [Auth::id()]),
        ]);
    }

    public static function savePrivacy(): void
    {
        Db::exec('UPDATE users SET visibility = ?, pm_friends_only = ? WHERE id = ?', [
            Request::choice('visibility', ['public', 'members', 'friends'], 'friends'),
            Request::raw('pm_friends_only') === '1',
            Auth::id(),
        ]);
        Auth::flash('Your privacy settings have been saved.');
        View::redirect('/settings/privacy');
    }

    // --- Security -------------------------------------------------------------------------------

    public static function security(): void
    {
        View::show('settings-security', 'Security', [
            'me' => Auth::me(),
            'current' => Auth::sessionId(),
            'sessions' => Db::all('SELECT * FROM sessions WHERE user_id = ? AND pending_2fa = 0 ORDER BY last_seen_at DESC', [Auth::id()]),
            'events' => Db::all('SELECT * FROM audit_log WHERE user_id = ? ORDER BY id DESC LIMIT 15', [Auth::id()]),
        ]);
    }

    public static function changePassword(): void
    {
        $password = Request::raw('password');
        Auth::checkNewPassword($password, Auth::me()['username']);
        if ($password !== Request::raw('password2')) {
            throw new HttpError(422, 'The two passwords are not the same.');
        }
        Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [Auth::hashPassword($password), Auth::id()]);
        Auth::endAllSessions(Auth::id(), Auth::sessionId());
        Audit::log('password.changed', Auth::id());
        Auth::flash('Your password has been changed, and every other device has been logged out.');
        View::redirect('/settings/security');
    }

    public static function newRecoveryCode(): void
    {
        $code = Users::newRecoveryCode(Auth::id());
        Audit::log('recovery_code.replaced', Auth::id());
        View::show('recovery-code', 'New Recovery Code', ['code' => $code, 'heading' => 'Your new recovery code', 'forUser' => null]);
    }

    public static function twoFactorForm(string $error = ''): void
    {
        if (Auth::me()['totp_secret'] !== null) {
            View::redirect('/settings/security');
            return;
        }
        // The secret travels in the form, sealed and tied to this account, until a code proves it works.
        $secret = Totp::newSecret();
        if ($error !== '') {
            $secret = self::unsealSecret() ?? $secret;
        }
        View::show('settings-2fa', 'Two-Step Login', [
            'error' => $error,
            'secret' => $secret,
            'sealed' => Crypto::encrypt(Auth::id() . ':' . time() . ':' . $secret),
            'uri' => Totp::uri($secret, Auth::me()['username']),
        ]);
    }

    private static function unsealSecret(): ?string
    {
        try {
            [$id, $time, $secret] = explode(':', Crypto::decrypt(Request::raw('sealed')));
        } catch (\Throwable) {
            return null;
        }
        return (int) $id === Auth::id() && (int) $time > time() - 3600 ? $secret : null;
    }

    public static function enableTwoFactor(): void
    {
        $secret = self::unsealSecret();
        $step = $secret === null ? null : Totp::match($secret, Request::raw('code'));
        if ($step === null) {
            http_response_code(422);
            self::twoFactorForm('That code is not right. Check that your phone has the correct time, then try the next code.');
            return;
        }
        Db::exec(
            'UPDATE users SET totp_secret = ?, totp_last_step = ? WHERE id = ? AND totp_secret IS NULL',
            [Crypto::encrypt($secret), $step, Auth::id()]
        );
        Auth::endAllSessions(Auth::id(), Auth::sessionId());
        Audit::log('2fa.on', Auth::id());
        Auth::flash('Two-step login is on. Keep your recovery code somewhere safe: it is the way back in if you lose your phone.');
        View::redirect('/settings/security');
    }

    public static function disableTwoFactor(): void
    {
        Db::exec('UPDATE users SET totp_secret = NULL WHERE id = ?', [Auth::id()]);
        Audit::log('2fa.off', Auth::id());
        Auth::flash('Two-step login is off.');
        View::redirect('/settings/security');
    }

    public static function endSession(int $id): void
    {
        Db::exec('DELETE FROM sessions WHERE id = ? AND user_id = ?', [$id, Auth::id()]);
        View::redirect('/settings/security');
    }

    public static function endOtherSessions(): void
    {
        Auth::endAllSessions(Auth::id(), Auth::sessionId());
        Auth::flash('Every other device has been logged out.');
        View::redirect('/settings/security');
    }

    // --- Your data ------------------------------------------------------------------------------

    public static function export(): void
    {
        $me = Auth::me();
        $id = [':me' => $me['id']];
        unset($me['password_hash'], $me['recovery_hash'], $me['totp_secret'], $me['totp_last_step']);
        $data = [
            'exported_at' => date('c'),
            'profile' => $me,
            'friends' => array_column(Db::all('SELECT u.username FROM friends f JOIN users u ON u.id = f.friend_id WHERE f.user_id = :me', $id), 'username'),
            'blog_posts' => Db::all('SELECT id, title, body, mood, listening, created_at, updated_at FROM posts WHERE user_id = :me', $id),
            'blog_comments' => Db::all('SELECT post_id, body, created_at FROM post_comments WHERE author_id = :me', $id),
            'profile_comments' => Db::all('SELECT u.username AS profile, c.body, c.created_at FROM profile_comments c JOIN users u ON u.id = c.profile_id WHERE c.author_id = :me', $id),
            'bulletins' => Db::all('SELECT subject, body, created_at FROM bulletins WHERE user_id = :me', $id),
            'photos' => Db::all("SELECT '/photo/' || id || '/full' AS link, caption, created_at FROM photos WHERE user_id = :me", $id),
            'messages' => Db::all(
                'SELECT s.username AS sender, r.username AS recipient, m.subject, m.body, m.created_at
                 FROM messages m JOIN users s ON s.id = m.sender_id JOIN users r ON r.id = m.recipient_id
                 WHERE (m.sender_id = :me AND m.sender_deleted = 0) OR (m.recipient_id = :me AND m.recipient_deleted = 0)', $id),
            'security_log' => Db::all('SELECT event, ip, created_at FROM audit_log WHERE user_id = :me', $id),
        ];
        Audit::log('data.exported', Auth::id());
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $me['username'] . '.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public static function deleteAccount(): void
    {
        $me = Auth::me();
        if (strcasecmp(Request::raw('username'), $me['username']) !== 0) {
            throw new HttpError(422, 'Type your username in the box to show that you really mean it.');
        }
        if ($me['is_admin'] && Db::value('SELECT COUNT(*) FROM users WHERE is_admin = 1') === 1) {
            throw new HttpError(422, 'You are the only admin. Make somebody else an admin first.');
        }
        Users::delete($me['id']);
        Auth::logout();
        View::show('goodbye', 'Goodbye');
    }

    // --- Invites --------------------------------------------------------------------------------

    private static function requireInvites(): void
    {
        if (Settings::get('registration') === 'closed' || (Settings::get('member_invites') !== '1' && !Auth::me()['is_admin'])) {
            throw new HttpError(403, 'Invites are turned off right now.');
        }
    }

    public static function invites(): void
    {
        self::requireInvites();
        View::show('invites', 'Invite Friends', [
            'invites' => Db::all('SELECT * FROM invites WHERE created_by = ? AND expires_at > ? ORDER BY id DESC', [Auth::id(), time()]),
        ]);
    }

    public static function createInvite(): void
    {
        self::requireInvites();
        Db::tx(static function (): void {
            $open = Db::value('SELECT COUNT(*) FROM invites WHERE created_by = ? AND expires_at > ?', [Auth::id(), time()]);
            if ($open >= (Auth::me()['is_admin'] ? 100 : 5)) {
                throw new HttpError(422, 'You have enough unused invites already. Delete one first.');
            }
            Db::exec('INSERT INTO invites (code, created_by, created_at, expires_at) VALUES (?, ?, ?, ?)', [
                strtolower(Crypto::base32(random_bytes(15))), Auth::id(), time(), time() + 14 * 86400,
            ]);
        });
        View::redirect('/invites');
    }

    public static function deleteInvite(int $id): void
    {
        Db::exec('DELETE FROM invites WHERE id = ? AND created_by = ?', [$id, Auth::id()]);
        View::redirect('/invites');
    }
}
