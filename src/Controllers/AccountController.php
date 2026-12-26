<?php
declare(strict_types=1);

namespace Pingr\Controllers;

use Pingr\{Audit, Auth, Crypto, Db, HttpError, RateLimit, Request, Settings, Users, View};

final class AccountController
{
    // --- Signing up -----------------------------------------------------------------------------

    public static function signupForm(string $error = ''): void
    {
        if (Auth::user() !== null) {
            View::redirect('/');
            return;
        }
        View::show('signup', 'Sign Up', [
            'error' => $error,
            'mode' => Settings::get('registration'),
            'username' => Request::raw('username'),
            'invite' => Request::raw('invite'),
        ]);
    }

    public static function signup(): void
    {
        $network = RateLimit::network(Request::ip());
        RateLimit::hit('signup-try', $network, 30, 3600);
        $mode = Settings::get('registration');
        try {
            if ($mode === 'closed' || Auth::user() !== null) {
                throw new HttpError(403, 'Sign up is closed right now.');
            }
            if (Request::raw('website') !== '') { // a field people cannot see, but simple bots fill in
                throw new HttpError(403, 'Sign up is closed right now.');
            }
            $password = Request::raw('password');
            if ($password !== Request::raw('password2')) {
                throw new HttpError(422, 'The two passwords are not the same.');
            }
            $inviteCode = strtolower(Request::text('invite', 100));
            $useInvite = static function (?int $newId) use ($mode, $inviteCode): void {
                $invite = Db::row('SELECT * FROM invites WHERE code = ? AND expires_at > ?', [$inviteCode, time()]);
                if ($invite === null && $mode !== 'open') {
                    throw new HttpError(422, 'You need a working invite code to join. Ask a friend who is already here.');
                }
                if ($invite !== null && $newId !== null) {
                    Db::exec('DELETE FROM invites WHERE id = ?', [$invite['id']]);
                    Users::befriend($newId, $invite['created_by']); // everybody starts with one friend
                }
            };
            $useInvite(null); // check first, so strangers without an invite cannot test which usernames exist
            [$id, $code] = Users::create(Request::text('username', 50), $password, false, $useInvite);
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::signupForm($e->getMessage());
            return;
        }
        RateLimit::hit('signup-done', $network, 10, 86400);
        Auth::completeLogin($id);
        View::show('recovery-code', 'Welcome!', ['code' => $code, 'heading' => 'Welcome to ' . Settings::get('site_name') . '!', 'forUser' => null]);
    }

    // --- Logging in -----------------------------------------------------------------------------

    public static function loginForm(string $error = '', string $notice = ''): void
    {
        if (Auth::user() !== null) {
            View::redirect('/');
            return;
        }
        View::show('login', 'Log In', ['error' => $error, 'notice' => $notice, 'username' => Request::raw('username'), 'next' => Request::next('/')]);
    }

    public static function login(): void
    {
        try {
            $done = Auth::attempt(Request::raw('username'), Request::raw('password'));
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::loginForm($e->getMessage());
            return;
        }
        $next = Request::next('/');
        View::redirect($done ? $next : '/login/code?next=' . rawurlencode($next));
    }

    public static function codeForm(string $error = ''): void
    {
        if (!Auth::isPending()) {
            View::redirect('/login');
            return;
        }
        View::show('login-code', 'Enter Your Code', ['error' => $error, 'next' => Request::next('/')]);
    }

    public static function code(): void
    {
        try {
            Auth::attemptCode(Request::raw('code'));
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::codeForm($e->getMessage());
            return;
        }
        View::redirect(Request::next('/'));
    }

    public static function logout(): void
    {
        Auth::logout();
        View::redirect('/');
    }

    // --- Lost password or lost phone ------------------------------------------------------------

    public static function recoverForm(string $error = ''): void
    {
        View::show('recover', 'Get Back In', ['error' => $error, 'username' => Request::raw('username')]);
    }

    /** The recovery code sets a new password and turns off 2FA, then is replaced by a new code. */
    public static function recover(): void
    {
        try {
            RateLimit::hit('recover', RateLimit::network(Request::ip()), 10, 3600);
            $username = Request::raw('username');
            $password = Request::raw('password');
            Auth::checkNewPassword($password, $username);
            if ($password !== Request::raw('password2')) {
                throw new HttpError(422, 'The two passwords are not the same.');
            }
            $newCode = Crypto::recoveryCode();
            $id = Db::value(
                'UPDATE users SET password_hash = ?, recovery_hash = ?, totp_secret = NULL
                 WHERE username = ? AND recovery_hash = ? AND banned_at IS NULL RETURNING id',
                [Auth::hashPassword($password), Crypto::recoveryHash($newCode), $username, Crypto::recoveryHash(Request::raw('code'))]
            );
            if ($id === null) {
                Audit::log('recover.failed', Db::value('SELECT id FROM users WHERE username = ?', [$username]));
                throw new HttpError(422, 'That username and recovery code do not match.');
            }
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::recoverForm($e->getMessage());
            return;
        }
        Auth::endAllSessions($id);
        Audit::log('recover.ok', $id);
        Auth::completeLogin($id);
        View::show('recovery-code', 'Welcome back!', ['code' => $newCode, 'heading' => 'Welcome back! Your new password is set.', 'forUser' => null]);
    }

    // --- "Please confirm it is you" -------------------------------------------------------------

    public static function confirmForm(string $error = ''): void
    {
        View::show('confirm', 'Confirm Your Password', ['error' => $error, 'next' => Request::next('/settings/security')]);
    }

    public static function confirm(): void
    {
        try {
            Auth::grantSudo(Request::raw('password'));
        } catch (HttpError $e) {
            http_response_code($e->status);
            self::confirmForm($e->getMessage());
            return;
        }
        View::redirect(Request::next('/settings/security'));
    }
}
