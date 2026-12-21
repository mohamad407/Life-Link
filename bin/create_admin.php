<?php
declare(strict_types=1);

// CLI only. Creates the first admin account. No admin is seeded into the database.
// Usage: php bin/create_admin.php "Full Name" admin@example.com
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/constants.php';
require_once __DIR__ . '/../includes/db.php';

$name = trim((string) ($argv[1] ?? ''));
$email = strtolower(trim((string) ($argv[2] ?? '')));
if (!text_ok($name) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create_admin.php \"Full Name\" admin@example.com\n");
    exit(1);
}

$isWindows = PHP_OS_FAMILY === 'Windows';
echo 'Password (min 8 characters, with a letter and a number): ';
if (!$isWindows) {
    system('stty -echo');
}
$password = trim((string) fgets(STDIN));
if (!$isWindows) {
    system('stty echo');
}
echo "\n";

if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    fwrite(STDERR, "Password is too weak.\n");
    exit(1);
}

try {
    db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
        ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
    echo "Admin account created for $email\n";
} catch (PDOException $ex) {
    fwrite(STDERR, $ex->getCode() === '23000'
        ? "That email is already registered.\n"
        : "Database error. Check config/.env and that schema.sql was imported.\n");
    exit(1);
}

function text_ok(string $value): bool
{
    return mb_strlen($value) >= 2 && mb_strlen($value) <= 80;
}
