<?php
declare(strict_types=1);

const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

// Validates and stores an uploaded image. Returns the relative path, or null if no file was sent.
// Throws RuntimeException with a user-friendly message on any problem.
function save_item_image(?array $file): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }
    if ($file['size'] > MAX_IMAGE_BYTES) {
        throw new RuntimeException('The image must be 2 MB or smaller.');
    }

    // Check the real file content, not the browser-supplied type
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Upload a JPG, PNG or WEBP image.');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Image storage is not available. Please contact the administrator.');
    }

    // Random name: users never control the stored filename, so no overwrites or path tricks
    $name = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    $destination = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save the image. Please try again.');
    }
    chmod($destination, 0644);
    return 'uploads/' . $name;
}

// Deletes a stored image, but only if it resolves inside the uploads folder
function delete_item_image(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $real = realpath(ROOT_DIR . '/' . $relativePath);
    $base = realpath(UPLOAD_DIR);
    if ($real !== false && $base !== false && str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
        @unlink($real);
    }
}
