<?php
// A donor saves or removes their own approximate area.
require __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/location.php';
$user = api_user();
api_require_method('POST');
api_require_csrf();
ensure_schema();

$remove = ($_POST['action'] ?? '') === 'remove';
$coords = $remove ? null : clean_coords($_POST['lat'] ?? null, $_POST['lng'] ?? null);
if (!$remove && !$coords) {
    json_out(['error' => 'Your location could not be read.'], 422);
}
$stmt = db()->prepare('SELECT 1 FROM donors WHERE user_id = ?');
$stmt->execute([$user['id']]);
if (!$stmt->fetchColumn()) {
    json_out(['error' => 'Register your donor profile first.'], 404);
}
db()->prepare('UPDATE donors SET lat = ?, lng = ? WHERE user_id = ?')
    ->execute([$coords[0] ?? null, $coords[1] ?? null, $user['id']]);
json_out(['message' => $remove ? 'Your location was removed.' : 'Your area was saved.']);
