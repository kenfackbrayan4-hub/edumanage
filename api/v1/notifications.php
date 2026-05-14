<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method = $_SERVER['REQUEST_METHOD'];
$userId = $_SESSION['user_id'];

if ($method === 'GET') {
    $limit = intval($_GET['limit'] ?? 20);
    $sent  = isset($_GET['sent']);

    if ($sent) {
        $sql = "SELECT n.*, u.name AS recipient_name FROM notifications n
                JOIN users u ON u.id=n.recipient_id
                WHERE n.sender_id=$userId ORDER BY n.sent_at DESC LIMIT $limit";
        $result = $conn->query($sql);
        sendResponse(true, '', $result->fetch_all(MYSQLI_ASSOC));
    }

    $sql = "SELECT * FROM notifications WHERE recipient_id=$userId ORDER BY sent_at DESC LIMIT $limit";
    $result = $conn->query($sql);
    sendResponse(true, '', $result->fetch_all(MYSQLI_ASSOC));
}

if ($method === 'POST') {
    requireApiAuth('admin');
    $d       = json_decode(file_get_contents('php://input'), true);
    $group   = $d['recipient_group'] ?? null;
    $recipId = intval($d['recipient_id'] ?? 0);
    $message = $conn->real_escape_string($d['message'] ?? '');
    $senderId = $userId;

    if (!$message) sendResponse(false, 'Message required');

    $recipients = [];
    if ($group === 'all_teachers') {
        $r = $conn->query("SELECT id FROM users WHERE role='teacher' AND is_active=1");
        while ($row = $r->fetch_assoc()) $recipients[] = $row['id'];
    } elseif ($group === 'all_delegates') {
        $r = $conn->query("SELECT id FROM users WHERE role='delegate' AND is_active=1");
        while ($row = $r->fetch_assoc()) $recipients[] = $row['id'];
    } elseif ($group === 'director') {
        $r = $conn->query("SELECT id FROM users WHERE role='director' AND is_active=1");
        while ($row = $r->fetch_assoc()) $recipients[] = $row['id'];
    } elseif ($recipId) {
        $recipients[] = $recipId;
    }

    foreach ($recipients as $rid) {
        $conn->query("INSERT INTO notifications (recipient_id,sender_id,message,type) VALUES ($rid,$senderId,'$message','info')");
    }

    sendResponse(true, 'Sent to ' . count($recipients) . ' recipients', ['count' => count($recipients)]);
}
