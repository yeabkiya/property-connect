<?php
declare(strict_types=1);

// Saves an uploaded listing photo safely.
// Returns the new file name, or throws a RuntimeException whose message is safe to show the user.
function save_listing_image(array $file): string
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid upload.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Please choose a photo.');
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('The photo must be under 2 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The upload failed. Please try again.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }

    // Check what the file REALLY is by reading its contents. The file name and the
    // type the browser reports can both be faked. getimagesize() returns false if
    // the file isn't a genuine image.
    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($allowed[$info[2]])) {
        throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    }

    // We choose the name and the extension ourselves. The user's file name is never
    // used, so nobody can upload "shell.php" or overwrite someone else's photo.
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$info[2]];

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../public/uploads/' . $name)) {
        throw new RuntimeException('Could not save the photo.');
    }
    return $name;
}

// Removes a photo from disk. The strict name check means a tampered value in the
// database can never point this at some other file.
function delete_listing_image(?string $name): void
{
    if ($name !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        $path = __DIR__ . '/../public/uploads/' . $name;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
