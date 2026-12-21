<?php
// Expects $pageTitle to be set by the page before this file is included.
$currentUser = current_user();
$pageTitle = $pageTitle ?? 'LifeLink Campus';
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
function nav_current(string $page, string $current): string
{
    return $page === $current ? ' aria-current="page"' : '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="description" content="LifeLink Campus: blood donor finder and campus Lost &amp; Found.">
  <meta name="theme-color" content="#e63946">
  <title><?= e($pageTitle) ?> · LifeLink Campus</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="bg-orbs" aria-hidden="true"><span></span><span></span><span></span></div>

<header class="site-header">
  <div class="container nav">
    <a href="index.php" class="brand"><span class="brand-mark" aria-hidden="true">+</span> LifeLink Campus</a>
    <button class="nav-toggle" type="button" id="navToggle" aria-controls="siteNav" aria-expanded="false" aria-label="Toggle menu">☰</button>
    <nav class="site-nav" id="siteNav" aria-label="Main">
      <?php if ($currentUser): ?>
        <a href="dashboard.php"<?= nav_current('dashboard.php', $currentPage) ?>>Dashboard</a>
        <a href="items.php"<?= nav_current('items.php', $currentPage) ?>>Lost &amp; Found</a>
        <a href="donors.php"<?= nav_current('donors.php', $currentPage) ?>>Donors</a>
        <a href="requests.php"<?= nav_current('requests.php', $currentPage) ?>>Blood requests</a>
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
