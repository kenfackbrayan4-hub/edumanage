<?php
// includes/db.php — Database connection + timezone configuration
// ─────────────────────────────────────────────────────────────────
// TIMEZONE FIX: Set this to your local timezone.
// This fixes the 1-hour gap between the clock on screen and the recorded time.
// Full list: https://www.php.net/manual/en/timezones.africa.php
date_default_timezone_set('Africa/Douala');  // UTC+1 — Cameroon/Douala

// Database settings — change if your XAMPP MySQL uses different credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // XAMPP default: empty password
define('DB_NAME', 'edumanage');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

$conn->set_charset('utf8mb4');

// Also sync MySQL timezone with PHP timezone
$conn->query("SET time_zone = '+01:00'");  // UTC+1 for Douala
