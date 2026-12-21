<?php
declare(strict_types=1);

// Every page and API endpoint loads this file first.
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/upload.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
    . "img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

// Unexpected errors: log details, show users a generic message (never stack traces)
set_exception_handler(static function (Throwable $ex): void {
    log_error($ex);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
        json_out(['error' => 'Something went wrong. Please try again.'], 500);
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
        . '<p>Something went wrong. Please try again later.</p>';
    exit;
});
