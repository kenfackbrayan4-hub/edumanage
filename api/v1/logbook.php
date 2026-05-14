<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method  = $_SERVER['REQUEST_METHOD'];
$role    = $_SESSION['role'];
$userId  = $_SESSION['user_id'];

if ($method === 'GET') {
    // Delegate restricted to their own classroom
    if ($role === 'delegate') {
        $r = $conn->query("SELECT id FROM classrooms WHERE delegate_id=$userId LIMIT 1");
        $row = $r->fetch_assoc();
        $classroomId = $row ? $row['id'] : null;
        if (!$classroomId) sendResponse(true, '', []);
    } else {
        $classroomId = isset($_GET['classroom_id']) ? intval($_GET['classroom_id']) : null;
    }

    $where = ['1=1'];
    if ($classroomId) $where[] = "ss.classroom_id=$classroomId";

    $sql = "SELECT le.*, ss.subject, ss.date AS session_date,
            c.name AS classroom_name, c.specialty, c.level,
            u.name AS delegate_name
            FROM logbook_entries le
            JOIN student_sessions ss ON ss.id = le.session_id
            JOIN classrooms c ON c.id = ss.classroom_id
            JOIN users u ON u.id = le.delegate_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY le.date DESC";

    $r = $conn->query($sql);
    sendResponse(true, '', $r ? $r->fetch_all(MYSQLI_ASSOC) : []);
}

if ($method === 'POST') {
    requireApiAuth('delegate');
    $d          = json_decode(file_get_contents('php://input'), true);
    $sessionId  = intval($d['session_id']    ?? 0);
    $topic      = $conn->real_escape_string(trim($d['topic_covered'] ?? ''));
    $chapter    = $conn->real_escape_string(trim($d['chapter']       ?? ''));
    $notes      = $conn->real_escape_string(trim($d['notes']         ?? ''));
    $date       = $conn->real_escape_string($d['date'] ?? date('Y-m-d'));
    $delegateId = $userId;

    if (!$sessionId || !$topic) sendResponse(false, 'Session and topic required');

    // Verify the session belongs to this delegate's classroom
    $r = $conn->query("SELECT id FROM classrooms WHERE delegate_id=$delegateId LIMIT 1");
    $cls = $r->fetch_assoc();
    if ($cls) {
        $clsId = $cls['id'];
        $chk = $conn->query("SELECT id FROM student_sessions WHERE id=$sessionId AND classroom_id=$clsId");
        if ($chk->num_rows === 0) sendResponse(false, 'Session does not belong to your classroom');
    }

    $semester = $conn->real_escape_string($d['semester'] ?? '1');
    $conn->query("INSERT INTO logbook_entries (session_id,delegate_id,topic_covered,chapter,notes,date) VALUES ($sessionId,$delegateId,'$topic','$chapter','$notes','$date')")
        ? sendResponse(true, 'Logbook entry saved', ['id'=>$conn->insert_id])
        : sendResponse(false, $conn->error);
}
