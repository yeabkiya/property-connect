<?php
declare(strict_types=1);

// Escape text before printing it into HTML. Use this on EVERY value that came
// from a user or the database. It stops cross-site scripting (XSS).
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Send the browser to another page and stop running this one.
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// --- CSRF protection -------------------------------------------------------
// Every form carries a secret token tied to the visitor's session. A malicious
// site can't know it, so it can't make your browser submit forms for you.

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Put this inside every <form method="post">.
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Call this first in every script that handles a POST.
function verify_csrf(): void
{
    $known = $_SESSION['csrf'] ?? '';
    $sent  = $_POST['csrf'] ?? '';

    if ($known === '' || !is_string($sent) || !hash_equals($known, $sent)) {
        http_response_code(403);
        exit('Invalid or expired form. Go back, refresh the page, and try again.');
    }
}

// --- Flash messages --------------------------------------------------------
// One-time notices ("Listing saved") that survive a redirect, then disappear.

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// Shows bathrooms without a pointless ".0": 3.0 -> "3", 2.5 -> "2.5".
function format_baths(string|float|int|null $value): string
{
    return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
}
