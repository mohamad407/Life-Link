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
  <div class="hero-grid">
    <div class="hero-copy">
      <span class="eyebrow">Built for campus communities</span>
      <h1>Find blood fast. Get your belongings back.</h1>
      <p>LifeLink Campus connects students who need blood with registered donors, and gives the campus a shared Lost &amp; Found board.</p>
      <div class="actions">
        <?php if ($currentUser): ?>
          <a href="dashboard.php" class="btn btn-primary btn-lg">Go to dashboard</a>
          <a href="requests.php" class="btn btn-outline btn-lg">View blood requests</a>
        <?php else: ?>
          <a href="register.php" class="btn btn-primary btn-lg">Create an account</a>
          <a href="login.php" class="btn btn-outline btn-lg">Log in</a>
        <?php endif; ?>
      </div>
      <div class="trust">
        <span>Free for students</span>
        <span>Contact shared only with consent</span>
        <span>Photos for every item</span>
      </div>
    </div>

    <aside class="stat-panel" aria-label="Live campus activity">
      <h2>Right now on campus</h2>
      <div class="stat-list">
        <div class="stat-row">
          <span>Open blood requests</span>
          <strong><?= (int) $counts['requests'] ?></strong>
        </div>
        <div class="stat-row">
          <span>Donors available to help</span>
          <strong><?= (int) $counts['donors'] ?></strong>
        </div>
        <div class="stat-row">
          <span>Items still unclaimed</span>
          <strong><?= (int) $counts['items'] ?></strong>
        </div>
      </div>
    </aside>
  </div>
</section>

<div class="section-head">
  <h2>What you can do</h2>
  <p>Three tools, one account.</p>
</div>
<section class="grid-3">
  <article class="card">
    <span class="card-step">01</span>
    <h3>Request blood</h3>
    <p class="muted">Post the blood group, hospital, and city. Matching donors see it and can accept.</p>
  </article>
  <article class="card">
    <span class="card-step">02</span>
    <h3>Register as a donor</h3>
    <p class="muted">Set your blood group and city, and switch your availability on or off whenever you like.</p>
  </article>
  <article class="card">
    <span class="card-step">03</span>
    <h3>Lost &amp; Found</h3>
    <p class="muted">Post an item with a photo, search the board by category or place, and mark it returned.</p>
  </article>
</section>

<div class="section-head">
  <h2>How it works</h2>
  <p>Three steps from sign-up to help.</p>
</div>
<section class="grid-3">
  <article class="card">
    <span class="card-step">1</span>
    <h3>Create an account</h3>
    <p class="muted">Register with your email. Your details stay on the campus system.</p>
  </article>
  <article class="card">
    <span class="card-step">2</span>
    <h3>Post or respond</h3>
    <p class="muted">Ask for blood or offer to donate, or report a lost or found item.</p>
  </article>
  <article class="card">
    <span class="card-step">3</span>
    <h3>Close the loop</h3>
    <p class="muted">Mark requests and items as complete so everyone sees the current status.</p>
  </article>
</section>

<section class="cta-band">
  <div>
    <h2>Ready to help someone today?</h2>
    <p>Create a free account in under a minute.</p>
  </div>
  <?php if ($currentUser): ?>
    <a href="dashboard.php" class="btn btn-primary btn-lg">Open dashboard</a>
  <?php else: ?>
    <a href="register.php" class="btn btn-primary btn-lg">Create an account</a>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php';
