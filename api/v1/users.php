<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth('admin');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['faculties'])) {
        $r = $conn->query("SELECT DISTINCT faculty FROM classrooms ORDER BY faculty");
        $faculties = array_column($r->fetch_all(MYSQLI_ASSOC), 'faculty');
        sendResponse(true, '', $faculties);
    }
    $role = isset($_GET['role']) ? $conn->real_escape_string($_GET['role']) : null;
    if ($role) {
        $r = $conn->query("SELECT id,name,email,role,faculty,phone,is_active,created_at FROM users WHERE role='$role' ORDER BY name");
    } else {
        $r = $conn->query("SELECT id,name,email,role,faculty,phone,is_active,created_at FROM users ORDER BY role,name");
    }
    sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
}

if ($method === 'POST') {
    $d        = json_decode(file_get_contents('php://input'), true);
    $name     = $conn->real_escape_string(trim($d['name']     ?? ''));
    $email    = $conn->real_escape_string(trim($d['email']    ?? ''));
    $password = $d['password']      ?? '';
    $role     = $conn->real_escape_string($d['role'] ?? '');
    $faculty  = $conn->real_escape_string(trim($d['faculty']  ?? ''));
    $phone    = $conn->real_escape_string(trim($d['phone']    ?? ''));
    $classroomId = intval($d['classroom_id'] ?? 0);
    $studentId   = intval($d['student_id']   ?? 0);

    if (!$name || !$email || !$password || !$role) sendResponse(false, 'Missing required fields');
    if (strlen($password) < 6) sendResponse(false, 'Password must be at least 6 characters');

    // Validate delegate must be an existing student
    if ($role === 'delegate') {
        if (!$classroomId) sendResponse(false, 'Delegates must be assigned to a classroom');
        if (!$studentId) sendResponse(false, 'Delegate must be selected from the classroom student list');
        // Verify student belongs to that classroom
        $chk = $conn->query("SELECT id FROM students WHERE id=$studentId AND classroom_id=$classroomId AND is_active=1");
        if ($chk->num_rows === 0) sendResponse(false, 'Selected student is not enrolled in that classroom');
    }

    // Validate teacher faculty must match an existing classroom faculty
    if ($role === 'teacher' && $faculty) {
        $chk = $conn->query("SELECT id FROM classrooms WHERE faculty='$faculty' LIMIT 1");
        if ($chk->num_rows === 0) {
            sendResponse(false, "Faculty '$faculty' does not match any existing classroom faculty. Choose from the available list.");
        }
    }

    // Check email uniqueness
    $chk = $conn->query("SELECT id FROM users WHERE email='$email'");
    if ($chk->num_rows > 0) sendResponse(false, 'Email already exists');

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $conn->query("INSERT INTO users (name,email,password_hash,role,faculty,phone) VALUES ('$name','$email','$hash','$role','$faculty','$phone')");
    $userId = $conn->insert_id;
    if (!$userId) sendResponse(false, $conn->error);

    // Assign delegate to classroom
    if ($role === 'delegate' && $classroomId) {
        $conn->query("UPDATE classrooms SET delegate_id=$userId WHERE id=$classroomId");
    }

    sendResponse(true, 'Account created', ['id' => $userId]);
}

if ($method === 'PUT') {
    $d        = json_decode(file_get_contents('php://input'), true);
    $id       = intval($d['id']      ?? 0);
    $name     = $conn->real_escape_string(trim($d['name']    ?? ''));
    $email    = $conn->real_escape_string(trim($d['email']   ?? ''));
    $faculty  = $conn->real_escape_string(trim($d['faculty'] ?? ''));
    $password = $d['password'] ?? '';

    if (!$id || !$name || !$email) sendResponse(false, 'Missing fields');

    if ($password) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $conn->query("UPDATE users SET name='$name',email='$email',faculty='$faculty',password_hash='$hash' WHERE id=$id");
    } else {
        $conn->query("UPDATE users SET name='$name',email='$email',faculty='$faculty' WHERE id=$id");
    }
    $conn->affected_rows >= 0 ? sendResponse(true, 'Updated') : sendResponse(false, 'Update failed');
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = intval($d['id'] ?? 0);
    if (!$id) sendResponse(false, 'Invalid ID');
    if ($id === $_SESSION['user_id']) sendResponse(false, 'Cannot delete your own account');
    $conn->query("DELETE FROM users WHERE id=$id");
    $conn->affected_rows > 0 ? sendResponse(true, 'Deleted') : sendResponse(false, 'Delete failed');
}
