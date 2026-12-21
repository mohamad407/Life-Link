<?php
declare(strict_types=1);

// All settings come from config/.env (or real environment variables).
// No credentials are written in source code.

define('ROOT_DIR', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_DIR . '/uploads');
define('LOG_DIR', ROOT_DIR . '/logs');

function load_env(string $path): void
{
    if (!is_readable($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, ?string $default = null): string
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        if ($default === null) {
            throw new RuntimeException("Missing configuration value: $key");
        }
        return $default;
    }
    return (string) $value;
}

load_env(__DIR__ . '/.env');

$appEnv = env('APP_ENV', 'production');
ini_set('display_errors', $appEnv === 'development' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_DIR . '/error.log');
error_reporting(E_ALL);
