<?php
require __DIR__ . '/_bootstrap.php';
$user = api_user();

// ---------- SEARCH available donors (SELECT with filters) ----------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bloodGroup = query_str('blood_group');
    $city = query_str('city');
    if (!in_array($bloodGroup, BLOOD_GROUPS, true)) {
        json_out(['error' => 'Choose a valid blood group.'], 422);
    }
    if (!text_length_ok($city, 2, 60)) {
        json_out(['error' => 'Enter a city (2 to 60 characters).'], 422);
    }

    // Phone numbers are never listed here. Contact is shared only through accepted requests.
    $stmt = db()->prepare(
        'SELECT blood_group, city, updated_at
           FROM donors
          WHERE is_available = 1 AND blood_group = :bg AND city LIKE :city
          ORDER BY updated_at DESC
          LIMIT 50'
    );
    $stmt->execute([':bg' => $bloodGroup, ':city' => '%' . escape_like($city) . '%']);
    $data = array_map(static fn (array $r): array => [
        'blood_group' => $r['blood_group'],
        'city' => $r['city'],
        'updated' => date('d M Y', strtotime($r['updated_at'])),
    ], $stmt->fetchAll());

    json_out(['data' => $data]);
}

// ---------- UPDATE availability via AJAX ----------
api_require_method('POST');
api_require_csrf();

if (($_POST['action'] ?? '') !== 'availability' || !in_array($_POST['available'] ?? '', ['0', '1'], true)) {
    json_out(['error' => 'Invalid request.'], 422);
}
$available = $_POST['available'] === '1' ? 1 : 0;

$stmt = db()->prepare('SELECT user_id FROM donors WHERE user_id = ? LIMIT 1');
$stmt->execute([$user['id']]);
if (!$stmt->fetch()) {
    json_out(['error' => 'Register your donor profile first.'], 404);
}

db()->prepare('UPDATE donors SET is_available = ? WHERE user_id = ?')->execute([$available, $user['id']]);
json_out([
    'available' => (bool) $available,
    'message' => $available ? 'You are visible to requesters.' : 'You are hidden from search.',
]);
