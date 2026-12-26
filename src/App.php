<?php
declare(strict_types=1);

namespace Pingr;

/** Handles one web request, from security headers to the right controller. */
final class App
{
    public static function run(): void
    {
        ob_start();
        try {
            self::headers();
            self::checkHost();
            self::dispatch();
            self::housekeeping();
        } catch (HttpError $e) {
            self::error($e->status, $e->getMessage());
        } catch (\Throwable $e) {
            error_log((string) $e);
            self::error(500, 'Something broke on our end. The error has been written to the server log.');
        }
        ob_end_flush();
    }

    private static function headers(): void
    {
        header_remove('X-Powered-By');
        // No scripts at all, from anywhere: even if some HTML slipped through, it could not run code.
        header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; "
            . "frame-ancestors 'none'; base-uri 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: private, no-store');
        header('Content-Type: text/html; charset=utf-8');
        if (Config::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    private static function checkHost(): void
    {
        if (strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')) !== Config::host()) {
            throw new HttpError(421, 'This site lives at ' . Config::url() . '. (If you run it and that is wrong, change PINGR_URL.)');
        }
    }

    private static function dispatch(): void
    {
        $method = Request::method();
        $path = Request::path();
        $wrongMethod = false;
        foreach (require __DIR__ . '/routes.php' as [$routeMethod, $pattern, $access, $handler]) {
            // {id} is a number, {name} a username, {kind} a word.
            $regex = strtr($pattern, ['{id}' => '(\d{1,15})', '{name}' => '([A-Za-z][A-Za-z0-9_]{1,19})', '{kind}' => '([a-z]{1,20})', '.' => '\.']);
            if (preg_match('#^' . $regex . '$#D', $path, $match) !== 1) {
                continue;
            }
            if ($routeMethod !== $method) {
                $wrongMethod = true;
                continue;
            }
            if ($method === 'POST') {
                self::checkPost();
            }
            if (!self::allow($access)) {
                return;
            }
            $args = array_map(static fn (string $a): string|int => ctype_digit($a) ? (int) $a : $a, array_slice($match, 1));
            $handler(...$args);
            return;
        }
        throw $wrongMethod ? new HttpError(405, 'That page does not work that way.') : HttpError::notFound();
    }

    private static function checkPost(): void
    {
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new HttpError(413, 'That upload is too big. The limit for pictures is 8 MB.');
        }
        Auth::checkCsrf();
        if (Auth::user() !== null) {
            RateLimit::hit('write', (string) Auth::id(), 60, 300);
        }
    }

    /** Returns false after sending the visitor to log in or confirm their password. */
    private static function allow(string $access): bool
    {
        if ($access === 'public') {
            return true;
        }
        $isGet = Request::method() === 'GET';
        $next = static fn (string $fallback): string => '?next=' . rawurlencode($isGet ? Request::path() : $fallback);
        $user = Auth::user();
        if ($user === null) {
            View::redirect('/login' . $next('/'));
            return false;
        }
        if ($access === 'admin' && !$user['is_admin']) {
            throw HttpError::notFound();
        }
        if ($access !== 'user' && !Auth::hasSudo()) {
            View::redirect('/confirm' . $next($access === 'admin' ? '/admin' : '/settings/security'));
            return false;
        }
        if (!in_array($access, ['user', 'sudo', 'admin'], true)) {
            throw new \LogicException('Unknown access level ' . $access);
        }
        return true;
    }

    /** Clears out old rows on about 1 request in 200, so no cron job is needed. */
    private static function housekeeping(): void
    {
        if (random_int(1, 200) === 1) {
            self::cleanUp();
        }
    }

    public static function cleanUp(): void
    {
        $now = time();
        Db::exec('DELETE FROM rate_limits WHERE reset_at < ?', [$now]);
        Db::exec('DELETE FROM invites WHERE expires_at < ?', [$now]);
        Db::exec('DELETE FROM sessions WHERE last_seen_at < ? OR created_at < ? OR (pending_2fa = 1 AND created_at < ?)', [$now - 14 * 86400, $now - 60 * 86400, $now - 3600]);
        Db::exec('DELETE FROM audit_log WHERE created_at < ?', [$now - Audit::KEEP_DAYS * 86400]);
    }

    private static function error(int $status, string $message): void
    {
        while (ob_get_level() > 1) {
            ob_end_clean();
        }
        ob_clean();
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header_remove('Content-Length');
        header_remove('Content-Disposition');
        header('Cache-Control: private, no-store');
        $vars = ['status' => $status, 'message' => $message, 'typed' => Request::raw('body')];
        try {
            if ($status === 500 || $status === 421) {
                throw new \RuntimeException('Keep it simple: the database may be what is broken.');
            }
            View::show('error', 'Oops!', $vars);
        } catch (\Throwable) {
            ob_clean();
            echo '<!DOCTYPE html><html lang="en"><meta charset="utf-8"><title>Oops!</title><h1>Oops!</h1><p>' . e($message) . '</p>';
        }
    }
}
