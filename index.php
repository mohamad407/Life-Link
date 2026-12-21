<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Find blood in an emergency. Recover what you lost on campus.</h1>
  <p>A student community tool for urgent blood requests, donor sign-up, and a Lost &amp; Found board.</p>
  <div class="actions">
    <?php if ($currentUser): ?>
      <a href="dashboard.php" class="btn btn-primary btn-lg">Go to dashboard</a>
    <?php else: ?>
      <a href="register.php" class="btn btn-primary btn-lg">Create an account</a>
      <a href="login.php" class="btn btn-outline btn-lg">Log in</a>
    <?php endif; ?>
  </div>
</section>

<section class="grid-3">
  <article class="card">
    <h3>Blood requests</h3>
    <p class="muted">Post an urgent request. Matching donors can accept it, and contact details are shared only with consent.</p>
  </article>
  <article class="card">
    <h3>Donor registry</h3>
    <p class="muted">Register your blood group and city, toggle your availability, and search donors.</p>
  </article>
  <article class="card">
    <h3>Lost &amp; Found</h3>
    <p class="muted">Post lost or found items with a photo, search and filter the board, and mark items returned.</p>
  </article>
</section>
<?php require __DIR__ . '/includes/footer.php';
