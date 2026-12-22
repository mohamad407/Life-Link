<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Home';

// Live figures from the database. Falls back to zero if the database is unavailable.
try {
    $counts = db()->query(
        'SELECT
           (SELECT COUNT(*) FROM blood_requests WHERE status = "open") AS requests,
           (SELECT COUNT(*) FROM donors WHERE is_available = 1)        AS donors,
           (SELECT COUNT(*) FROM items WHERE status = "open")          AS items'
    )->fetch();
} catch (Throwable $ex) {
    log_error($ex);
    $counts = ['requests' => 0, 'donors' => 0, 'items' => 0];
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hero-copy">
    <h1>When blood is needed, find a donor on campus.</h1>
    <p>See who is available, send them a message, and arrange the donation at the hospital.</p>
    <div class="actions">
      <?php if ($currentUser): ?>
        <a href="donors.php" class="btn btn-light btn-lg">Find a donor</a>
        <a href="requests.php" class="btn btn-line btn-lg">Post a request</a>
      <?php else: ?>
        <a href="register.php" class="btn btn-light btn-lg">Become a donor</a>
        <a href="login.php" class="btn btn-line btn-lg">Log in</a>
      <?php endif; ?>
    </div>
  </div>
  <svg class="ecg" viewBox="0 0 600 80" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M0 45H180l18-12 16 12h22l14-38 20 66 16-28h40l20-18 24 18H600"/></svg>
  <dl class="hero-stats">
    <div><dt>Open blood requests</dt><dd data-count="<?= (int) $counts['requests'] ?>"><?= (int) $counts['requests'] ?></dd></div>
    <div><dt>Donors available</dt><dd data-count="<?= (int) $counts['donors'] ?>"><?= (int) $counts['donors'] ?></dd></div>
    <div><dt>Unclaimed items</dt><dd data-count="<?= (int) $counts['items'] ?>"><?= (int) $counts['items'] ?></dd></div>
  </dl>
</section>

<section class="section">
  <h2>Which blood group do you need?</h2>
  <div class="groups">
    <?php foreach (BLOOD_GROUPS as $bg): ?>
      <a class="group" href="<?= $currentUser ? 'donors.php?blood_group=' . urlencode($bg) : 'login.php' ?>"><?= e($bg) ?></a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <h2>How a donation happens</h2>
  <ol class="steps">
    <li><h3>Ask</h3><p>Post the blood group, hospital and city, or search the donor list.</p></li>
    <li><h3>Connect</h3><p>Message an available donor here. Phone numbers stay private until a donor accepts your request.</p></li>
    <li><h3>Donate</h3><p>Meet at the hospital, where staff confirm the donor is fit to give blood.</p></li>
  </ol>
</section>

<section class="cta-band">
  <div>
    <h2>Lost something on campus?</h2>
    <p>Post it with a photo, or check what others have found.</p>
  </div>
  <a href="<?= $currentUser ? 'items.php' : 'register.php' ?>" class="btn btn-primary btn-lg">Open Lost &amp; Found</a>
</section>

<?php require __DIR__ . '/includes/footer.php';
