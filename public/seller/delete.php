<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('Seller');

// Deleting only works as a POST with a valid CSRF token. Opening this URL in the
// browser (a GET) does nothing, so a stray link or image can't delete anything.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/seller/dashboard.php');
}
verify_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$listing = $id ? find_own_listing((int) $id, (int) $user['id']) : null;

if (!$listing) {
    flash('error', 'Listing not found.');
    redirect('/seller/dashboard.php');
}

$stmt = db()->prepare('DELETE FROM properties WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $listing['id'], $user['id']);
$stmt->execute();

delete_listing_image($listing['image_path']); // remove the photo from disk too

flash('success', 'Listing deleted.');
redirect('/seller/dashboard.php');
