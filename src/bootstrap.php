<?php
declare(strict_types=1);

// Loaded at the top of every page: starts the session and loads the helpers.

// Only accept session IDs the server created itself (blocks session fixation).
ini_set('session.use_strict_mode', '1');

// Session cookie hardening: JavaScript can't read it, and other sites can't trigger it.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    // 'secure' => true,   // turn this on once the site runs over HTTPS
]);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/listings.php';
