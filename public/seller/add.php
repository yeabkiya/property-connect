<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('Seller');

$errors = [];
$old = ['location' => '', 'price' => '', 'age' => '', 'floor_plan' => '', 'bedrooms' => '', 'bathrooms' => '', 'proximity' => ''];
$garden = false;
$parking = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($old) as $field) {
        $old[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $garden  = isset($_POST['garden']);   // checkboxes are only sent when ticked
    $parking = isset($_POST['parking']);

    // --- Validate on the server ---
    if ($old['location'] === '' || mb_strlen($old['location']) > 255) {
        $errors[] = 'Enter a location (up to 255 characters).';
    }
    $price = filter_var(str_replace(',', '', $old['price']), FILTER_VALIDATE_FLOAT);
    if ($price === false || $price <= 0 || $price > 9999999999) {
        $errors[] = 'Enter a valid asking price.';
    }
    $age = filter_var($old['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 500]]);
    if ($age === false) {
        $errors[] = 'Age must be a whole number of years (0-500).';
    }
    if ($old['floor_plan'] === '' || mb_strlen($old['floor_plan']) > 100) {
        $errors[] = 'Enter a floor plan (for example "Open plan" or "2-storey").';
    }
    $bedrooms = filter_var($old['bedrooms'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
    if ($bedrooms === false) {
        $errors[] = 'Bedrooms must be a whole number (0-20).';
    }
    $bathrooms = filter_var($old['bathrooms'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
    if ($bathrooms === false) {
        $errors[] = 'Bathrooms must be a whole number (0-20).';
    }
    if (mb_strlen($old['proximity']) > 2000) {
        $errors[] = 'Nearby facilities must be under 2000 characters.';
    }

    // Only handle the image once everything else is valid, so we don't save a
    // file for a listing that is going to be rejected anyway.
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
            $proximity = $old['proximity'] === '' ? null : $old['proximity'];
            $gardenInt = (int) $garden;
            $parkingInt = (int) $parking;

            $stmt = db()->prepare(
                'INSERT INTO properties
                   (user_id, location, price, age, floor_plan, bedrooms, bathrooms, garden, parking, proximity, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            // One letter per value, in order. The seller is always the LOGGED-IN user,
            // never something the form sent.
            //   user_id i | location s | price d | age i | floor_plan s | bedrooms i
            //   bathrooms i | garden i | parking i | proximity s | image s
            $stmt->bind_param(
                'isdisiiiiss',
                $user['id'], $old['location'], $price, $age, $old['floor_plan'],
                $bedrooms, $bathrooms, $gardenInt, $parkingInt, $proximity, $image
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

    <form method="post" action="/seller/add.php" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <label>Location
            <input type="text" name="location" value="<?= e($old['location']) ?>" required maxlength="255">
        </label>

        <div class="row">
            <label>Asking price ($)
                <input type="text" name="price" value="<?= e($old['price']) ?>" required inputmode="decimal">
            </label>
            <label>Age (years)
                <input type="number" name="age" value="<?= e($old['age']) ?>" required min="0" max="500">
            </label>
        </div>

        <label>Floor plan
            <input type="text" name="floor_plan" value="<?= e($old['floor_plan']) ?>" required maxlength="100">
        </label>

        <div class="row">
            <label>Bedrooms
                <input type="number" name="bedrooms" value="<?= e($old['bedrooms']) ?>" required min="0" max="20">
            </label>
            <label>Bathrooms
                <input type="number" name="bathrooms" value="<?= e($old['bathrooms']) ?>" required min="0" max="20">
            </label>
        </div>

        <label class="check"><input type="checkbox" name="garden" <?= $garden ? 'checked' : '' ?>> Has a garden</label>
        <label class="check"><input type="checkbox" name="parking" <?= $parking ? 'checked' : '' ?>> Has parking</label>

        <label>Nearby facilities (optional)
            <textarea name="proximity" rows="3" maxlength="2000"><?= e($old['proximity']) ?></textarea>
        </label>

        <label>Photo (JPG, PNG or WebP, up to 2 MB)
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
        </label>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Add listing</button>
            <a class="btn btn-outline" href="/seller/dashboard.php">Cancel</a>
        </div>
    </form>
</div>
<?php render_footer();
