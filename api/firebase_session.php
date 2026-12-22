<?php
// Exchanges a verified Firebase ID token for the normal PHP session.
require __DIR__ . '/_bootstrap.php';

// Say what is wrong (without private details) and print the full error to the Render logs
set_exception_handler(static function (Throwable $ex): void {
    log_error($ex);
    file_put_contents('php://stderr', 'firebase_session: ' . get_class($ex) . ': ' . $ex->getMessage() . PHP_EOL);
    $missing = $ex instanceof PDOException && in_array((string) $ex->getCode(), ['42S02', '42S22'], true);
    json_out(['error' => match (true) {
        $missing => 'The database is not updated yet. Run database/update.sql on it.',
        $ex instanceof PDOException => 'The server could not use the database. Check the Render logs.',
        str_contains($ex->getMessage(), 'certificates') => 'The server could not reach Google. Please try again.',
        default => 'Sign-in failed on the server. Check the Render logs.',
    }], 500);
});
api_require_method('POST');
api_require_csrf();

if (!rate_limit_allowed('fbauth:' . client_ip(), 30, 900)) {
    json_out(['error' => 'Too many attempts. Please wait 15 minutes.'], 429);
}

$claims = firebase_verify_token((string) ($_POST['id_token'] ?? ''));
if (!$claims) {
    json_out(['error' => 'Sign-in could not be verified. Please try again.'], 401);
}
$uid = $claims['sub'];
$email = strtolower((string) ($claims['email'] ?? ''));

// Verified email is required, because accounts are matched by email
if ($email === '' || strlen($email) > 190 || empty($claims['email_verified'])) {
    json_out(['error' => 'Verify your email address first, then log in.'], 403);
}

// Admin "confirm it is you": needs a sign-in made in the last two minutes
if (($_POST['purpose'] ?? '') === 'reauth') {
    $admin = api_user();
    $stmt = db()->prepare('SELECT firebase_uid FROM users WHERE id = ?');
    $stmt->execute([$admin['id']]);
    if (!is_admin($admin) || $stmt->fetchColumn() !== $uid || time() - (int) $claims['auth_time'] > 120) {
        audit((int) $admin['id'], 'reauth_failed', null);
        json_out(['error' => 'Could not confirm your identity.'], 403);
    }
    $_SESSION['reauth_until'] = time() + ADMIN_REAUTH_SECONDS;
    audit((int) $admin['id'], 'reauth_ok', null);
    json_out(['redirect' => 'manage_users.php']);
}

$find = db()->prepare(
    'SELECT id, is_active FROM users WHERE firebase_uid = ? OR email = ?
      ORDER BY (firebase_uid <=> ?) DESC LIMIT 1'
);
$find->execute([$uid, $email, $uid]);
$user = $find->fetch();

if (!$user) {
    $name = trim((string) ($claims['name'] ?? ''));
    if (mb_strlen($name) < 2) {
        $name = strstr($email, '@', true) ?: 'Student';
    }
    db()->prepare("INSERT INTO users (name, email, password_hash, role, firebase_uid) VALUES (?, ?, '', 'student', ?)")
        ->execute([mb_substr($name, 0, 80), $email, $uid]);
    $user = ['id' => db()->lastInsertId(), 'is_active' => 1];
} elseif (!(int) $user['is_active']) {
    json_out(['error' => 'This account has been disabled. Contact the administrator.'], 403);
} else {
    db()->prepare('UPDATE users SET firebase_uid = ? WHERE id = ?')->execute([$uid, $user['id']]);
}

// The owner's account: ADMIN_EMAIL is set on the server, and the email above is already verified
if ($email === strtolower(trim(env('ADMIN_EMAIL', '')))) {
    db()->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$user['id']]);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['ua'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
$_SESSION['last_seen'] = time();
flash('success', 'You are logged in.');
json_out(['redirect' => 'dashboard.php']);
