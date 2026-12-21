<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) {
    redirect('dashboard.php');
}

$pageTitle = 'Log in';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_back('login.php');

    $email = strtolower(input('email'));
    $password = (string) ($_POST['password'] ?? '');

    if (!rate_limit_allowed('login:' . client_ip(), 10, 900)) {
        $errors['form'] = 'Too many login attempts from your network. Please wait 15 minutes.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors['form'] = 'Enter your email and password.';
    } else {
        try {
            $stmt = db()->prepare(
                'SELECT id, password_hash, role, is_active, locked_until FROM users WHERE email = ? LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $errors['form'] = 'Too many failed attempts. Please wait 15 minutes and try again.';
            } elseif (!$user || !password_verify($password, $user['password_hash'])) {
                if ($user) {
                    // MySQL evaluates SET clauses left to right, so locked_until is set first
                    db()->prepare(
                        'UPDATE users SET
                           locked_until  = IF(failed_logins + 1 >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until),
                           failed_logins = IF(failed_logins + 1 >= 5, 0, failed_logins + 1)
                         WHERE id = ?'
                    )->execute([$user['id']]);
                }
                $errors['form'] = 'Invalid email or password.';
            } elseif (!(int) $user['is_active']) {
                $errors['form'] = 'This account has been disabled. Contact the administrator.';
            } else {
                db()->prepare('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?')
                    ->execute([$user['id']]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['ua'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
                $_SESSION['last_seen'] = time();
                flash('success', 'Welcome back!');
                redirect('dashboard.php');
            }
        } catch (PDOException $ex) {
            log_error($ex);
            $errors['form'] = 'Login is unavailable right now. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <aside class="auth-side">
    <p class="auth-kicker">Welcome back</p>
    <h2>Your campus community is waiting.</h2>
    <p>Log in to respond to requests, manage your posts, and keep your donor profile up to date.</p>
    <ul class="auth-points">
      <li>Accept blood requests that match your group</li>
      <li>Track the lost and found items you posted</li>
      <li>Turn your donor availability on or off</li>
    </ul>
    <p class="auth-side-note">Your password is never shared, and five failed attempts lock the account for 15 minutes.</p>
  </aside>

  <div class="auth-panel">
    <div class="auth-card">
      <h1>Log in</h1>
      <p class="lead">Use the email you registered with.</p>

      <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php" novalidate data-validate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="190" autocomplete="email"
               value="<?= e($email) ?>" data-rules="required|email" aria-describedby="err-email">
        <?= field_error([], 'email') ?>

        <label for="password">Password</label>
        <div class="input-wrap">
          <input id="password" name="password" type="password" maxlength="72" autocomplete="current-password"
                 data-rules="required" aria-describedby="err-password">
          <button type="button" class="toggle-pw" data-toggle-pw="password" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
        <?= field_error([], 'password') ?>

        <button class="btn btn-primary btn-block" type="submit">Log in</button>
      </form>

      <p class="auth-foot">New here? <a href="register.php">Create an account</a></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
