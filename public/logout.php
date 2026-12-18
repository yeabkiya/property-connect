<?php
require __DIR__ . '/../src/bootstrap.php';

// Logging out only works as a POST with a valid CSRF token (the nav button sends one).
// That way another site can't log you out by embedding a link or image.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    log_out();

    session_start(); // a fresh session, just to carry the goodbye message
    flash('success', 'You have been logged out.');
}
redirect('/');
