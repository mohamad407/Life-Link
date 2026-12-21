<?php
// Shared setup for every AJAX endpoint: session, JSON output, CSRF and method checks.
require_once __DIR__ . '/../includes/init.php';

function api_user(): array
{
    $user = current_user();
    if (!$user) {
        json_out(['error' => 'Please log in to continue.'], 401);
    }
    return $user;
}

function api_require_method(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        json_out(['error' => 'Method not allowed.'], 405);
    }
}

// State-changing requests must send the CSRF token in a header
function api_require_csrf(): void
{
    if (!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        json_out(['error' => 'Your session token is invalid. Please refresh the page.'], 419);
    }
}

function api_int(mixed $value): ?int
{
    $int = filter_var($value, FILTER_VALIDATE_INT);
    return $int === false ? null : $int;
}
