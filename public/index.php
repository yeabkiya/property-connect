<?php
require __DIR__ . '/../src/bootstrap.php';
render_header('Home');
?>
<section class="hero">
    <h1>Find the right property,<br>or the right buyer.</h1>
    <p class="muted">Sellers list their homes. Buyers browse and filter. Everyone gets only the tools their role needs.</p>
    <div class="hero-actions">
        <a class="btn btn-primary" href="/listings.php">Browse listings</a>
        <a class="btn btn-outline" href="/register.php">Create an account</a>
    </div>
</section>

<section class="grid-3">
    <div class="card"><h3>For sellers</h3><p class="muted">Create and manage listings with photos, pricing and details.</p></div>
    <div class="card"><h3>For buyers</h3><p class="muted">Browse every listing and filter by bedrooms, bathrooms and more.</p></div>
    <div class="card"><h3>Role-based access</h3><p class="muted">Sellers can only change their own listings, and buyers can't.</p></div>
</section>
<?php render_footer();
