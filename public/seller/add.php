<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('Seller');

$errors = [];
$form = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form = $_POST; // so a failed attempt keeps what the user typed
    [$data, $errors] = validate_listing($_POST);

    // Handle the photo only once everything else is valid
    $image = null;
    if (!$errors) {
        try {
            $image = save_listing_image($_FILES['image'] ?? []);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO properties
                   (user_id, location, price, age, floor_plan, bedrooms, bathrooms, garden, parking, proximity, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            // user_id i | location s | price d | age i | floor_plan s | bedrooms i
            // bathrooms i | garden i | parking i | proximity s | image s
            $stmt->bind_param(
                'isdisidiiss',
                $user['id'], $data['location'], $data['price'], $data['age'], $data['floor_plan'],
                $data['bedrooms'], $data['bathrooms'], $data['garden'], $data['parking'],
                $data['proximity'], $image
            );
            $stmt->execute();

            flash('success', 'Listing added.');
            redirect('/seller/dashboard.php');
        } catch (mysqli_sql_exception $ex) {
            delete_listing_image($image); // don't leave an orphaned photo behind
            throw $ex;
        }
    }
}

render_header('Add listing');
?>
<div class="card form-card form-wide">
    <h1>Add a listing</h1>
    <?php foreach ($errors as $error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endforeach; ?>
    <?php render_listing_form($form, '/seller/add.php', 'Add listing', true); ?>
</div>
<?php render_footer();
