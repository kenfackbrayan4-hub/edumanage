<?php
// Refresh session data for profile updates
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();

$userId = $_SESSION['user_id'];
$r = $conn->query("SELECT id,name,email,role,faculty FROM users WHERE id=$userId");
$u = $r->fetch_assoc();
if ($u) {
  $_SESSION['name']    = $u['name'];
  $_SESSION['email']   = $u['email'];
  $_SESSION['faculty'] = $u['faculty'];
}
sendResponse(true, '', $u);
