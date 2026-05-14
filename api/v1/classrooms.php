<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $role   = $_SESSION['role'];
    $userId = $_SESSION['user_id'];

    // ── FIX: Delegates ONLY see their own classroom ──────────────────────────
    if ($role === 'delegate') {
        $r = $conn->query(
            "SELECT c.*, u.name AS delegate_name,
             (SELECT COUNT(*) FROM students s WHERE s.classroom_id=c.id AND s.is_active=1) AS student_count
             FROM classrooms c
             LEFT JOIN users u ON u.id=c.delegate_id
             WHERE c.delegate_id=$userId"
        );
        sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
    }

    // Admin, director, teacher see all classrooms
    $r = $conn->query(
        "SELECT c.*, u.name AS delegate_name,
         (SELECT COUNT(*) FROM students s WHERE s.classroom_id=c.id AND s.is_active=1) AS student_count
         FROM classrooms c
         LEFT JOIN users u ON u.id=c.delegate_id
         ORDER BY c.faculty, c.specialty, c.level, c.name"
    );
    sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
}

if ($method === 'POST') {
    requireApiAuth('admin');
    $d = json_decode(file_get_contents('php://input'), true);
    $name    = $conn->real_escape_string(trim($d['name']          ?? ''));
    $faculty = $conn->real_escape_string(trim($d['faculty']       ?? 'General'));
    $spec    = $conn->real_escape_string(trim($d['specialty']     ?? ''));
    $level   = intval($d['level']       ?? 1);
    $year    = $conn->real_escape_string(trim($d['academic_year'] ?? ''));
    $delId   = isset($d['delegate_id']) && $d['delegate_id'] ? intval($d['delegate_id']) : 'NULL';

    if (!$name || !$spec) sendResponse(false, 'Name and specialty required');
    $conn->query("INSERT INTO classrooms (name,faculty,specialty,level,academic_year,delegate_id) VALUES ('$name','$faculty','$spec',$level,'$year',$delId)")
        ? sendResponse(true, 'Classroom created', ['id'=>$conn->insert_id]) : sendResponse(false, $conn->error);
}

if ($method === 'PUT') {
    requireApiAuth('admin');
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = intval($d['id'] ?? 0);
    if (!$id) sendResponse(false, 'Invalid ID');

    if (isset($d['name'])) {
        $name  = $conn->real_escape_string(trim($d['name']          ?? ''));
        $faculty = $conn->real_escape_string(trim($d['faculty']     ?? 'General'));
        $spec  = $conn->real_escape_string(trim($d['specialty']     ?? ''));
        $level = intval($d['level'] ?? 1);
        $year  = $conn->real_escape_string(trim($d['academic_year'] ?? ''));
        $delId = isset($d['delegate_id']) && $d['delegate_id'] ? intval($d['delegate_id']) : 'NULL';
        $sql   = "UPDATE classrooms SET name='$name',faculty='$faculty',specialty='$spec',level=$level,academic_year='$year',delegate_id=$delId WHERE id=$id";
    } else {
        $delId = isset($d['delegate_id']) && $d['delegate_id'] ? intval($d['delegate_id']) : 'NULL';
        $sql   = "UPDATE classrooms SET delegate_id=$delId WHERE id=$id";
    }
    $conn->query($sql) ? sendResponse(true, 'Updated') : sendResponse(false, $conn->error);
}

if ($method === 'DELETE') {
    requireApiAuth('admin');
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = intval($d['id'] ?? 0);
    $conn->query("DELETE FROM classrooms WHERE id=$id")
        ? sendResponse(true, 'Deleted') : sendResponse(false, $conn->error);
}
