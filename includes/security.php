<?php
declare(strict_types=1);

const SESSION_IDLE_SECONDS = 1800;   // 30 minutes
const ADMIN_REAUTH_SECONDS = 600;    // 10 minutes

// Real client IP. Render's proxy appends it as the last X-Forwarded-For entry.
function client_ip(): string
{
    $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    if ($forwarded !== '') {
        $parts = array_map('trim', explode(',', $forwarded));
        $last = (string) end($parts);
        if (filter_var($last, FILTER_VALIDATE_IP)) {
            return $last;
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

// Ends sessions that are idle too long, or whose browser changed (basic hijack protection)
function enforce_session_policy(): void
{
    if (empty($_SESSION['user_id'])) {
        return;
    }
    $agent = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (!isset($_SESSION['ua']) || !hash_equals((string) $_SESSION['ua'], $agent)) {
        $_SESSION = [];
        return;
    }
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > SESSION_IDLE_SECONDS) {
        $_SESSION = [];
        flash('error', 'You were logged out after 30 minutes of inactivity.');
        return;
    }
    // Background refreshes do not count as activity, so the idle timeout still works
    if (empty($_SERVER['HTTP_X_POLL'])) {
        $_SESSION['last_seen'] = time();
    }
}

// Fixed-window rate limiter stored in MySQL, so it works across all Render instances.
// Returns true when the request is allowed.
function rate_limit_allowed(string $bucket, int $limit, int $windowSeconds): bool
{
    $key = hash('sha256', $bucket);
    $now = time();
    $cutoff = $now - $windowSeconds;
    $db = db();

    $db->prepare('INSERT IGNORE INTO rate_limits (bucket, hits, window_start) VALUES (?, 0, ?)')
        ->execute([$key, $now]);

    // hits is set first, so both CASE expressions see the old window_start
    $db->prepare(
        'UPDATE rate_limits
            SET hits = CASE WHEN window_start < ? THEN 1 ELSE hits + 1 END,
                window_start = CASE WHEN window_start < ? THEN ? ELSE window_start END
          WHERE bucket = ?'
    )->execute([$cutoff, $cutoff, $now, $key]);

    $stmt = $db->prepare('SELECT hits FROM rate_limits WHERE bucket = ?');
    $stmt->execute([$key]);
    $hits = (int) $stmt->fetchColumn();

    // Occasional cleanup of old rows
    if (random_int(1, 100) === 1) {
        $db->prepare('DELETE FROM rate_limits WHERE window_start < ?')->execute([$now - 86400]);
    }
    return $hits <= $limit;
}

function verify_current_password(array $user, string $password): bool
{
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$user['id']]);
    $hash = $stmt->fetchColumn();
    return is_string($hash) && password_verify($password, $hash);
}

function audit(int $adminId, string $action, ?int $targetId): void
{
    db()->prepare('INSERT INTO admin_audit (admin_id, action, target_id, ip) VALUES (?, ?, ?, ?)')
        ->execute([$adminId, $action, $targetId, client_ip()]);
}

function admin_reauth_active(): bool
{
    return isset($_SESSION['reauth_until']) && (int) $_SESSION['reauth_until'] > time();
}
