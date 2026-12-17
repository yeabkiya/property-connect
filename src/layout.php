<?php
declare(strict_types=1);

// The top of every page: <head>, navigation bar, and any flash messages.
function render_header(string $title): void
{
    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Property Connect</title>
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<header class="site-header">
    <div class="container nav">
        <a href="/" class="brand">
            <span class="logo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 11l9-8 9 8"/><path d="M5 10v11h14V10"/><path d="M10 21v-6h4v6"/>
                </svg>
            </span>
            Property Connect
        </a>
        <nav class="nav-links">
            <a href="/listings.php">Browse</a>
            <?php if ($user && $user['role'] === 'Seller'): ?>
                <a href="/seller/dashboard.php">My listings</a>
            <?php endif; ?>
        </nav>
        <div class="nav-actions">
            <?php if ($user): ?>
                <span class="muted"><?= e($user['first_name']) ?> (<?= e($user['role']) ?>)</span>
                <!-- Logging out changes state, so it is a POST form with a CSRF token, not a plain link -->
                <form method="post" action="/logout.php" class="inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline" type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a class="btn btn-outline" href="/login.php">Log in</a>
                <a class="btn btn-primary" href="/register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="container page">
    <?php foreach (take_flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
<?php
}

// The bottom of every page.
function render_footer(): void
{
    ?>
</main>
<footer class="site-footer">
    <div class="container">&copy; <?= date('Y') ?> Property Connect &middot; Portfolio project, fake data only</div>
</footer>
</body>
</html>
<?php
}
