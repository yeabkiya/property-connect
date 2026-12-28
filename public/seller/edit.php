<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('Seller');

// Find the listing, but only if it belongs to THIS seller.
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$listing = $id ? find_own_listing((int) $id, (int) $user['id']) : null;

if (!$listing) {
    http_response_code(404);
    render_header('Not found');
    echo '<div class="card"><h1>Listing not found</h1><p class="muted">It may have been deleted, or it is not yours.</p>'
       . '<a class="btn btn-outline" href="/seller/dashboard.php">Back to my listings</a></div>';
    render_footer();
    exit;
}

$errors = [];
$form = $listing; // first visit: show what is saved

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form = $_POST;
    [$data, $errors] = validate_listing($_POST);

    // A new photo is optional when editing. If none was chosen, keep the old one.
    $newImage = null;
    $wantsNewImage = ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$errors && $wantsNewImage) {
        try {
            $newImage = save_listing_image($_FILES['image']);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $imagePath = $newImage ?? $listing['image_path'];
        try {
            // "AND user_id = ?" again on the UPDATE itself: even if the check above
            // were ever bypassed, this query can't touch another seller's row.
            $stmt = db()->prepare(
                'UPDATE properties
                    SET location = ?, price = ?, age = ?, floor_plan = ?, bedrooms = ?, bathrooms = ?,
                        garden = ?, parking = ?, proximity = ?, image_path = ?
                  WHERE id = ? AND user_id = ?'
            );
            // location s | price d | age i | floor_plan s | bedrooms i | bathrooms i
            // garden i | parking i | proximity s | image s | id i | user_id i
            $stmt->bind_param(
                'sdisiiiissii',
                $data['location'], $data['price'], $data['age'], $data['floor_plan'],
                $data['bedrooms'], $data['bathrooms'], $data['garden'], $data['parking'],
                $data['proximity'], $imagePath, $listing['id'], $user['id']
            );
            $stmt->execute();

            if ($newImage !== null) {
                delete_listing_image($listing['image_path']); // the old photo is no longer needed
            }
            flash('success', 'Listing updated.');
            redirect('/seller/dashboard.php');
        } catch (mysqli_sql_exception $ex) {
            delete_listing_image($newImage); // update failed, so discard the new upload
            throw $ex;
        }
    }
}

render_header('Edit listing');
?>
<div class="card form-card form-wide">
    <h1>Edit listing</h1>
    <?php foreach ($errors as $error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endforeach; ?>
    <?php render_listing_form($form, '/seller/edit.php?id=' . (int) $listing['id'], 'Save changes', false, $listing['image_path']); ?>
</div>
<?php render_footer();
