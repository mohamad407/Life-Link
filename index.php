<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero reveal">
  <div class="hero-copy">
    <span class="eyebrow">Campus community</span>
    <h1>Find blood in an emergency. Recover what you lost on campus.</h1>
    <p>A student tool for urgent blood requests, donor sign-up, and a Lost &amp; Found board.</p>
    <div class="actions">
      <?php if ($currentUser): ?>
        <a href="dashboard.php" class="btn btn-primary btn-lg">Go to dashboard</a>
      <?php else: ?>
        <a href="register.php" class="btn btn-primary btn-lg">Create an account</a>
        <a href="login.php" class="btn btn-outline btn-lg">Log in</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="scene" aria-hidden="true">
    <div class="cube">
      <span class="face f1">+</span>
      <span class="face f2">♥</span>
      <span class="face f3">✓</span>
      <span class="face f4">!</span>
      <span class="face f5">⌕</span>
      <span class="face f6">↺</span>
    </div>
  </div>
</section>

<section class="grid-3">
  <div class="reveal">
    <article class="card" data-tilt>
      <h3>Blood requests</h3>
      <p class="muted">Post an urgent request. Matching donors can accept it, and contact details are shared only with consent.</p>
    </article>
  </div>
  <div class="reveal">
    <article class="card" data-tilt>
      <h3>Donor registry</h3>
      <p class="muted">Register your blood group and city, toggle your availability, and search donors.</p>
    </article>
  </div>
  <div class="reveal">
    <article class="card" data-tilt>
      <h3>Lost &amp; Found</h3>
      <p class="muted">Post lost or found items with a photo, search and filter the board, and mark items returned.</p>
    </article>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
