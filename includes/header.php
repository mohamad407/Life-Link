<?php
// Expects $pageTitle to be set by the page before this file is included.
$currentUser = current_user();
$pageTitle = $pageTitle ?? 'LifeLink Campus';
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
function nav_current(string $page, string $current): string
{
    return $page === $current ? ' aria-current="page"' : '';
}
$unread = 0;
if ($currentUser) {
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND read_at IS NULL');
        $stmt->execute([$currentUser['id']]);
        $unread = (int) $stmt->fetchColumn();
    } catch (PDOException $ex) {
        log_error($ex); // database/update.sql not run yet
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
<?php if (!empty($baseHref)): ?>
  <base href="<?= e($baseHref) ?>">
<?php endif; ?>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="description" content="LifeLink Campus: blood donor finder and campus Lost &amp; Found.">
  <meta name="theme-color" content="#4a0d24">
  <title><?= e($pageTitle) ?> · LifeLink Campus</title>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,750&family=Figtree:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="loader" id="loader" aria-hidden="true"><div class="loader-ring"><span></span></div></div>
<header class="site-header">
  <div class="container nav">
    <a href="index.php" class="brand"><span class="brand-mark" aria-hidden="true"></span> LifeLink Campus</a>
    <button class="nav-toggle" type="button" id="navToggle" aria-controls="siteNav" aria-expanded="false" aria-label="Toggle menu">☰</button>
    <nav class="site-nav" id="siteNav" aria-label="Main">
      <?php if ($currentUser): ?>
        <a href="dashboard.php"<?= nav_current('dashboard.php', $currentPage) ?>>Dashboard</a>
        <a href="items.php"<?= nav_current('items.php', $currentPage) ?>>Lost &amp; Found</a>
        <a href="donors.php"<?= nav_current('donors.php', $currentPage) ?>>Donors</a>
        <a href="requests.php"<?= nav_current('requests.php', $currentPage) ?>>Blood requests</a>
        <a href="messages.php"<?= nav_current('messages.php', $currentPage) ?>>Messages<?php if ($unread): ?> <span class="count"><?= $unread ?></span><?php endif; ?></a>
        <?php if (is_admin($currentUser)): ?>
          <a href="manage_users.php"<?= nav_current('manage_users.php', $currentPage) ?>>Manage users</a>
        <?php endif; ?>
        <form method="post" action="logout.php" class="inline-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-ghost" type="submit">Log out</button>
        </form>
      <?php else: ?>
        <a href="login.php"<?= nav_current('login.php', $currentPage) ?>>Log in</a>
        <a href="register.php" class="btn btn-primary">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="container">
<?php foreach (take_flashes() as $flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
    <?= e($flash['text']) ?>
  </div>
<?php endforeach; ?>
