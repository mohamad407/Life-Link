<?php
require_once __DIR__ . '/includes/init.php';
$admin = require_role('admin');
$pageTitle = 'Manage users';
$reauthed = admin_reauth_active();

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_back('manage_users.php');
    $action = input('action');

    // Step 1: confirm the admin password once. Valid for 10 minutes.
    if ($action === 'reauth') {
        if (!rate_limit_allowed('reauth:' . client_ip(), 5, 900)) {
            flash('error', 'Too many password attempts. Please wait 15 minutes.');
        } elseif (verify_current_password($admin, (string) ($_POST['password'] ?? ''))) {
            $_SESSION['reauth_until'] = time() + ADMIN_REAUTH_SECONDS;
            audit((int) $admin['id'], 'reauth_ok', null);
            flash('success', 'Identity confirmed for 10 minutes.');
        } else {
            audit((int) $admin['id'], 'reauth_failed', null);
            flash('error', 'Password is incorrect.');
        }
        redirect('manage_users.php');
    }

    // Step 2: every change needs a recent confirmation
    if (!$reauthed) {
        flash('error', 'Confirm your password first to make changes.');
        redirect('manage_users.php');
    }

    $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$targetId) {
        flash('error', 'Invalid user.');
        redirect('manage_users.php');
    }
    if ((int) $targetId === (int) $admin['id']) {
        flash('error', 'You cannot change your own account here.');
        redirect('manage_users.php');
    }

    try {
        $db = db();
        if ($action === 'role') {
            $role = input('role');
            if (!in_array($role, ROLES, true)) {
                flash('error', 'Invalid role.');
            } else {
                $db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $targetId]);
                audit((int) $admin['id'], 'role_' . $role, (int) $targetId);
                flash('success', 'Role updated.');
            }
        } elseif ($action === 'toggle') {
            $db->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$targetId]);
            audit((int) $admin['id'], 'toggle_active', (int) $targetId);
            flash('success', 'Account status updated.');
        } elseif ($action === 'delete') {
            $db->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
            audit((int) $admin['id'], 'delete_user', (int) $targetId);
            flash('success', 'User and their posts were deleted.');
        } else {
            flash('error', 'Unknown action.');
        }
    } catch (PDOException $ex) {
        log_error($ex);
        flash('error', 'That change could not be saved. Please try again.');
    }
    redirect('manage_users.php');
}

// ---------- Search, filter, paginate ----------
$q = query_str('q');
$roleFilter = query_str('role');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(name LIKE :q OR email LIKE :q2)';
    $params[':q'] = '%' . escape_like($q) . '%';
    $params[':q2'] = $params[':q'];
}
if (in_array($roleFilter, ROLES, true)) {
    $where[] = 'role = :role';
    $params[':role'] = $roleFilter;
}
$sql = 'SELECT id, name, email, role, is_active, created_at FROM users WHERE ' . implode(' AND ', $where)
    . ' ORDER BY created_at DESC, id DESC LIMIT ' . (($perPage + 1)) . ' OFFSET ' . (($page - 1) * $perPage);
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$hasMore = count($rows) > $perPage;
$rows = array_slice($rows, 0, $perPage);
$keep = http_build_query(array_filter(['q' => $q, 'role' => $roleFilter]));

require __DIR__ . '/includes/header.php';
?>
<h1>Manage users</h1>
<p class="muted">Change roles, disable accounts, or remove users. Changes need a recent password confirmation and are logged.</p>

<?php if (!$reauthed): ?>
  <section class="card glass-strong">
    <h2>Confirm your identity</h2>
    <p class="muted">Enter your admin password to unlock changes for 10 minutes.</p>
    <form method="post" action="manage_users.php" class="filters" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="reauth">
      <label class="visually-hidden" for="pw">Admin password</label>
      <input id="pw" name="password" type="password" autocomplete="current-password" maxlength="72" required>
      <button class="btn btn-primary" type="submit">Confirm</button>
    </form>
  </section>
<?php else: ?>
  <p class="pill pill-ok">Changes unlocked until <?= e(date('H:i', (int) $_SESSION['reauth_until'])) ?></p>
<?php endif; ?>

<form class="card filters" method="get" action="manage_users.php" role="search">
  <label class="visually-hidden" for="q">Search name or email</label>
  <input id="q" name="q" maxlength="80" placeholder="Search name or email" value="<?= e($q) ?>">
  <label class="visually-hidden" for="role">Role</label>
  <select id="role" name="role">
    <option value="">All roles</option>
    <?php foreach (ROLES as $r): ?>
      <option value="<?= e($r) ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= e($r) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-outline" type="submit">Apply</button>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
  </thead>
  <tbody>
  <?php if (!$rows): ?>
    <tr><td colspan="5" class="muted">No users match these filters.</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $row): $isSelf = (int) $row['id'] === (int) $admin['id']; ?>
    <tr>
      <td data-label="Name"><?= e($row['name']) ?></td>
      <td data-label="Email"><?= e($row['email']) ?></td>
      <td data-label="Role">
        <?php if ($isSelf): ?>
          <?= e($row['role']) ?>
        <?php else: ?>
          <form method="post" action="manage_users.php" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="role">
            <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
            <label class="visually-hidden" for="role-<?= (int) $row['id'] ?>">Role for <?= e($row['name']) ?></label>
            <select id="role-<?= (int) $row['id'] ?>" name="role" data-autosubmit>
              <?php foreach (ROLES as $r): ?>
                <option value="<?= e($r) ?>" <?= $row['role'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-outline" type="submit">Save</button></noscript>
          </form>
        <?php endif; ?>
      </td>
      <td data-label="Status">
        <span class="pill <?= (int) $row['is_active'] ? 'pill-ok' : 'pill-off' ?>"><?= (int) $row['is_active'] ? 'Active' : 'Disabled' ?></span>
      </td>
      <td data-label="Actions" class="actions-cell">
        <?php if (!$isSelf): ?>
          <form method="post" action="manage_users.php" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
            <button class="btn btn-outline" type="submit"><?= (int) $row['is_active'] ? 'Disable' : 'Enable' ?></button>
          </form>
          <form method="post" action="manage_users.php" class="inline-form" data-confirm="Delete this user and all their posts? This cannot be undone.">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
            <button class="btn btn-ghost danger" type="submit">Delete</button>
          </form>
        <?php else: ?>
          <span class="muted">Your account</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<div class="row pager">
  <?php if ($page > 1): ?>
    <a class="btn btn-outline" href="manage_users.php?<?= e($keep . ($keep ? '&' : '') . 'page=' . ($page - 1)) ?>">Previous</a>
  <?php else: ?>
    <span></span>
  <?php endif; ?>
  <span class="muted">Page <?= (int) $page ?></span>
  <?php if ($hasMore): ?>
    <a class="btn btn-outline" href="manage_users.php?<?= e($keep . ($keep ? '&' : '') . 'page=' . ($page + 1)) ?>">Next</a>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
