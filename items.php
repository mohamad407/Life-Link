<?php
require_once __DIR__ . '/includes/init.php';
$user = require_login();
$pageTitle = 'Lost & Found';
$errors = [];
$old = ['kind' => 'lost', 'category' => 'other', 'title' => '', 'location' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_back('items.php');
    $old = [
        'kind'        => input('kind'),
        'category'    => input('category'),
        'title'       => input('title'),
        'location'    => input('location'),
        'description' => input('description'),
    ];

    if (!in_array($old['kind'], ['lost', 'found'], true)) {
        $errors['kind'] = 'Choose lost or found.';
    }
    if (!in_array($old['category'], ITEM_CATEGORIES, true)) {
        $errors['category'] = 'Choose a category.';
    }
    if (!text_length_ok($old['title'], 3, 120)) {
        $errors['title'] = 'Title needs 3 to 120 characters.';
    }
    if (!text_length_ok($old['location'], 2, 120)) {
        $errors['location'] = 'Location needs 2 to 120 characters.';
    }
    if (!text_length_ok($old['description'], 0, 1000)) {
        $errors['description'] = 'Description can be up to 1000 characters.';
    }

    if (!$errors) {
        $imagePath = null;
        try {
            $imagePath = save_item_image($_FILES['image'] ?? null);
            db()->prepare(
                'INSERT INTO items (user_id, kind, title, description, category, location, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $user['id'], $old['kind'], $old['title'], $old['description'],
                $old['category'], $old['location'], $imagePath,
            ]);
            flash('success', 'Item posted to the board.');
            redirect('items.php');
        } catch (RuntimeException $ex) {
            $errors['image'] = $ex->getMessage();
        } catch (PDOException $ex) {
            log_error($ex);
            delete_item_image($imagePath); // remove the file if the row failed to save
            $errors['form'] = 'Could not save the item. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Lost &amp; Found</h1>
<p class="muted">Post what you lost or found, search the board, and mark items resolved when they are returned.</p>

<?php if (!empty($errors['form'])): ?>
  <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<section class="card">
  <h2>Post an item</h2>
  <form method="post" action="items.php" enctype="multipart/form-data" novalidate data-validate class="form-grid">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div>
      <label for="kind">Type</label>
      <select id="kind" name="kind">
        <option value="lost" <?= $old['kind'] === 'lost' ? 'selected' : '' ?>>I lost something</option>
        <option value="found" <?= $old['kind'] === 'found' ? 'selected' : '' ?>>I found something</option>
      </select>
      <?= field_error($errors, 'kind') ?>
    </div>

    <div>
      <label for="category">Category</label>
      <select id="category" name="category">
        <?php foreach (ITEM_CATEGORIES as $cat): ?>
          <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'category') ?>
    </div>

    <div class="span-2">
      <label for="title">Title</label>
      <input id="title" name="title" maxlength="120" value="<?= e($old['title']) ?>"
             data-rules="required|min:3|max:120" aria-describedby="err-title">
      <?= field_error($errors, 'title') ?>
    </div>

    <div class="span-2">
      <label for="location">Location on campus</label>
      <input id="location" name="location" maxlength="120" value="<?= e($old['location']) ?>"
             data-rules="required|min:2|max:120" aria-describedby="err-location">
      <?= field_error($errors, 'location') ?>
    </div>

    <div class="span-2">
      <label for="description">Description (optional)</label>
      <textarea id="description" name="description" rows="3" maxlength="1000"
                data-rules="max:1000" aria-describedby="err-description"><?= e($old['description']) ?></textarea>
      <?= field_error($errors, 'description') ?>
    </div>

    <div class="span-2">
      <label for="image">Photo (optional, JPG, PNG or WEBP, max 2 MB)</label>
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-image aria-describedby="err-image">
      <?= field_error($errors, 'image') ?>
    </div>

    <button class="btn btn-primary span-2" type="submit">Post item</button>
  </form>
</section>

<h2 class="section-title">Board</h2>
<form class="card filters" id="filterForm" role="search">
  <label class="visually-hidden" for="q">Search title or location</label>
  <input id="q" name="q" maxlength="80" placeholder="Search title or location">
  <label class="visually-hidden" for="fKind">Type</label>
  <select id="fKind" name="kind">
    <option value="">All types</option>
    <option value="lost">Lost</option>
    <option value="found">Found</option>
  </select>
  <label class="visually-hidden" for="fCategory">Category</label>
  <select id="fCategory" name="category">
    <option value="">All categories</option>
    <?php foreach (ITEM_CATEGORIES as $cat): ?>
      <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="visually-hidden" for="fStatus">Status</label>
  <select id="fStatus" name="status">
    <option value="open" selected>Open</option>
    <option value="resolved">Resolved</option>
    <option value="">All</option>
  </select>
  <label class="check"><input type="checkbox" name="mine" value="1"> Only mine</label>
</form>

<div class="alert" id="listMsg" hidden></div>
<p class="muted" id="loadingText" hidden>Loading…</p>
<p class="muted" id="emptyText" hidden>No items match these filters.</p>
<ul class="list" id="itemList" aria-live="polite"></ul>

<div class="row pager">
  <button class="btn btn-outline" id="prevBtn" type="button" disabled>Previous</button>
  <span class="muted" id="pageLabel">Page 1</span>
  <button class="btn btn-outline" id="nextBtn" type="button" disabled>Next</button>
</div>
<?php require __DIR__ . '/includes/footer.php';
