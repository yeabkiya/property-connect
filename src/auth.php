<?php
declare(strict_types=1);

// Who is logged in? We store only the user's id in the session and look up the
// rest (including the role) from the database on each request, so a role
// change or a deleted account takes effect immediately.
function current_user(): ?array
{
    static $user = false; // false = not looked up yet

    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare(
                'SELECT id, first_name, last_name, username, role FROM users WHERE id = ?'
            );
            $id = (int) $_SESSION['user_id'];
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc() ?: null;
        }
    }
    return $user;
}

// Call right after a successful password check.
function log_in(int $userId): void
{
    session_regenerate_id(true);   // new session ID, so an old one can't be reused
    $_SESSION['user_id'] = $userId;
}

function log_out(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Put at the top of any page that needs a logged-in user.
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Please log in to continue.');
        redirect('/login.php');
    }
    return $user;
}

// Put at the top of any page (or POST handler) limited to one role.
function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        http_response_code(403);
        render_header('Not allowed');
        echo '<div class="card"><h1>Not allowed</h1><p class="muted">This page is only for ' . e($role) . 's.</p></div>';
        render_footer();
        exit;
    }
    return $user;
}
