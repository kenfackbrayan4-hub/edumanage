<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();
$userId = $_SESSION['user_id'];
$conn->query("UPDATE notifications SET is_read=1 WHERE recipient_id=$userId");
sendResponse(true, 'All marked read');
