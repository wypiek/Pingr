<?php
declare(strict_types=1);

// PHP's built-in development server: let it hand out style.css and friends by itself.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && $_SERVER['SCRIPT_NAME'] !== '/index.php') {
    return false;
}

require __DIR__ . '/../src/bootstrap.php';

Pingr\App::run();
