<?php
declare(strict_types=1);

namespace Pingr;

const VERSION = '1.1.0';
define('Pingr\ROOT', dirname(__DIR__));

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1'); // never write passwords into stack traces
mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC');

// Turn every warning into an exception, so nothing carries on in a half-broken state.
// Deprecation notices are only logged, so a newer PHP version cannot take the site down.
set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    if ((error_reporting() & $level) === 0 || $level === E_DEPRECATED || $level === E_USER_DEPRECATED) {
        return false;
    }
    throw new \ErrorException($message, 0, $level, $file, $line);
});

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Pingr\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 6)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/helpers.php';
