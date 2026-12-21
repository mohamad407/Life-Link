<?php
require __DIR__ . '/_bootstrap.php';
$user = api_user();
$uid = (int) $user['id'];

// ---------- READ: list requests by scope and filters ----------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $scope = query_str('scope') ?: 'open';
    $where = [];
    $params = [];

    if ($scope === 'mine') {
        $where[] = 'r.user_id = :me';
        $params[':me'] = $uid;
    } elseif ($scope === 'accepted') {
        $where[] = 'r.accepted_by = :me';
        $params[':me'] = $uid;
    } elseif ($scope === 'open') {
        $where[] = "r.status = 'open'";
        $where[] = 'r.user_id <> :me';
        $params[':me'] = $uid;
    } else {
        json_out(['error' => 'Invalid view.'], 422);
    }

    $bloodGroup = query_str('blood_group');
    if ($bloodGroup !== '') {
        if (!in_array($bloodGroup, BLOOD_GROUPS, true)) json_out(['error' => 'Invalid blood group.'], 422);
        $where[] = 'r.blood_group = :bg';
        $params[':bg'] = $bloodGroup;
    }
    $city = query_str('city');
    if ($city !== '') {
        if (mb_strlen($city) > 60) json_out(['error' => 'City is too long.'], 422);
        $where[] = 'r.city LIKE :city';
        $params[':city'] = '%' . escape_like($city) . '%';
    }

    $stmt = db()->prepare(
        'SELECT r.id, r.blood_group, r.city, r.hospital, r.urgency, r.status, r.created_at,
                r.user_id, r.accepted_by, r.contact,
                d.phone AS donor_phone, d.consent_contact AS donor_consent
           FROM blood_requests r
           LEFT JOIN donors d ON d.user_id = r.accepted_by
          WHERE ' . implode(' AND ', $where) . "
          ORDER BY FIELD(r.urgency, 'critical', 'high', 'normal'), r.created_at DESC
          LIMIT 50"
    );
    $stmt->execute($params);

    $data = array_map(static function (array $r) use ($uid, $user): array {
        $isRequester = (int) $r['user_id'] === $uid;
        $isAcceptor = (int) ($r['accepted_by'] ?? 0) === $uid;
        return [
            'id' => (int) $r['id'],
            'blood_group' => $r['blood_group'],
            'city' => $r['city'],
            'hospital' => $r['hospital'],
            'urgency' => $r['urgency'],
            'status' => $r['status'],
            'created_label' => date('d M Y, H:i', strtotime($r['created_at'])),
            'is_mine' => $isRequester,
            'can_accept' => !$isRequester && $r['status'] === 'open',
            'can_close' => ($isRequester || is_admin($user)) && $r['status'] !== 'closed',
            // Requester contact is visible only to the requester and the accepting donor
            'contact' => ($isRequester || $isAcceptor) ? $r['contact'] : null,
            // Donor phone is visible only to the requester, and only if the donor opted in
            'donor_phone' => ($isRequester && $r['status'] === 'accepted' && (int) $r['donor_consent'] === 1)
                ? $r['donor_phone'] : null,
        ];
    }, $stmt->fetchAll());

    json_out(['data' => $data]);
}

// ---------- UPDATE via AJAX: accept or close ----------
api_require_method('POST');
api_require_csrf();

$id = api_int($_POST['id'] ?? null);
$action = (string) ($_POST['action'] ?? '');
if (!$id || !in_array($action, ['accept', 'close'], true)) {
    json_out(['error' => 'Invalid request.'], 422);
}

if ($action === 'accept') {
    // Atomic: the row changes only if it is still open and this donor is eligible.
    // Two donors clicking at the same time: exactly one UPDATE succeeds.
    $stmt = db()->prepare(
        "UPDATE blood_requests r
            SET r.status = 'accepted', r.accepted_by = :me1
          WHERE r.id = :id
            AND r.status = 'open'
            AND r.user_id <> :me2
            AND EXISTS (
                SELECT 1 FROM donors d
                 WHERE d.user_id = :me3 AND d.is_available = 1 AND d.blood_group = r.blood_group
            )"
    );
    $stmt->execute([':me1' => $uid, ':me2' => $uid, ':me3' => $uid, ':id' => $id]);
    if ($stmt->rowCount() === 0) {
        json_out([
            'error' => 'This request is no longer open, or your donor profile does not match its blood group or is hidden.',
        ], 409);
    }
    json_out(['message' => 'Thank you. The requester can now see your contact details if you opted in.']);
}

// close: requester or admin only
$stmt = db()->prepare('SELECT user_id FROM blood_requests WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) json_out(['error' => 'Request not found.'], 404);
if ((int) $row['user_id'] !== $uid && !is_admin($user)) {
    json_out(['error' => 'Only the requester can close this request.'], 403);
}
db()->prepare("UPDATE blood_requests SET status = 'closed' WHERE id = ?")->execute([$id]);
json_out(['message' => 'Request closed.']);
