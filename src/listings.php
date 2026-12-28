<?php
declare(strict_types=1);

// Validates the listing form. Used by BOTH add.php and edit.php, so the rules
// live in one place. Returns [cleaned data, list of error messages].
function validate_listing(array $in): array
{
    $errors = [];
    $data = [
        'location'   => trim((string) ($in['location'] ?? '')),
        'floor_plan' => trim((string) ($in['floor_plan'] ?? '')),
        'proximity'  => trim((string) ($in['proximity'] ?? '')),
        'garden'     => isset($in['garden']) ? 1 : 0,   // checkboxes are only sent when ticked
        'parking'    => isset($in['parking']) ? 1 : 0,
    ];

    if ($data['location'] === '' || mb_strlen($data['location']) > 255) {
        $errors[] = 'Enter a location (up to 255 characters).';
    }
    if ($data['floor_plan'] === '' || mb_strlen($data['floor_plan']) > 100) {
        $errors[] = 'Enter a floor plan (for example "Open plan" or "2-storey").';
    }
    if (mb_strlen($data['proximity']) > 2000) {
        $errors[] = 'Nearby facilities must be under 2000 characters.';
    }
    $data['proximity'] = $data['proximity'] === '' ? null : $data['proximity'];

    $data['price'] = filter_var(str_replace(',', '', trim((string) ($in['price'] ?? ''))), FILTER_VALIDATE_FLOAT);
    if ($data['price'] === false || $data['price'] <= 0 || $data['price'] > 9999999999) {
        $errors[] = 'Enter a valid asking price.';
    }
    $data['age'] = filter_var($in['age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 500]]);
    if ($data['age'] === false) {
        $errors[] = 'Age must be a whole number of years (0-500).';
    }
    $data['bedrooms'] = filter_var($in['bedrooms'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
    if ($data['bedrooms'] === false) {
        $errors[] = 'Bedrooms must be a whole number (0-20).';
    }
    $data['bathrooms'] = filter_var($in['bathrooms'] ?? '', FILTER_VALIDATE_FLOAT);
    // Half baths count as 0.5, so allow 0, 0.5, 1, 1.5 ... up to 20
    if ($data['bathrooms'] === false || $data['bathrooms'] < 0 || $data['bathrooms'] > 20
        || floor($data['bathrooms'] * 2) != $data['bathrooms'] * 2) {
        $errors[] = 'Bathrooms must be a number in half steps, like 2 or 2.5 (0-20).';
    }

    return [$data, $errors];
}

// Fetches a listing ONLY if it belongs to this seller. A listing that doesn't
// exist and one that belongs to someone else look the same to the caller (null),
// so sellers can't probe each other's listing IDs.
function find_own_listing(int $id, int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM properties WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

// The listing form, shared by add and edit. $f holds the values to show.
function render_listing_form(array $f, string $action, string $label, bool $imageRequired, ?string $currentImage = null): void
{
    ?>
    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <label>Location
            <input type="text" name="location" value="<?= e($f['location'] ?? '') ?>" required maxlength="255">
        </label>

        <div class="row">
            <label>Asking price ($)
                <input type="text" name="price" value="<?= e((string) ($f['price'] ?? '')) ?>" required inputmode="decimal">
            </label>
            <label>Age (years)
                <input type="number" name="age" value="<?= e((string) ($f['age'] ?? '')) ?>" required min="0" max="500">
            </label>
        </div>

        <label>Floor plan
            <input type="text" name="floor_plan" value="<?= e($f['floor_plan'] ?? '') ?>" required maxlength="100">
        </label>

        <div class="row">
            <label>Bedrooms
                <input type="number" name="bedrooms" value="<?= e((string) ($f['bedrooms'] ?? '')) ?>" required min="0" max="20">
            </label>
            <label>Bathrooms
                <input type="number" name="bathrooms" step="0.5" value="<?= e(is_numeric($f['bathrooms'] ?? null) ? format_baths($f['bathrooms']) : (string) ($f['bathrooms'] ?? '')) ?>" required min="0" max="20">
            </label>
        </div>

        <label class="check"><input type="checkbox" name="garden" <?= !empty($f['garden']) ? 'checked' : '' ?>> Has a garden</label>
        <label class="check"><input type="checkbox" name="parking" <?= !empty($f['parking']) ? 'checked' : '' ?>> Has parking</label>

        <label>Nearby facilities (optional)
            <textarea name="proximity" rows="3" maxlength="2000"><?= e($f['proximity'] ?? '') ?></textarea>
        </label>

        <?php if ($currentImage): ?>
            <p class="muted" style="margin-bottom:6px">Current photo:</p>
            <img class="listing-img" style="border-radius:10px;margin-bottom:14px" src="/uploads/<?= e($currentImage) ?>" alt="Current photo">
        <?php endif; ?>
        <label><?= $imageRequired ? 'Photo' : 'Replace photo (optional)' ?> (JPG, PNG or WebP, up to 2 MB)
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $imageRequired ? 'required' : '' ?>>
        </label>

        <div class="actions">
            <button class="btn btn-primary" type="submit"><?= e($label) ?></button>
            <a class="btn btn-outline" href="/seller/dashboard.php">Cancel</a>
        </div>
    </form>
    <?php
}
