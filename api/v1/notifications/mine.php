<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();
$userId = $_SESSION['user_id'];
$limit  = intval($_GET['limit'] ?? 15);
$unread = isset($_GET['unread']);

if ($unread) {
    $r = $conn->query("SELECT COUNT(*) AS count FROM notifications WHERE recipient_id=$userId AND is_read=0");
    sendResponse(true, '', $r->fetch_assoc());
}

$r = $conn->query("SELECT * FROM notifications WHERE recipient_id=$userId ORDER BY sent_at DESC LIMIT $limit");
sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
