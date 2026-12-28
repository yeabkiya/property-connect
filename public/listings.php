<?php
require __DIR__ . '/../src/bootstrap.php';

// --- Read the filters from the URL (?beds=3&max_price=400000&sort=price_asc) ---
// Each value is validated. Anything invalid is simply ignored.
$where  = [];
$types  = '';
$params = [];

$beds = filter_var($_GET['beds'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
if ($beds !== false) {
    $where[] = 'p.bedrooms >= ?';
    $types .= 'i';
    $params[] = $beds;
}

$baths = filter_var($_GET['baths'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
if ($baths !== false) {
    $where[] = 'p.bathrooms >= ?';
    $types .= 'i';
    $params[] = $baths;
}

$maxPrice = filter_var(str_replace(',', '', (string) ($_GET['max_price'] ?? '')), FILTER_VALIDATE_FLOAT);
if ($maxPrice !== false && $maxPrice > 0) {
    $where[] = 'p.price <= ?';
    $types .= 'd';
    $params[] = $maxPrice;
}

// Sorting: a column name can't be sent as a bound value, so we pick the ORDER BY
// text from a fixed list. The user's input is only ever used as a KEY into this
// list and is never put into the SQL itself.
$sorts = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
];
$sort = isset($sorts[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'newest';

$sql = 'SELECT p.*, u.first_name AS seller_name
          FROM properties p
          JOIN users u ON u.id = p.user_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY ' . $sorts[$sort]
     . ' LIMIT 60';

$stmt = db()->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

render_header('Browse listings');
?>
<div class="page-head">
    <div>
        <h1>Browse listings</h1>
        <p class="muted"><?= count($listings) ?> <?= count($listings) === 1 ? 'property' : 'properties' ?> found</p>
    </div>
</div>

<!-- GET form: the filters live in the URL, so a filtered view can be bookmarked or shared -->
<form method="get" action="/listings.php" class="card filters">
    <label>Min bedrooms
        <input type="number" name="beds" min="0" max="20" value="<?= e((string) ($_GET['beds'] ?? '')) ?>">
    </label>
    <label>Min bathrooms
        <input type="number" name="baths" min="0" max="20" value="<?= e((string) ($_GET['baths'] ?? '')) ?>">
    </label>
    <label>Max price ($)
        <input type="text" name="max_price" inputmode="decimal" value="<?= e((string) ($_GET['max_price'] ?? '')) ?>">
    </label>
    <label>Sort by
        <select name="sort">
            <option value="newest"     <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="price_asc"  <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
        </select>
    </label>
    <button class="btn btn-primary" type="submit">Apply</button>
    <a class="btn btn-outline" href="/listings.php">Reset</a>
</form>

<?php if (!$listings): ?>
    <div class="card empty">
        <p><strong>No listings match</strong></p>
        <p class="muted">Try loosening a filter.</p>
    </div>
<?php endif; ?>

<div class="listing-grid">
    <?php foreach ($listings as $p): ?>
        <article class="card listing-card">
            <?php if ($p['image_path']): ?>
                <img class="listing-img" src="/uploads/<?= e($p['image_path']) ?>" alt="Photo of <?= e($p['location']) ?>">
            <?php else: ?>
                <div class="listing-img listing-ph">No photo</div>
            <?php endif; ?>
            <div class="listing-body">
                <p class="price">$<?= number_format((float) $p['price'], 0) ?></p>
                <h3><?= e($p['location']) ?></h3>
                <p class="muted"><?= (int) $p['bedrooms'] ?> bd &middot; <?= (int) $p['bathrooms'] ?> ba &middot; <?= e($p['floor_plan']) ?> &middot; <?= (int) $p['age'] ?> yrs old</p>
                <p>
                    <?php if ($p['garden']): ?><span class="tag">Garden</span><?php endif; ?>
                    <?php if ($p['parking']): ?><span class="tag">Parking</span><?php endif; ?>
                </p>
                <?php if ($p['proximity']): ?>
                    <p class="muted small"><?= e($p['proximity']) ?></p>
                <?php endif; ?>
                <p class="muted small">Listed by <?= e($p['seller_name']) ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php render_footer();
