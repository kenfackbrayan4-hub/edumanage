<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendResponse(false, 'Method not allowed');

$data = json_decode(file_get_contents('php://input'), true);
$email    = trim($data['email']    ?? '');
$password = trim($data['password'] ?? '');

if (!$email || !$password) sendResponse(false, 'Email and password required');

$stmt = $conn->prepare('SELECT id, name, email, password_hash, role, faculty, is_active FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($password, $user['password_hash'])) {
    sendResponse(false, 'Invalid email or password');
}

if (!$user['is_active']) sendResponse(false, 'Account is inactive. Contact administrator.');

$_SESSION['user_id'] = $user['id'];
$_SESSION['name']    = $user['name'];
$_SESSION['email']   = $user['email'];
$_SESSION['role']    = $user['role'];
$_SESSION['faculty'] = $user['faculty'];

sendResponse(true, 'Login successful', [
    'id'    => $user['id'],
    'name'  => $user['name'],
    'email' => $user['email'],
    'role'  => $user['role'],
]);
