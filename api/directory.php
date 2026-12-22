<?php
// Available donors. With a location they are sorted nearest first.
// Phone numbers and coordinates are never sent to the browser.
require __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/location.php';
$user = api_user();
api_require_method('GET');
ensure_schema();

$where = ['d.is_available = 1', 'u.is_active = 1', 'd.user_id <> :me'];
$params = [':me' => $user['id']];

$bloodGroup = query_str('blood_group');
if ($bloodGroup !== '') {
    if (!in_array($bloodGroup, BLOOD_GROUPS, true)) json_out(['error' => 'Choose a valid blood group.'], 422);
    $where[] = 'd.blood_group = :bg';
    $params[':bg'] = $bloodGroup;
}
$city = query_str('city');
if (mb_strlen($city) > 60) json_out(['error' => 'City is too long.'], 422);

// Search centre: the browser's location, or the one saved with the person's own request
$from = clean_coords($_GET['lat'] ?? null, $_GET['lng'] ?? null);
$requestId = api_int($_GET['request'] ?? null);
if (!$from && $requestId) {
    $stmt = db()->prepare('SELECT lat, lng FROM blood_requests WHERE id = ? AND user_id = ?');
    $stmt->execute([$requestId, $user['id']]);
    $row = $stmt->fetch();
    $from = $row ? clean_coords($row['lat'], $row['lng']) : null;
}

if (!$from && $city !== '') {
    $where[] = 'd.city LIKE :city';
    $params[':city'] = '%' . escape_like($city) . '%';
}

$stmt = db()->prepare(
    'SELECT d.user_id, u.name, d.blood_group, d.city, d.lat, d.lng, d.updated_at
       FROM donors d JOIN users u ON u.id = d.user_id
      WHERE ' . implode(' AND ', $where) . '
      ORDER BY d.updated_at DESC LIMIT ' . ($from ? 1000 : 60)
);
$stmt->execute($params);

$donors = [];
foreach ($stmt->fetchAll() as $r) {
    $km = null;
    if ($from) {
        $at = clean_coords($r['lat'], $r['lng']);
        if ($at) {
            $km = distance_km($from, $at);
            if ($km > NEARBY_KM) continue;
        } elseif ($city !== '' && mb_stripos($r['city'], $city) === false) {
            continue; // no saved location: only include if the city matches
        }
    }
    $donors[] = [
        'id' => (int) $r['user_id'],
        'name' => $r['name'],
        'blood_group' => $r['blood_group'],
        'city' => $r['city'],
        'updated' => date('d M Y', strtotime($r['updated_at'])),
        'km' => $km,
    ];
}
if ($from) {
    // nearest first, donors without a location last
    usort($donors, static fn (array $a, array $b): int => ($a['km'] ?? INF) <=> ($b['km'] ?? INF));
}
$donors = array_map(static function (array $d): array {
    $d['distance'] = $d['km'] === null ? null : ($d['km'] < 2 ? 'Within 2 km' : 'About ' . (int) round($d['km']) . ' km away');
    unset($d['km']);
    return $d;
}, array_slice($donors, 0, 60));

json_out(['data' => $donors, 'near' => $from !== null]);
