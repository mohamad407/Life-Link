<?php
require_once __DIR__ . '/includes/init.php';
$user = require_login();
$pageTitle = 'Donors';
require_once __DIR__ . '/includes/location.php';
ensure_schema();
$errors = [];

$stmt = db()->prepare('SELECT * FROM donors WHERE user_id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$donor = $stmt->fetch() ?: null;

$form = [
    'blood_group' => $donor['blood_group'] ?? 'O+',
    'city'        => $donor['city'] ?? '',
    'phone'       => $donor['phone'] ?? '',
    'consent'     => $donor ? (bool) $donor['consent_contact'] : false,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_back('donors.php');
    $form = [
        'blood_group' => input('blood_group'),
        'city'        => input('city'),
        'phone'       => input('phone'),
        'consent'     => isset($_POST['consent']),
    ];

    if (!in_array($form['blood_group'], BLOOD_GROUPS, true)) {
        $errors['blood_group'] = 'Choose a valid blood group.';
    }
    if (!text_length_ok($form['city'], 2, 60)) {
        $errors['city'] = 'Enter your city (2 to 60 characters).';
    }
    if ($form['phone'] !== '' && !preg_match('/^\+?\d{10,15}$/', $form['phone'])) {
        $errors['phone'] = 'Use 10 to 15 digits, optionally starting with +.';
    }
    if ($form['consent'] && $form['phone'] === '') {
        $errors['consent'] = 'Add a phone number to share contact details.';
    }

    if (!$errors) {
        try {
            // Insert or update in one atomic statement, safe under concurrent requests
            db()->prepare(
                'INSERT INTO donors (user_id, blood_group, city, phone, consent_contact)
                 VALUES (:uid, :bg, :city, :phone, :consent)
                 ON DUPLICATE KEY UPDATE
                   blood_group = VALUES(blood_group), city = VALUES(city),
                   phone = VALUES(phone), consent_contact = VALUES(consent_contact)'
            )->execute([
                ':uid' => $user['id'],
                ':bg' => $form['blood_group'],
                ':city' => $form['city'],
                ':phone' => $form['phone'] !== '' ? $form['phone'] : null,
                ':consent' => $form['consent'] ? 1 : 0,
            ]);
            flash('success', 'Donor profile saved.');
            redirect('donors.php');
        } catch (PDOException $ex) {
            log_error($ex);
            $errors['form'] = 'Could not save your profile. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Donors</h1>
<p class="muted">Find someone with the group you need and send them a message.</p>

<?php if (!empty($errors['form'])): ?>
  <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<div class="donor-layout">
  <section>
    <form id="directoryFilter" class="filters" role="search">
      <label class="visually-hidden" for="sBloodGroup">Blood group</label>
      <select id="sBloodGroup" name="blood_group">
        <option value="">All blood groups</option>
        <?php foreach (BLOOD_GROUPS as $bg): ?>
          <option value="<?= e($bg) ?>" <?= query_str('blood_group') === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="visually-hidden" for="sCity">City</label>
      <input id="sCity" name="city" maxlength="60" placeholder="City" value="<?= e(query_str('city')) ?>">
    </form>
    <button class="btn btn-outline" type="button" id="nearMe">Show donors near me</button>
    <div class="alert" id="searchMsg" hidden></div>
    <ul class="donor-grid" id="donorResults" aria-live="polite"></ul>
  </section>

  <aside>
    <?php if ($donor): $hasArea = $donor['lat'] !== null; ?>
      <section class="card">
        <h2>Your area</h2>
        <p class="muted"><?= $hasArea
            ? 'Saved. People see only the approximate distance to you.'
            : 'Save it so people nearby can find you first. Do this from home or hostel.' ?></p>
        <div class="row">
          <button class="btn btn-primary" type="button" id="saveArea"><?= $hasArea ? 'Update my area' : 'Save my area' ?></button>
          <?php if ($hasArea): ?><button class="btn btn-ghost danger" type="button" id="removeArea">Remove</button><?php endif; ?>
        </div>
        <div class="alert" id="areaMsg" role="status" hidden></div>
      </section>
    <?php endif; ?>
  <section class="card">
    <h2><?= $donor ? 'Update your profile' : 'Register as a donor' ?></h2>
    <form method="post" action="donors.php" novalidate data-validate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <label for="blood_group">Blood group</label>
      <select id="blood_group" name="blood_group">
        <?php foreach (BLOOD_GROUPS as $bg): ?>
          <option value="<?= e($bg) ?>" <?= $form['blood_group'] === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'blood_group') ?>

      <label for="city">City</label>
      <input id="city" name="city" maxlength="60" value="<?= e($form['city']) ?>"
             data-rules="required|min:2|max:60" aria-describedby="err-city">
      <?= field_error($errors, 'city') ?>

      <label for="phone">Phone (optional)</label>
      <input id="phone" name="phone" inputmode="tel" maxlength="16" placeholder="+91XXXXXXXXXX"
             value="<?= e($form['phone']) ?>" data-rules="phone" aria-describedby="err-phone">
      <?= field_error($errors, 'phone') ?>

      <label class="check" for="consent">
        <input id="consent" name="consent" type="checkbox" <?= $form['consent'] ? 'checked' : '' ?>>
        Share my phone number with requesters whose request I accept.
      </label>
      <?= field_error($errors, 'consent') ?>

      <p class="hint">While you are available, logged-in users see your name, blood group and city.</p>

      <button class="btn btn-primary btn-block" type="submit"><?= $donor ? 'Update profile' : 'Register' ?></button>
    </form>
  </section>

  <section class="card">
    <h2>Availability</h2>
    <?php if (!$donor): ?>
      <p class="muted">Register your profile first to become visible to requesters.</p>
    <?php else: ?>
      <p id="availText"><?= $donor['is_available'] ? 'You are visible to requesters.' : 'You are hidden from search.' ?></p>
      <button class="btn btn-outline" id="availBtn" type="button"
              data-available="<?= $donor['is_available'] ? '1' : '0' ?>">
        <?= $donor['is_available'] ? 'Mark unavailable' : 'Mark available' ?>
      </button>
    <?php endif; ?>
    <div class="alert" id="donorMsg" hidden></div>
  </section>
  </aside>
</div>
<?php require __DIR__ . '/includes/footer.php';
