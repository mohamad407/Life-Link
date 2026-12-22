<?php
// Temporary diagnostic page for the admin only. DELETE this file once the site works.
require_once __DIR__ . '/includes/init.php';
$user = require_login();
if (!is_admin($user)) {
    http_response_code(403);
    exit('Admins only.');
}
header('Content-Type: text/plain; charset=utf-8');

echo "1. LAST SERVER ERRORS\n";
$log = LOG_DIR . '/error.log';
$lines = is_readable($log) ? array_slice(file($log, FILE_IGNORE_NEW_LINES), -12) : [];
echo $lines ? implode("\n", $lines) : '(none recorded. Open requests.php once, then reload this page)';

echo "\n\n2. FILES\n";
$markers = [
    'includes/init.php' => 'lifelink: ',
    'includes/migrate.php' => 'FROM blood_requests LIMIT 0',
    'includes/location.php' => 'function clean_coords',
    'api/location.php' => 'donor saves or removes',
    'api/directory.php' => 'clean_coords',
    'requests.php' => 'reqLocate',
    'donors.php' => 'saveArea',
    'database/update.sql' => 'ADD COLUMN lat',
];
foreach ($markers as $file => $needle) {
    $path = ROOT_DIR . '/' . $file;
    $state = !is_file($path) ? 'MISSING' : (str_contains((string) file_get_contents($path), $needle) ? 'ok' : 'OLD OR WRONG CONTENT');
    echo str_pad($file, 26), $state, "\n";
}

echo "\n3. DATABASE\n";
$checks = [
    'users.firebase_uid' => 'SELECT firebase_uid FROM users LIMIT 0',
    'donors.lat' => 'SELECT lat, lng FROM donors LIMIT 0',
    'blood_requests.lat' => 'SELECT lat, lng FROM blood_requests LIMIT 0',
    'messages' => 'SELECT 1 FROM messages LIMIT 0',
    'items' => 'SELECT 1 FROM items LIMIT 0',
    'rate_limits' => 'SELECT 1 FROM rate_limits LIMIT 0',
    'admin_audit' => 'SELECT 1 FROM admin_audit LIMIT 0',
];
foreach ($checks as $name => $sql) {
    try {
        db()->query($sql);
        echo str_pad($name, 26), "ok\n";
    } catch (Throwable $ex) {
        echo str_pad($name, 26), $ex->getMessage(), "\n";
    }
}

echo "\n4. PAGE SETUP STEP\n";
try {
    if (!is_file(ROOT_DIR . '/includes/migrate.php')) {
        throw new RuntimeException('includes/migrate.php is missing');
    }
    require_once ROOT_DIR . '/includes/migrate.php';
    ensure_schema();
    echo "ok\n";
} catch (Throwable $ex) {
    echo get_class($ex), ': ', $ex->getMessage(), "\n at ", basename($ex->getFile()), ':', $ex->getLine(), "\n";
}
