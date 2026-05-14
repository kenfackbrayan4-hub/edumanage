<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $status = $_GET['status'] ?? null;
    $limit  = intval($_GET['limit'] ?? 100);
    $role   = $_SESSION['role'];
    $userId = $_SESSION['user_id'];

    $where = ['1=1'];
    if ($status) { $s = $conn->real_escape_string($status); $where[] = "r.status='$s'"; }
    // Non-admin only see their own requests
    if (in_array($role, ['delegate','teacher','director'])) {
        $where[] = "r.sender_id=$userId";
    }

    $sql = "SELECT r.*, u.name AS sender_name, u.role AS sender_role
            FROM requests r JOIN users u ON u.id=r.sender_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.submitted_at DESC LIMIT $limit";

    $result = $conn->query($sql);
    sendResponse(true, '', $result ? $result->fetch_all(MYSQLI_ASSOC) : []);
}

if ($method === 'POST') {
    $d          = json_decode(file_get_contents('php://input'), true);
    $type       = $conn->real_escape_string($d['type']        ?? 'other');
    $desc       = $conn->real_escape_string($d['description'] ?? '');
    $sessionId  = intval($d['session_id']  ?? 0) ?: 'NULL';
    $senderId   = $_SESSION['user_id'];

    if (!$desc) sendResponse(false, 'Description required');

    $sql = "INSERT INTO requests (sender_id,type,description,session_id) VALUES ($senderId,'$type','$desc',$sessionId)";
    if ($conn->query($sql)) {
        // Notify all admins
        $admins = $conn->query("SELECT id FROM users WHERE role='admin'");
        while ($a = $admins->fetch_assoc()) {
            createNotification($conn, $a['id'], "New request from {$_SESSION['name']}: $type", 'warning', '/edumanage/admin/requests.php');
        }
        sendResponse(true, 'Request submitted', ['id'=>$conn->insert_id]);
    }
    sendResponse(false, $conn->error);
}

if ($method === 'PUT') {
    requireApiAuth('admin');
    $d        = json_decode(file_get_contents('php://input'), true);
    $id       = intval($d['id']             ?? 0);
    $status   = $conn->real_escape_string($d['status']         ?? '');
    $response = $conn->real_escape_string($d['admin_response'] ?? '');
    $adminId  = $_SESSION['user_id'];

    if (!$id || !$status) sendResponse(false, 'Missing fields');

    $sql = "UPDATE requests SET status='$status', admin_response='$response', handled_by=$adminId WHERE id=$id";
    if ($conn->query($sql)) {
        // Notify requester
        $req = $conn->query("SELECT sender_id,type FROM requests WHERE id=$id")->fetch_assoc();
        if ($req) {
            $msg = "Your request ({$req['type']}) has been $status" . ($response ? ": $response" : '');
            createNotification($conn, $req['sender_id'], $msg, $status === 'resolved' ? 'success' : 'danger');
        }
        sendResponse(true, 'Request updated');
    }
    sendResponse(false, $conn->error);
}
