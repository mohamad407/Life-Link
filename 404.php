<?php
require_once __DIR__ . '/includes/init.php';
http_response_code(404);
$pageTitle = 'Page not found';
// The missing address may be several folders deep, so links and styles are resolved from the site root
$baseHref = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
require __DIR__ . '/includes/header.php';
?>
<section class="status-page">
  <p class="status-code">404</p>
  <svg class="ecg" viewBox="0 0 600 80" aria-hidden="true"><path pathLength="1" d="M0 45H180l18-12 16 12h22l14-38 20 66 16-28h40l20-18 24 18H600"/></svg>
  <h1>Page not found</h1>
  <p class="muted">The page you asked for does not exist or has been moved.</p>
  <div class="actions">
    <a class="btn btn-primary" href="index.php">Go to home</a>
    <a class="btn btn-outline" href="donors.php">Find a donor</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
