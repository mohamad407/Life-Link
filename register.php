<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) {
    redirect('dashboard.php');
}

$pageTitle = 'Create account';
$errors = [];
$old = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_back('register.php');

    $name = input('name');
    $email = strtolower(input('email'));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    $old = ['name' => $name, 'email' => $email];

    if (!preg_match('/^[\p{L}][\p{L} .\'-]{1,78}[\p{L}]$/u', $name)) {
        $errors['name'] = 'Enter your name: letters only, 3 to 80 characters.';
    }
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors['confirm'] = 'Passwords do not match.';
    }

    if (!$errors) {
        try {
            db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
                ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'student']);
            flash('success', 'Account created. Please log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors['email'] = 'This email is already registered.';
            } else {
                log_error($ex);
                $errors['form'] = 'Registration failed. Please try again.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <aside class="auth-side">
    <p class="auth-kicker">Student accounts</p>
    <h2>Help your campus, one request at a time.</h2>
    <p>Create a free account to request blood, register as a donor, or report a lost item.</p>
    <ul class="auth-points">
      <li>Request blood and see matching donors</li>
      <li>Post lost or found items with a photo</li>
      <li>Share your contact details only when you choose</li>
    </ul>
    <p class="auth-side-note">Admin accounts are created by the system administrator, not from this form.</p>
  </aside>

  <div class="auth-panel">
    <div class="auth-card">
      <h1>Create your account</h1>
      <p class="lead">It takes less than a minute.</p>

      <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="post" action="register.php" novalidate data-validate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="name">Full name</label>
        <input id="name" name="name" maxlength="80" autocomplete="name" value="<?= e($old['name']) ?>"
               data-rules="required|min:3|max:80" aria-describedby="err-name">
        <?= field_error($errors, 'name') ?>

        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>"
               data-rules="required|email|max:190" aria-describedby="err-email">
        <?= field_error($errors, 'email') ?>

        <label for="password">Password</label>
        <div class="input-wrap">
          <input id="password" name="password" type="password" maxlength="72" autocomplete="new-password"
                 data-rules="required|min:8" data-strength="pwMeter" aria-describedby="err-password pwMeter">
          <button type="button" class="toggle-pw" data-toggle-pw="password" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
        <div class="strength" id="pwMeter" data-level="0">
          <div class="strength-bars" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
          <p class="strength-text">Use 8 or more characters, with a letter and a number.</p>
        </div>
        <?= field_error($errors, 'password') ?>

        <label for="confirm">Confirm password</label>
        <div class="input-wrap">
          <input id="confirm" name="confirm" type="password" maxlength="72" autocomplete="new-password"
                 data-rules="required|match:#password" aria-describedby="err-confirm">
          <button type="button" class="toggle-pw" data-toggle-pw="confirm" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
        <?= field_error($errors, 'confirm') ?>

        <button class="btn btn-primary btn-block" type="submit">Create account</button>
      </form>

      <p class="auth-foot">Already registered? <a href="login.php">Log in</a></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
