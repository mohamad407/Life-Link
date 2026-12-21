<?php
declare(strict_types=1);

// Escape output for HTML. Use this on EVERY value printed into a page.
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function input(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function query_str(string $key): string
{
    return trim((string) ($_GET[$key] ?? ''));
}

function text_length_ok(string $value, int $min, int $max): bool
{
    $len = mb_strlen($value);
    return $len >= $min && $len <= $max;
}

// LIKE wildcards are escaped so user input matches literally.
function escape_like(string $value): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

// ---------- Flash messages (success / error feedback) ----------
function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

// Inline error for a form field, linked to its input via id="err-<name>"
function field_error(array $errors, string $key): string
{
    $msg = $errors[$key] ?? '';
    return '<p class="field-error" id="err-' . e($key) . '"' . ($msg === '' ? ' hidden' : '') . '>'
        . e($msg) . '</p>';
}

// ---------- CSRF protection ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(mixed $token): bool
{
    return is_string($token) && $token !== '' && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function require_csrf_or_back(string $fallback): void
{
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        flash('error', 'Your form session expired. Please submit again.');
        redirect($fallback);
    }
}

// ---------- Authentication and roles ----------
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $user = null;
    }
    $stmt = db()->prepare('SELECT id, name, email, role, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || !(int) $row['is_active']) {
        // Deleted or deactivated accounts lose access on their next request
        $_SESSION = [];
        return $user = null;
    }
    return $user = $row;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    return $user;
}

function is_admin(array $user): bool
{
    return $user['role'] === 'admin';
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        flash('error', 'You do not have permission to open that page.');
        redirect('dashboard.php');
    }
    return $user;
}

// ---------- JSON responses for AJAX endpoints ----------
function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function log_error(Throwable $ex): void
{
    error_log('[' . date('c') . '] ' . get_class($ex) . ': ' . $ex->getMessage()
        . ' in ' . $ex->getFile() . ':' . $ex->getLine());
}
