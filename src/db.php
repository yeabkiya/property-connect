<?php
declare(strict_types=1);

// One shared database connection for the whole app.
function db(): mysqli
{
    static $conn = null; // created once, then reused

    if ($conn === null) {
        $c = require __DIR__ . '/../config.php';

        // Make database errors throw exceptions instead of failing silently.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $conn = new mysqli($c['host'], $c['user'], $c['pass'], $c['name'], $c['port']);
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
