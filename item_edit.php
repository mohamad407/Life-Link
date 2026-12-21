<?php
require_once __DIR__ . '/includes/init.php';
$user = require_login();
$pageTitle = 'Edit item';
$errors = [];

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'That item could not be found.');
    redirect('items.php');
}

$stmt = db()->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$item = $stmt->fetch();
// Owners edit their own posts; admins can moderate any post
if (!$item || ((int) $item['user_id'] !== (int) $user['id'] && !is_admin($user))) {
    flash('error', 'That item could not be found, or you do not have permission to edit it.');
    redirect('items.php');
}

$values = [
    'kind' => $item['kind'], 'category' => $item['category'], 'title' => $item['title'],
    'location' => $item['location'], 'description' => (string) $item['description'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_or_back('items.php');
    $values = [
        'kind' => input('kind'), 'category' => input('category'), 'title' => input('title'),
        'location' => input('location'), 'description' => input('description'),
    ];
    if (!in_array($values['kind'], ['lost', 'found'], true)) $errors['kind'] = 'Choose lost or found.';
    if (!in_array($values['category'], ITEM_CATEGORIES, true)) $errors['category'] = 'Choose a category.';
    if (!text_length_ok($values['title'], 3, 120)) $errors['title'] = 'Title needs 3 to 120 characters.';
    if (!text_length_ok($values['location'], 2, 120)) $errors['location'] = 'Location needs 2 to 120 characters.';
    if (!text_length_ok($values['description'], 0, 1000)) $errors['description'] = 'Description can be up to 1000 characters.';

    if (!$errors) {
        $newImage = null;
        try {
            $removeImage = isset($_POST['remove_image']);
            $newImage = save_item_image($_FILES['image'] ?? null);
            $imagePath = $newImage ?? ($removeImage ? null : $item['image_path']);

            db()->prepare(
                'UPDATE items SET kind = ?, category = ?, title = ?, location = ?, description = ?, image_path = ?
                  WHERE id = ?'
            )->execute([
                $values['kind'], $values['category'], $values['title'], $values['location'],
                $values['description'], $imagePath, $id,
            ]);

            // Remove the old file only after the database change succeeded
            if ($item['image_path'] && $item['image_path'] !== $imagePath) {
                delete_item_image($item['image_path']);
            }
            flash('success', 'Item updated.');
            redirect('items.php');
        } catch (RuntimeException $ex) {
            $errors['image'] = $ex->getMessage();
        } catch (PDOException $ex) {
            log_error($ex);
            delete_item_image($newImage);
            $errors['form'] = 'Could not update the item. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="narrow">
  <div class="card">
    <h1>Edit item</h1>
    <?php if (!empty($errors['form'])): ?>
      <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form method="post" action="item_edit.php" enctype="multipart/form-data" novalidate data-validate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= (int) $id ?>">

      <label for="kind">Type</label>
      <select id="kind" name="kind">
        <option value="lost" <?= $values['kind'] === 'lost' ? 'selected' : '' ?>>Lost</option>
        <option value="found" <?= $values['kind'] === 'found' ? 'selected' : '' ?>>Found</option>
      </select>
      <?= field_error($errors, 'kind') ?>

      <label for="category">Category</label>
      <select id="category" name="category">
        <?php foreach (ITEM_CATEGORIES as $cat): ?>
          <option value="<?= e($cat) ?>" <?= $values['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'category') ?>

      <label for="title">Title</label>
      <input id="title" name="title" maxlength="120" value="<?= e($values['title']) ?>"
             data-rules="required|min:3|max:120" aria-describedby="err-title">
      <?= field_error($errors, 'title') ?>

      <label for="location">Location</label>
      <input id="location" name="location" maxlength="120" value="<?= e($values['location']) ?>"
             data-rules="required|min:2|max:120" aria-describedby="err-location">
      <?= field_error($errors, 'location') ?>

      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="1000"
                data-rules="max:1000" aria-describedby="err-description"><?= e($values['description']) ?></textarea>
      <?= field_error($errors, 'description') ?>

      <?php if ($item['image_path']): ?>
        <p class="muted">Current photo:</p>
        <img class="item-img" src="<?= e($item['image_path']) ?>" alt="Current photo of the item">
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove this photo</label>
      <?php endif; ?>

      <label for="image">Replace photo (optional)</label>
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-image aria-describedby="err-image">
      <?= field_error($errors, 'image') ?>

      <button class="btn btn-primary btn-block" type="submit">Save changes</button>
    </form>
    <p class="center"><a href="items.php">Back to Lost &amp; Found</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
