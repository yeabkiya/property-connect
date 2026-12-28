<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_role('Seller');

// Only THIS seller's listings: the WHERE clause is what keeps sellers out of each other's data.
$stmt = db()->prepare('SELECT * FROM properties WHERE user_id = ? ORDER BY created_at DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

render_header('My listings');
?>
<div class="page-head">
    <div>
        <h1>My listings</h1>
        <p class="muted"><?= count($listings) ?> <?= count($listings) === 1 ? 'property' : 'properties' ?></p>
    </div>
    <a class="btn btn-primary" href="/seller/add.php">+ Add listing</a>
</div>

<?php if (!$listings): ?>
    <div class="card empty">
        <p><strong>No listings yet</strong></p>
        <p class="muted">Add your first property and it will show up for buyers.</p>
        <a class="btn btn-primary" href="/seller/add.php">Add listing</a>
    </div>
<?php endif; ?>

<div class="listing-grid">
    <?php foreach ($listings as $p): ?>
        <article class="card listing-card">
            <?php if ($p['image_path']): ?>
                <img class="listing-img" src="/uploads/<?= e($p['image_path']) ?>" alt="Photo of <?= e($p['location']) ?>">
            <?php endif; ?>
            <div class="listing-body">
                <p class="price">$<?= number_format((float) $p['price'], 0) ?></p>
                <h3><?= e($p['location']) ?></h3>
                <p class="muted"><?= (int) $p['bedrooms'] ?> bd &middot; <?= e(format_baths($p['bathrooms'])) ?> ba &middot; <?= e($p['floor_plan']) ?></p>
                <div class="actions">
                    <a class="btn btn-outline" href="/seller/edit.php?id=<?= (int) $p['id'] ?>">Edit</a>
                    <!-- Delete is a POST form with a CSRF token, never a plain link -->
                    <form method="post" action="/seller/delete.php" class="inline"
                          onsubmit="return confirm('Delete this listing?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="btn btn-danger" type="submit">Delete</button>
                    </form>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php render_footer();
