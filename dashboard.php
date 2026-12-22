<?php
require_once __DIR__ . '/includes/init.php';
$user = require_login();
$pageTitle = 'Dashboard';
$db = db();

if (is_admin($user)) {
    // Admin dashboard: system-wide figures and moderation queue
    $stats = $db->query(
        'SELECT
           (SELECT COUNT(*) FROM users)                          AS users_total,
           (SELECT COUNT(*) FROM users WHERE role = "student")   AS students,
           (SELECT COUNT(*) FROM items WHERE status = "open")    AS open_items,
           (SELECT COUNT(*) FROM items WHERE status = "resolved") AS resolved_items,
           (SELECT COUNT(*) FROM blood_requests WHERE status = "open") AS open_requests,
           (SELECT COUNT(*) FROM donors WHERE is_available = 1)  AS available_donors'
    )->fetch();
    $recent = $db->query(
        'SELECT i.id, i.title, i.kind, i.status, i.created_at, u.name AS posted_by
           FROM items i JOIN users u ON u.id = i.user_id
          ORDER BY i.created_at DESC LIMIT 6'
    )->fetchAll();
} else {
    // Student dashboard: own activity plus open community needs
    $stmt = $db->prepare(
        'SELECT
           (SELECT COUNT(*) FROM items WHERE user_id = :me1)                  AS my_items,
           (SELECT COUNT(*) FROM items WHERE status = "open")                 AS open_items,
           (SELECT COUNT(*) FROM blood_requests WHERE user_id = :me2)         AS my_requests,
           (SELECT COUNT(*) FROM blood_requests WHERE status = "open")        AS open_requests,
           (SELECT is_available FROM donors WHERE user_id = :me3)             AS donor_available'
    );
    $stmt->execute([':me1' => $user['id'], ':me2' => $user['id'], ':me3' => $user['id']]);
    $stats = $stmt->fetch();
}

$isAdmin = is_admin($user);

// Shown on both dashboards. Contact details are deliberately not selected.
$openRequests = $db->query(
    "SELECT blood_group, city, hospital, urgency, created_at FROM blood_requests
      WHERE status = 'open' ORDER BY FIELD(urgency, 'critical', 'high', 'normal'), created_at DESC LIMIT 5"
)->fetchAll();
if (!$isAdmin) {
    $recent = $db->query(
        "SELECT i.title, i.kind, i.status, i.created_at, u.name AS posted_by
           FROM items i JOIN users u ON u.id = i.user_id
          WHERE i.status = 'open' ORDER BY i.created_at DESC LIMIT 5"
    )->fetchAll();
}

// Each metric: label, value, short note, link
if ($isAdmin) {
    $metrics = [
        ['Total users', (int) $stats['users_total'], (int) $stats['students'] . ((int) $stats['students'] === 1 ? ' student' : ' students'), 'manage_users.php'],
        ['Available donors', (int) $stats['available_donors'], 'Visible to requesters', 'donors.php'],
        ['Open blood requests', (int) $stats['open_requests'], 'Waiting for a donor', 'requests.php'],
        ['Open items', (int) $stats['open_items'], (int) $stats['resolved_items'] . ' resolved', 'items.php'],
    ];
    $actions = [
        ['Manage users', 'Roles, disabled accounts, removals', 'manage_users.php'],
        ['Moderate Lost & Found', 'Edit or remove any post', 'items.php'],
        ['Review blood requests', 'Close requests that are finished', 'requests.php'],
    ];
} else {
    $available = $stats['donor_available'];
    $metrics = [
        ['Open blood requests', (int) $stats['open_requests'], 'Across the campus', 'requests.php'],
        ['My blood requests', (int) $stats['my_requests'], 'Posted by you', 'requests.php'],
        ['My Lost & Found posts', (int) $stats['my_items'], (int) $stats['open_items'] . ' open on the board', 'items.php'],
        ['Donor status', $available === null ? 'Not set' : ((int) $available ? 'Available' : 'Hidden'),
            $available === null ? 'Register to help others' : 'Change it any time', 'donors.php'],
    ];
    $actions = [
        ['Find a donor', 'Search by blood group and city', 'donors.php'],
        ['Post a blood request', 'Tell donors what you need', 'requests.php'],
        ['Report a lost or found item', 'Add it to the board', 'items.php'],
    ];
}

require __DIR__ . '/includes/header.php';
?>
<header class="dash-head">
  <div>
    <h1><?= $isAdmin ? 'Admin dashboard' : 'Your dashboard' ?></h1>
    <p>Signed in as <?= e($user['name']) ?> <span class="role-chip"><?= $isAdmin ? 'Administrator' : 'Student' ?></span></p>
  </div>
  <a href="requests.php" class="btn btn-light">Post a blood request</a>
</header>

<section class="metrics" aria-label="Summary">
  <?php foreach ($metrics as [$label, $value, $note, $link]): ?>
    <a class="metric" href="<?= e($link) ?>">
      <span class="metric-label"><?= e($label) ?></span>
      <?php if (is_int($value)): ?>
        <strong data-count="<?= $value ?>"><?= $value ?></strong>
      <?php else: ?>
        <strong class="metric-text"><?= e($value) ?></strong>
      <?php endif; ?>
      <small><?= e($note) ?></small>
    </a>
  <?php endforeach; ?>
</section>

<div class="dash-grid">
  <section class="panel">
    <div class="panel-head"><h2>Open blood requests</h2><a href="requests.php">View all</a></div>
    <?php if (!$openRequests): ?>
      <p class="panel-empty">No open requests right now. New ones appear here, most urgent first.</p>
    <?php endif; ?>
    <ul class="rows">
      <?php foreach ($openRequests as $r): ?>
        <li>
          <span class="tag-group"><?= e($r['blood_group']) ?></span>
          <span class="row-main"><strong><?= e($r['hospital']) ?></strong><small><?= e($r['city']) ?>, <?= e(date('d M', strtotime($r['created_at']))) ?></small></span>
          <span class="badge <?= $r['urgency'] === 'critical' ? '' : ($r['urgency'] === 'high' ? 'badge-warn' : 'badge-ok') ?>"><?= e($r['urgency']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Quick actions</h2></div>
    <ul class="action-list">
      <?php foreach ($actions as [$title, $note, $link]): ?>
        <li><a href="<?= e($link) ?>"><strong><?= e($title) ?></strong><small><?= e($note) ?></small></a></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="panel panel-wide">
    <div class="panel-head"><h2>Latest Lost &amp; Found posts</h2><a href="items.php">View all</a></div>
    <?php if (!$recent): ?>
      <p class="panel-empty">No posts yet. Lost or found items will be listed here.</p>
    <?php endif; ?>
    <ul class="rows">
      <?php foreach ($recent as $row): ?>
        <li>
          <span class="badge <?= $row['kind'] === 'lost' ? 'badge-warn' : 'badge-ok' ?>"><?= e($row['kind']) ?></span>
          <span class="row-main"><strong><?= e($row['title']) ?></strong><small>Posted by <?= e($row['posted_by']) ?>, <?= e(date('d M', strtotime($row['created_at']))) ?></small></span>
          <span class="pill <?= $row['status'] === 'open' ? 'pill-open' : 'pill-ok' ?>"><?= e($row['status']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php';
