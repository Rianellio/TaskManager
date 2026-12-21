<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Baku');
ini_set('display_errors', '0');

require __DIR__ . '/Database.php';
require __DIR__ . '/helpers.php';

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

set_exception_handler(function (Throwable $e): void {
    error_log((string)$e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error</title><link rel="stylesheet" href="assets/css/style.css"></head>'
        . '<body><main class="container"><h1>Something went wrong</h1><p>The request could not be completed. Please try again later.</p>'
        . '<p><a class="btn" href="index.php">Back to the dashboard</a></p></main></body></html>';
});

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('TASKMGR');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdnjs.cloudflare.com; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
