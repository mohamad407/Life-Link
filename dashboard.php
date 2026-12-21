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

require __DIR__ . '/includes/header.php';
?>
<?php if (is_admin($user)): ?>
  <h1>Admin dashboard</h1>
  <p class="muted">System overview and moderation. Signed in as <?= e($user['name']) ?>.</p>

  <section class="stats">
    <div class="card stat"><span class="stat-value"><?= (int) $stats['users_total'] ?></span><span>Total users</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['students'] ?></span><span>Students</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['open_items'] ?></span><span>Open items</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['resolved_items'] ?></span><span>Resolved items</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['open_requests'] ?></span><span>Open blood requests</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['available_donors'] ?></span><span>Available donors</span></div>
  </section>

  <div class="row">
    <a class="btn btn-primary" href="manage_users.php">Manage users</a>
    <a class="btn btn-outline" href="items.php">Moderate Lost &amp; Found</a>
    <a class="btn btn-outline" href="requests.php">Review blood requests</a>
  </div>

  <h2 class="section-title">Latest Lost &amp; Found posts</h2>
  <?php if (!$recent): ?>
    <p class="muted">No posts yet.</p>
  <?php endif; ?>
  <ul class="list">
    <?php foreach ($recent as $row): ?>
      <li class="card result">
        <span class="badge <?= $row['kind'] === 'lost' ? 'badge-warn' : 'badge-ok' ?>"><?= e($row['kind']) ?></span>
        <span><?= e($row['title']) ?> <span class="muted">by <?= e($row['posted_by']) ?></span></span>
        <span class="pill <?= $row['status'] === 'open' ? 'pill-open' : 'pill-ok' ?>"><?= e($row['status']) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>

<?php else: ?>
  <h1>Welcome, <?= e($user['name']) ?></h1>
  <p class="muted">Your student dashboard: post items, manage your donor profile, and help with blood requests.</p>

  <section class="stats">
    <div class="card stat"><span class="stat-value"><?= (int) $stats['my_items'] ?></span><span>My Lost &amp; Found posts</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['open_items'] ?></span><span>Open items on board</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['my_requests'] ?></span><span>My blood requests</span></div>
    <div class="card stat"><span class="stat-value"><?= (int) $stats['open_requests'] ?></span><span>Open blood requests</span></div>
    <div class="card stat">
      <span class="stat-value"><?= $stats['donor_available'] === null ? '—' : ((int) $stats['donor_available'] ? 'On' : 'Off') ?></span>
      <span>Donor availability</span>
    </div>
  </section>

  <div class="row">
    <a class="btn btn-primary" href="items.php">Lost &amp; Found</a>
    <a class="btn btn-outline" href="donors.php">Donor profile</a>
    <a class="btn btn-outline" href="requests.php">Blood requests</a>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
