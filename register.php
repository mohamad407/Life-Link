<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) {
    redirect('dashboard.php');
}
$pageTitle = 'Create account';
$useFirebase = true;
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <aside class="auth-side">
    <h2>One account. Ask for blood, or give it.</h2>
    <p>Register once, then set up a donor profile so people on campus can reach you.</p>
    <svg class="ecg" viewBox="0 0 600 80" aria-hidden="true"><path pathLength="1" d="M0 45H180l18-12 16 12h22l14-38 20 66 16-28h40l20-18 24 18H600"/></svg>
  </aside>

  <div class="auth-card">
    <h1>Create your account</h1>
    <div class="alert" id="authMsg" role="alert" hidden></div>

    <button class="btn btn-google btn-block" type="button" id="googleBtn"><img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="" width="18" height="18">Continue with Google</button>
    <p class="divider">or use your email</p>

    <form id="registerForm" novalidate>
      <label for="name">Full name</label>
      <input id="name" maxlength="80" autocomplete="name" required>

      <label for="email">Email</label>
      <input id="email" type="email" maxlength="190" autocomplete="email" required>

      <label for="password">Password</label>
      <div class="input-wrap">
        <input id="password" type="password" maxlength="72" autocomplete="new-password" data-strength="pwMeter" required>
        <button type="button" class="toggle-pw" data-toggle-pw="password" aria-label="Show password" aria-pressed="false">Show</button>
      </div>
      <div class="strength" id="pwMeter" data-level="0">
        <div class="strength-bars" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        <p class="strength-text">Use 8 or more characters, with a letter and a number.</p>
      </div>

      <label for="confirm">Confirm password</label>
      <input id="confirm" type="password" maxlength="72" autocomplete="new-password" required>

      <button class="btn btn-primary btn-block" type="submit">Create account</button>
    </form>
    <p class="auth-foot">Already registered? <a href="login.php">Log in</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
