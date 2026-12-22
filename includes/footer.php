</main>
<footer class="site-footer">
  <div class="container footer-inner">
    <span>Verify donors through a hospital before relying on them. Emergency listings are community-shared, not medical advice.</span>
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
