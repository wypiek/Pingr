<?php
declare(strict_types=1);

namespace Pingr;

/** Passwords, login sessions, form tokens and the "confirm your password" step. */
final class Auth
{
    private const IDLE_SECONDS = 14 * 86400;
    private const MAX_SECONDS = 60 * 86400;
    private const PENDING_SECONDS = 600;
    private const SUDO_SECONDS = 1800;
    public const MIN_PASSWORD = 10;
    public const MAX_PASSWORD = 200;
    private const HASH_OPTIONS = ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1];

    private static bool $loaded = false;
    private static ?array $session = null;
    private static ?array $user = null;

    // --- Who is this? ---------------------------------------------------------------------------

    /** The logged-in user's full row, or null. */
    public static function user(): ?array
    {
        self::load();
        return self::$user;
    }

    /** Only call this on routes that need a login. */
    public static function me(): array
    {
        return self::user() ?? throw new HttpError(403, 'You must be logged in to do that!');
    }

    public static function id(): int
    {
        return self::me()['id'];
    }

    public static function sessionId(): int
    {
        self::load();
        return self::$session['id'] ?? 0;
    }

    private static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;
        $token = self::cookie('session');
        if ($token === '') {
            return;
        }
        $now = time();
        $session = Db::row(
            'SELECT * FROM sessions WHERE token_hash = ? AND last_seen_at > ? AND created_at > ?',
            [hash('sha256', $token), $now - self::IDLE_SECONDS, $now - self::MAX_SECONDS]
        );
        if ($session === null || ($session['pending_2fa'] && $session['created_at'] < $now - self::PENDING_SECONDS)) {
            return;
        }
        $user = Db::row('SELECT * FROM users WHERE id = ? AND banned_at IS NULL', [$session['user_id']]);
        if ($user === null) {
            return;
        }
        self::$session = $session;
        if ($session['pending_2fa']) {
            return; // the password was right, but there is no login until the code is too
        }
        self::$user = $user;
        if ($session['last_seen_at'] < $now - 60) {
            Db::exec('UPDATE sessions SET last_seen_at = ? WHERE id = ?', [$now, $session['id']]);
            Db::exec('UPDATE users SET last_seen_at = ? WHERE id = ?', [$now, $user['id']]);
        }
    }

    // --- Passwords ------------------------------------------------------------------------------

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, self::HASH_OPTIONS);
    }

    public static function checkNewPassword(string $password, string $username): void
    {
        $length = mb_strlen($password);
        if ($length < self::MIN_PASSWORD) {
            throw new HttpError(422, 'Your password needs at least ' . self::MIN_PASSWORD . ' characters. Try a few random words.');
        }
        if ($length > self::MAX_PASSWORD) {
            throw new HttpError(422, 'Your password can have at most ' . self::MAX_PASSWORD . ' characters.');
        }
        $lower = mb_strtolower($password);
        $core = (string) preg_replace('/[^a-z]/', '', $lower);
        $common = ['password', 'passwordpassword', 'qwertyuiop', 'qwerty', 'qwertyqwerty', 'iloveyou', 'letmein',
            'letmeinplease', 'welcome', 'admin', 'administrator', 'changeme', 'abc', 'abcdefghij', 'pingr', 'football',
            'baseball', 'princess', 'sunshine', 'superman', 'trustno', 'monkey', 'dragon', 'asdfghjkl', 'zxcvbnm', 'myspace'];
        if (count(array_unique(mb_str_split($lower))) < 5
            || in_array($core, $common, true)
            || preg_match('/^\d+$/', $password) === 1
            || str_contains($lower, strtolower($username))) {
            throw new HttpError(422, 'That password is too easy to guess. Try a few random words, and leave your username out of it.');
        }
    }

    /** Takes the same time whether or not the user exists. */
    public static function verifyPassword(?array $user, string $password): bool
    {
        static $dummy = null;
        if ($user === null) {
            $dummy ??= Db::value('SELECT value FROM settings WHERE name = ?', ['dummy_hash']);
            if ($dummy === null) {
                $dummy = self::hashPassword(Crypto::token());
                Db::exec('INSERT OR IGNORE INTO settings (name, value) VALUES (?, ?)', ['dummy_hash', $dummy]);
            }
        }
        if (mb_strlen($password) > self::MAX_PASSWORD) {
            return false;
        }
        $ok = password_verify($password, $user['password_hash'] ?? $dummy);
        if ($user === null || !$ok) {
            return false;
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID, self::HASH_OPTIONS)) {
            Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [self::hashPassword($password), $user['id']]);
        }
        return true;
    }

    // --- Logging in and out ---------------------------------------------------------------------

    /** Returns true if logged in, false if a 2FA code is still needed. Throws if the details are wrong. */
    public static function attempt(string $username, string $password): bool
    {
        $network = RateLimit::network(Request::ip());
        $name = strtolower(mb_substr($username, 0, 50));
        RateLimit::hit('login-network', $network, 40, 900);
        RateLimit::hit('login-pair', $network . '|' . $name, 10, 900);
        RateLimit::hit('login-account', $name, 100, 3600); // stops guessing spread over many addresses

        $user = Db::row('SELECT * FROM users WHERE username = ?', [$username]);
        if (!self::verifyPassword($user, $password)) {
            Audit::log('login.failed', $user['id'] ?? null, $user === null ? 'unknown username' : '');
            throw new HttpError(422, 'Wrong username or password.');
        }
        if ($user['banned_at'] !== null) {
            throw new HttpError(403, 'This account has been suspended. Contact the person who runs this site.');
        }
        if ($user['totp_secret'] !== null) {
            self::startSession($user['id'], true);
            return false;
        }
        self::completeLogin($user['id']);
        return true;
    }

    public static function isPending(): bool
    {
        self::load();
        return self::$session !== null && self::$session['pending_2fa'] === 1;
    }

    public static function attemptCode(string $code): void
    {
        if (!self::isPending()) {
            throw new HttpError(403, 'That took too long. Please log in again.');
        }
        $userId = self::$session['user_id'];
        RateLimit::hit('totp', (string) $userId, 8, 900);
        $user = Db::row('SELECT * FROM users WHERE id = ?', [$userId]);
        if (!self::useTotp($user, $code)) {
            Audit::log('login.bad_code', $userId);
            throw new HttpError(422, 'That code is not right. Codes change every 30 seconds, so try the next one.');
        }
        self::completeLogin($userId);
    }

    /** Checks a code and burns it, so the same code never works twice. */
    private static function useTotp(array $user, string $code): bool
    {
        if ($user['totp_secret'] === null) {
            return false;
        }
        $step = Totp::match(Crypto::decrypt($user['totp_secret']), $code);
        return $step !== null && Db::exec(
            'UPDATE users SET totp_last_step = :step WHERE id = :id AND totp_last_step < :step',
            [':step' => $step, ':id' => $user['id']]
        ) === 1;
    }

    public static function completeLogin(int $userId): void
    {
        self::startSession($userId, false);
        Db::exec('UPDATE users SET last_login_at = :now, last_seen_at = :now WHERE id = :id', [':now' => time(), ':id' => $userId]);
        Audit::log('login.ok', $userId);
        self::reload();
    }

    /** Always a brand new token: a session id from before the login never survives it. */
    private static function startSession(int $userId, bool $pending): void
    {
        self::destroyCurrent();
        $token = Crypto::token();
        $now = time();
        Db::exec(
            'INSERT INTO sessions (token_hash, user_id, pending_2fa, user_agent, created_at, last_seen_at, sudo_until)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                hash('sha256', $token), $userId, $pending,
                mb_substr(mb_scrub((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 250),
                $now, $now, $pending ? 0 : $now + self::SUDO_SECONDS,
            ]
        );
        self::setCookie('session', $token, $pending ? 0 : $now + self::MAX_SECONDS);
    }

    private static function destroyCurrent(): void
    {
        $token = self::cookie('session');
        if ($token !== '') {
            Db::exec('DELETE FROM sessions WHERE token_hash = ?', [hash('sha256', $token)]);
        }
    }

    public static function logout(): void
    {
        self::destroyCurrent();
        self::setCookie('session', '', 1);
        self::reload();
    }

    public static function endAllSessions(int $userId, int $exceptSessionId = 0): void
    {
        Db::exec('DELETE FROM sessions WHERE user_id = ? AND id <> ?', [$userId, $exceptSessionId]);
    }

    private static function reload(): void
    {
        self::$loaded = false;
        self::$session = null;
        self::$user = null;
    }

    // --- Confirming the password before risky actions -------------------------------------------

    public static function hasSudo(): bool
    {
        self::load();
        return self::$user !== null && self::$session['sudo_until'] > time();
    }

    public static function grantSudo(string $password): void
    {
        $me = self::me();
        RateLimit::hit('sudo', (string) $me['id'], 10, 900);
        if (!self::verifyPassword($me, $password)) {
            Audit::log('confirm.failed', $me['id']);
            throw new HttpError(422, 'Wrong password.');
        }
        Db::exec('UPDATE sessions SET sudo_until = ? WHERE id = ?', [time() + self::SUDO_SECONDS, self::sessionId()]);
        self::reload();
    }

    // --- One-time notices -----------------------------------------------------------------------

    public static function flash(string $message): void
    {
        Db::exec('UPDATE sessions SET flash = ? WHERE id = ?', [$message, self::sessionId()]);
    }

    public static function takeFlash(): string
    {
        self::load();
        $message = self::$user === null ? '' : (string) Db::value('SELECT flash FROM sessions WHERE id = ?', [self::sessionId()]);
        if ($message !== '') {
            Db::exec("UPDATE sessions SET flash = '' WHERE id = ?", [self::sessionId()]);
        }
        return $message;
    }

    // --- Form tokens (CSRF) ---------------------------------------------------------------------

    public static function csrfToken(): string
    {
        $base = self::cookie('session') ?: self::cookie('visitor');
        if ($base === '') {
            $base = Crypto::token();
            self::setCookie('visitor', $base, 0);
        }
        return Crypto::mac('csrf', $base);
    }

    public static function checkCsrf(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
        $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
        $base = self::cookie('session') ?: self::cookie('visitor');
        if (($origin !== null && strtolower($origin) !== (Config::isHttps() ? 'https://' : 'http://') . Config::host())
            || $site !== 'same-origin'
            || $base === ''
            || !hash_equals(Crypto::mac('csrf', $base), Request::raw('csrf'))) {
            throw new HttpError(403, 'That form has expired. Go back, reload the page and try again. (Pingr needs cookies to be turned on.)');
        }
    }

    // --- Cookies --------------------------------------------------------------------------------

    private static function cookieName(string $name): string
    {
        // "__Host-" makes the browser insist on HTTPS and refuse copies set by other subdomains.
        return (Config::isHttps() ? '__Host-' : '') . 'pingr_' . $name;
    }

    private static function cookie(string $name): string
    {
        $value = $_COOKIE[self::cookieName($name)] ?? '';
        return is_string($value) && preg_match('/^[0-9a-f]{64}$/D', $value) === 1 ? $value : '';
    }

    private static function setCookie(string $name, string $value, int $expires): void
    {
        setcookie(self::cookieName($name), $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => Config::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::cookieName($name)] = $value;
    }
}
