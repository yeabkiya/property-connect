<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('/');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && password_verify($password, $row['password_hash'])) {
        log_in((int) $row['id']); // also swaps in a brand-new session ID
        flash('success', 'Welcome back!');
        redirect('/');
    }

    // The same message whether the username or the password was wrong, so the
    // site never reveals which usernames exist.
    $error = 'Invalid username or password.';
}

render_header('Log in');
?>
<div class="card form-card">
    <h1>Welcome back</h1>
    <p class="muted">Log in to manage or browse listings.</p>

    <?php if ($error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/login.php">
        <?= csrf_field() ?>
        <label>Username
            <input type="text" name="username" value="<?= e($username) ?>" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="btn btn-primary" type="submit" style="width:100%">Log in</button>
    </form>

    <p class="muted" style="text-align:center">New here? <a href="/register.php">Create an account</a></p>
</div>
<?php render_footer();
