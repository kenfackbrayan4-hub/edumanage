<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();
$d  = json_decode(file_get_contents('php://input'), true);
$id = intval($d['id'] ?? 0);
$userId = $_SESSION['user_id'];
$conn->query("UPDATE notifications SET is_read=1 WHERE id=$id AND recipient_id=$userId");
sendResponse(true, 'Marked read');
