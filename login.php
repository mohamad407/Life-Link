<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) {
    redirect('dashboard.php');
}
$pageTitle = 'Log in';
$useFirebase = true;
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <aside class="auth-side">
    <h2>Someone nearby may need your blood group today.</h2>
    <p>Log in to reply to messages, accept requests and update your donor profile.</p>
    <svg class="ecg" viewBox="0 0 600 80" aria-hidden="true"><path pathLength="1" d="M0 45H180l18-12 16 12h22l14-38 20 66 16-28h40l20-18 24 18H600"/></svg>
  </aside>

  <div class="auth-card">
    <h1>Log in</h1>
    <div class="alert" id="authMsg" role="alert" hidden></div>

    <button class="btn btn-google btn-block" type="button" id="googleBtn"><img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="" width="18" height="18">Continue with Google</button>
    <p class="divider">or use your email</p>

    <form id="loginForm" novalidate>
      <label for="email">Email</label>
      <input id="email" type="email" autocomplete="email" required>

      <label for="password">Password</label>
      <div class="input-wrap">
        <input id="password" type="password" autocomplete="current-password" required>
        <button type="button" class="toggle-pw" data-toggle-pw="password" aria-label="Show password" aria-pressed="false">Show</button>
      </div>
      <button class="link-btn" type="button" id="resetBtn">Reset my password</button>

      <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>
    <p class="auth-foot">New here? <a href="register.php">Create an account</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
