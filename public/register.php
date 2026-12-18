<?php
require __DIR__ . '/../src/bootstrap.php';

// Already logged in? No need to register.
if (current_user()) {
    redirect('/');
}

$errors = [];
// Remembers what the user typed so a failed attempt doesn't wipe the form.
$old = ['first_name' => '', 'last_name' => '', 'email' => '', 'username' => '', 'role' => 'Buyer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($old) as $field) {
        $old[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    // --- Validate everything on the server (browser checks can be bypassed) ---
    if ($old['first_name'] === '' || mb_strlen($old['first_name']) > 100) {
        $errors[] = 'Enter your first name.';
    }
    if ($old['last_name'] === '' || mb_strlen($old['last_name']) > 100) {
        $errors[] = 'Enter your last name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 255) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $old['username'])) {
        $errors[] = 'Username must be 3-30 characters: letters, numbers, or underscores.';
    }
    // The role is checked against a fixed list. Anything else, such as "Admin",
    // is rejected, no matter what the form sent.
    if (!in_array($old['role'], ['Buyer', 'Seller'], true)) {
        $errors[] = 'Choose Buyer or Seller.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must be 72 characters or fewer.'; // bcrypt ignores anything past 72 bytes
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT); // bcrypt, salted automatically

        try {
            // Prepared statement: the values are sent separately from the SQL,
            // so user input can never be run as SQL (this stops SQL injection).
            $stmt = db()->prepare(
                'INSERT INTO users (first_name, last_name, email, username, password_hash, role)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'ssssss',
                $old['first_name'], $old['last_name'], $old['email'],
                $old['username'], $hash, $old['role']
            );
            $stmt->execute();

            log_in((int) db()->insert_id);
            flash('success', 'Welcome to Property Connect, ' . $old['first_name'] . '!');
            redirect('/');
        } catch (mysqli_sql_exception $ex) {
            // 1062 = the database's UNIQUE rule on email or username was violated
            if ($ex->getCode() === 1062) {
                $errors[] = 'That email or username is already taken.';
            } else {
                throw $ex;
            }
        }
    }
}

render_header('Register');
?>
<div class="card form-card">
    <h1>Create your account</h1>
    <p class="muted">Sell your property or find your next home.</p>

    <?php foreach ($errors as $error): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="/register.php">
        <?= csrf_field() ?>

        <label>First name
            <input type="text" name="first_name" value="<?= e($old['first_name']) ?>" required maxlength="100">
        </label>
        <label>Last name
            <input type="text" name="last_name" value="<?= e($old['last_name']) ?>" required maxlength="100">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="255">
        </label>
        <label>Username
            <input type="text" name="username" value="<?= e($old['username']) ?>" required maxlength="30">
        </label>
        <label>I am a
            <select name="role">
                <option value="Buyer"  <?= $old['role'] === 'Buyer'  ? 'selected' : '' ?>>Buyer</option>
                <option value="Seller" <?= $old['role'] === 'Seller' ? 'selected' : '' ?>>Seller</option>
            </select>
        </label>
        <label>Password
            <input type="password" name="password" required minlength="8">
        </label>
        <label>Confirm password
            <input type="password" name="password_confirm" required>
        </label>

        <button class="btn btn-primary" type="submit" style="width:100%">Create account</button>
    </form>

    <p class="muted" style="text-align:center">Already have an account? <a href="/login.php">Log in</a></p>
</div>
<?php render_footer();
