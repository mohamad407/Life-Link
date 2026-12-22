</main>
<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <a href="index.php" class="brand"><span class="brand-mark" aria-hidden="true"></span> LifeLink Campus</a>
      <p>Connecting people who need blood with donors on campus, and returning lost belongings to their owners.</p>
    </div>
    <nav aria-label="Blood donation">
      <h2>Blood donation</h2>
      <a href="donors.php">Find a donor</a>
      <a href="requests.php">Blood requests</a>
      <a href="messages.php">Messages</a>
    </nav>
    <nav aria-label="Campus">
      <h2>Campus</h2>
      <a href="items.php">Lost &amp; Found</a>
      <?php if (current_user()): ?>
        <a href="dashboard.php">Dashboard</a>
      <?php else: ?>
        <a href="login.php">Log in</a>
        <a href="register.php">Create an account</a>
      <?php endif; ?>
    </nav>
    <div class="footer-alert">
      <h2>Medical emergency?</h2>
      <p>Call an ambulance first. In India the number is <a href="tel:108">108</a>.</p>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; <?= date('Y') ?> LifeLink Campus</span>
    <span>Verify donors through a hospital. Listings are community-shared, not medical advice.</span>
  </div>
</footer>
<script src="assets/js/vendor/jquery-3.7.1.min.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/effects.js"></script>
<script src="assets/js/auth.js"></script>
<?php if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'messages.php'): ?>
<script src="assets/js/chat.js"></script>
<?php endif; ?>
<?php if (!empty($useFirebase)): ?>
<?= firebase_config_tag() ?>
<script type="module" src="assets/js/firebase-auth.js"></script>
<?php endif; ?>
</body>
</html>
