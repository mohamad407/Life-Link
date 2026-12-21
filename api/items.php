<?php
require __DIR__ . '/_bootstrap.php';
$user = api_user();

// ---------- READ: search, filter, paginate (SELECT) ----------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $where = ['1 = 1'];
    $params = [];

    $q = query_str('q');
    if ($q !== '') {
        if (mb_strlen($q) > 80) json_out(['error' => 'Search text is too long.'], 422);
        $where[] = '(i.title LIKE :q1 OR i.location LIKE :q2)';
        $params[':q1'] = '%' . escape_like($q) . '%';
        $params[':q2'] = $params[':q1'];
    }
    $kind = query_str('kind');
    if ($kind !== '') {
        if (!in_array($kind, ['lost', 'found'], true)) json_out(['error' => 'Invalid type filter.'], 422);
        $where[] = 'i.kind = :kind';
        $params[':kind'] = $kind;
    }
    $category = query_str('category');
    if ($category !== '') {
        if (!in_array($category, ITEM_CATEGORIES, true)) json_out(['error' => 'Invalid category filter.'], 422);
        $where[] = 'i.category = :category';
        $params[':category'] = $category;
    }
    $status = query_str('status');
    if ($status !== '') {
        if (!in_array($status, ['open', 'resolved'], true)) json_out(['error' => 'Invalid status filter.'], 422);
        $where[] = 'i.status = :status';
        $params[':status'] = $status;
    }
    if (query_str('mine') === '1') {
        $where[] = 'i.user_id = :me';
        $params[':me'] = $user['id'];
    }

    $page = max(1, api_int($_GET['page'] ?? 1) ?? 1);
    $offset = ($page - 1) * PER_PAGE;

    // LIMIT/OFFSET are integers we computed ourselves, so inlining them is safe
    $sql = 'SELECT i.id, i.kind, i.title, i.description, i.category, i.location, i.image_path,
                   i.status, i.created_at, i.user_id, u.name AS posted_by
              FROM items i
              JOIN users u ON u.id = i.user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY i.created_at DESC, i.id DESC
             LIMIT ' . (PER_PAGE + 1) . ' OFFSET ' . $offset;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $hasMore = count($rows) > PER_PAGE;
    $items = array_map(static function (array $row) use ($user): array {
        $isOwner = (int) $row['user_id'] === (int) $user['id'];
        return [
            'id'          => (int) $row['id'],
            'kind'        => $row['kind'],
            'title'       => $row['title'],
            'description' => (string) $row['description'],
            'category'    => $row['category'],
            'location'    => $row['location'],
            'image_url'   => $row['image_path'],
            'status'      => $row['status'],
            'created_label' => date('d M Y', strtotime($row['created_at'])),
            'posted_by'   => $row['posted_by'],
            'is_owner'    => $isOwner,
            'can_manage'  => $isOwner || is_admin($user),
        ];
    }, array_slice($rows, 0, PER_PAGE));

    json_out(['items' => $items, 'page' => $page, 'has_more' => $hasMore]);
}

// ---------- UPDATE / DELETE via AJAX ----------
api_require_method('POST');
api_require_csrf();

$id = api_int($_POST['id'] ?? null);
$action = (string) ($_POST['action'] ?? '');
if (!$id || !in_array($action, ['resolve', 'reopen', 'delete'], true)) {
    json_out(['error' => 'Invalid request.'], 422);
}

$stmt = db()->prepare('SELECT user_id, image_path FROM items WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) {
    json_out(['error' => 'Item not found.'], 404);
}
// Ownership is checked on the server, never trusted from the browser
if ((int) $item['user_id'] !== (int) $user['id'] && !is_admin($user)) {
    json_out(['error' => 'You can only change your own posts.'], 403);
}

if ($action === 'delete') {
    db()->prepare('DELETE FROM items WHERE id = ?')->execute([$id]);
    delete_item_image($item['image_path']);
    json_out(['message' => 'Post deleted.']);
}

$newStatus = $action === 'resolve' ? 'resolved' : 'open';
db()->prepare('UPDATE items SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
json_out(['message' => $newStatus === 'resolved' ? 'Marked as returned.' : 'Item reopened.']);
