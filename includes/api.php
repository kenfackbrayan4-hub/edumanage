<?php
// includes/api.php — Shared API helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

function sendResponse($success, $message = '', $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data
    ]);
    exit;
}

function requireApiAuth($roles = null) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        sendResponse(false, 'Not authenticated');
    }
    if ($roles) {
        if (!is_array($roles)) $roles = [$roles];
        if (!in_array($_SESSION['role'], $roles)) {
            http_response_code(403);
            sendResponse(false, 'Access denied');
        }
    }
}

function createNotification($conn, $recipientId, $message, $type = 'info', $link = null) {
    $stmt = $conn->prepare('INSERT INTO notifications (recipient_id, message, type, link) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isss', $recipientId, $message, $type, $link);
    $stmt->execute();
}
