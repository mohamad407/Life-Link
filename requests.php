<?php
require_once __DIR__ . '/includes/init.php';
$user = require_login();
$pageTitle = 'Blood requests';
require_once __DIR__ . '/includes/location.php';
ensure_schema();
$errors = [];
$old = ['blood_group' => 'O+', 'city' => '', 'hospital' => '', 'contact' => '', 'urgency' => 'high'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_back('requests.php');
    $old = [
        'blood_group' => input('blood_group'),
        'city'        => input('city'),
        'hospital'    => input('hospital'),
        'contact'     => input('contact'),
        'urgency'     => input('urgency'),
    ];

    if (!in_array($old['blood_group'], BLOOD_GROUPS, true)) $errors['blood_group'] = 'Choose a valid blood group.';
    if (!text_length_ok($old['city'], 2, 60)) $errors['city'] = 'Enter a city (2 to 60 characters).';
    if (!text_length_ok($old['hospital'], 3, 120)) $errors['hospital'] = 'Enter the hospital name (3 to 120 characters).';
    if (!text_length_ok($old['contact'], 10, 120)) $errors['contact'] = 'Enter a phone number or contact (10 to 120 characters).';
    if (!in_array($old['urgency'], URGENCY_LEVELS, true)) $errors['urgency'] = 'Choose an urgency level.';

    if (!$errors) {
        try {
            $coords = clean_coords($_POST['lat'] ?? null, $_POST['lng'] ?? null); // optional
            db()->prepare(
                'INSERT INTO blood_requests (user_id, blood_group, city, hospital, contact, urgency, lat, lng)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$user['id'], $old['blood_group'], $old['city'], $old['hospital'], $old['contact'], $old['urgency'], $coords[0] ?? null, $coords[1] ?? null]);
            $newId = (int) db()->lastInsertId();
            flash('success', 'Request posted. Keep your phone nearby. You can message these donors now.');
            redirect('donors.php?' . http_build_query(['request' => $newId, 'blood_group' => $old['blood_group'], 'city' => $old['city']]));
        } catch (PDOException $ex) {
            log_error($ex);
            $errors['form'] = 'Could not post the request. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Blood requests</h1>
<p class="muted">Post an urgent need, or accept a request if your registered blood group matches.</p>

<?php if (!empty($errors['form'])): ?>
  <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<div class="two-col">
  <section class="card">
    <h2>Post a request</h2>
    <form method="post" action="requests.php" novalidate data-validate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <label for="blood_group">Blood group needed</label>
      <select id="blood_group" name="blood_group">
        <?php foreach (BLOOD_GROUPS as $bg): ?>
          <option value="<?= e($bg) ?>" <?= $old['blood_group'] === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'blood_group') ?>

      <label for="city">City</label>
      <input id="city" name="city" maxlength="60" value="<?= e($old['city']) ?>" data-rules="required|min:2|max:60" aria-describedby="err-city">
      <?= field_error($errors, 'city') ?>

      <label for="hospital">Hospital</label>
      <input id="hospital" name="hospital" maxlength="120" value="<?= e($old['hospital']) ?>" data-rules="required|min:3|max:120" aria-describedby="err-hospital">
      <?= field_error($errors, 'hospital') ?>

      <label for="contact">Contact number or details</label>
      <input id="contact" name="contact" maxlength="120" value="<?= e($old['contact']) ?>" data-rules="required|min:10|max:120" aria-describedby="err-contact">
      <?= field_error($errors, 'contact') ?>

      <input type="hidden" name="lat" id="reqLat">
      <input type="hidden" name="lng" id="reqLng">
      <button class="btn btn-outline btn-block" type="button" id="reqLocate">Use my location</button>
      <p class="hint" id="reqLocStatus" role="status">Optional. Use it only if you are at or near the hospital.</p>

      <label for="urgency">Urgency</label>
      <select id="urgency" name="urgency">
        <option value="critical" <?= $old['urgency'] === 'critical' ? 'selected' : '' ?>>Critical (within hours)</option>
        <option value="high" <?= $old['urgency'] === 'high' ? 'selected' : '' ?>>High (within a day)</option>
        <option value="normal" <?= $old['urgency'] === 'normal' ? 'selected' : '' ?>>Normal</option>
      </select>
      <?= field_error($errors, 'urgency') ?>

      <button class="btn btn-primary btn-block" type="submit">Post request</button>
    </form>
  </section>

  <section class="card">
    <h2>Browse requests</h2>
    <form id="reqFilter" class="filters" role="search">
      <label class="visually-hidden" for="rScope">Show</label>
      <select id="rScope" name="scope">
        <option value="open">Open requests from others</option>
        <option value="mine">My requests</option>
        <option value="accepted">Requests I accepted</option>
      </select>
      <label class="visually-hidden" for="rBloodGroup">Blood group</label>
      <select id="rBloodGroup" name="blood_group">
        <option value="">All groups</option>
        <?php foreach (BLOOD_GROUPS as $bg): ?>
          <option value="<?= e($bg) ?>"><?= e($bg) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="visually-hidden" for="rCity">City</label>
      <input id="rCity" name="city" maxlength="60" placeholder="City">
    </form>
    <div class="alert" id="reqMsg" hidden></div>
    <p class="muted" id="reqEmpty" hidden>No requests match these filters.</p>
    <ul class="list" id="reqList" aria-live="polite"></ul>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php';
