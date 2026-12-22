<?php
// Available donors, shown to logged-in people who need blood. Phone numbers are never included.
require __DIR__ . '/_bootstrap.php';
$user = api_user();
api_require_method('GET');

$where = ['d.is_available = 1', 'u.is_active = 1', 'd.user_id <> :me'];
$params = [':me' => $user['id']];

$bloodGroup = query_str('blood_group');
if ($bloodGroup !== '') {
    if (!in_array($bloodGroup, BLOOD_GROUPS, true)) json_out(['error' => 'Choose a valid blood group.'], 422);
    $where[] = 'd.blood_group = :bg';
    $params[':bg'] = $bloodGroup;
}
$city = query_str('city');
if ($city !== '') {
    if (mb_strlen($city) > 60) json_out(['error' => 'City is too long.'], 422);
    $where[] = 'd.city LIKE :city';
    $params[':city'] = '%' . escape_like($city) . '%';
}

$stmt = db()->prepare(
    'SELECT d.user_id, u.name, d.blood_group, d.city, d.updated_at
       FROM donors d JOIN users u ON u.id = d.user_id
      WHERE ' . implode(' AND ', $where) . '
      ORDER BY d.updated_at DESC LIMIT 60'
);
$stmt->execute($params);

json_out(['data' => array_map(static fn (array $r): array => [
    'id' => (int) $r['user_id'],
    'name' => $r['name'],
    'blood_group' => $r['blood_group'],
    'city' => $r['city'],
    'updated' => date('d M Y', strtotime($r['updated_at'])),
], $stmt->fetchAll())]);
