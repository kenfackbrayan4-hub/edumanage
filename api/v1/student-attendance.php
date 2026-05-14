<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method  = $_SERVER['REQUEST_METHOD'];
$role    = $_SESSION['role'];
$userId  = $_SESSION['user_id'];

// ── Helper: get delegate's classroom id ─────────────────────────
function getDelegateClassroomId($conn, $userId) {
    $r = $conn->query("SELECT id FROM classrooms WHERE delegate_id=$userId LIMIT 1");
    $row = $r->fetch_assoc();
    return $row ? $row['id'] : null;
}

if ($method === 'GET') {
    $date        = isset($_GET['date']) ? $conn->real_escape_string($_GET['date']) : date('Y-m-d');
    $classroomId = isset($_GET['classroom_id']) ? intval($_GET['classroom_id']) : null;
    $sessionId   = isset($_GET['session_id'])   ? intval($_GET['session_id'])   : null;

    // Delegates always restricted to their own classroom
    if ($role === 'delegate') {
        $classroomId = getDelegateClassroomId($conn, $userId);
        if (!$classroomId) sendResponse(false, 'No classroom assigned to your account');
    }

    if ($sessionId) {
        $r = $conn->query(
            "SELECT ae.*, s.name AS student_name, s.student_number
             FROM student_attendance_entries ae
             JOIN students s ON s.id = ae.student_id
             WHERE ae.session_id=$sessionId ORDER BY s.name"
        );
        sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
    }

    $where = ["ss.date='$date'"];
    if ($classroomId) $where[] = "ss.classroom_id=$classroomId";

    $sql = "SELECT ss.*, c.name AS classroom_name, c.specialty, c.level,
            t.subject AS timetable_subject, u.name AS delegate_name,
            COUNT(CASE WHEN ae.status='present'   THEN 1 END) AS present_count,
            COUNT(CASE WHEN ae.status='absent'    THEN 1 END) AS absent_count,
            COUNT(CASE WHEN ae.status='late'      THEN 1 END) AS late_count,
            COUNT(CASE WHEN ae.status='justified' THEN 1 END) AS justified_count,
            COUNT(ae.id) AS total
            FROM student_sessions ss
            JOIN classrooms c ON c.id = ss.classroom_id
            LEFT JOIN timetable t ON t.id = ss.timetable_id
            LEFT JOIN users u ON u.id = ss.delegate_id
            LEFT JOIN student_attendance_entries ae ON ae.session_id = ss.id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY ss.id ORDER BY ss.submitted_at DESC";

    $r = $conn->query($sql);
    sendResponse(true, '', $r ? $r->fetch_all(MYSQLI_ASSOC) : []);
}

if ($method === 'POST') {
    requireApiAuth('delegate');

    $d           = json_decode(file_get_contents('php://input'), true);
    $timetableId = intval($d['timetable_id']  ?? 0) ?: null;
    $subject     = $conn->real_escape_string(trim($d['subject'] ?? 'Session'));
    $date        = $conn->real_escape_string($d['date'] ?? date('Y-m-d'));
    $entries     = $d['entries'] ?? [];
    $delegateId  = $userId;

    // ALWAYS use the delegate's own classroom — never trust client-sent classroom_id
    $classroomId = getDelegateClassroomId($conn, $delegateId);
    if (!$classroomId) sendResponse(false, 'No classroom assigned to your account. Contact admin.');
    if (empty($entries)) sendResponse(false, 'No student entries provided');

    // Create session
    $tidSql = $timetableId ? $timetableId : 'NULL';
    $conn->query("INSERT INTO student_sessions (classroom_id,timetable_id,delegate_id,subject,date) VALUES ($classroomId,$tidSql,$delegateId,'$subject','$date')");
    $sessionId = $conn->insert_id;
    if (!$sessionId) sendResponse(false, 'Failed to create session: ' . $conn->error);

    // Insert entries
    $absentCount = 0;
    $allowedStatuses = ['present', 'absent', 'late', 'justified'];
    foreach ($entries as $e) {
        $studentId = intval($e['student_id'] ?? 0);
        $status    = $e['status'] ?? 'present';
        if (!in_array($status, $allowedStatuses, true)) $status = 'present';
        $status    = $conn->real_escape_string($status);
        if (!$studentId) continue;
        $belongs = $conn->query("SELECT id FROM students WHERE id=$studentId AND classroom_id=$classroomId AND is_active=1 LIMIT 1");
        if (!$belongs || !$belongs->num_rows) continue;
        $conn->query("INSERT INTO student_attendance_entries (session_id,student_id,status) VALUES ($sessionId,$studentId,'$status')");
        if ($status === 'absent') $absentCount++;
    }

    // Notify admin + director of absences
    if ($absentCount > 0) {
        $cls = $conn->query("SELECT name,specialty,level FROM classrooms WHERE id=$classroomId")->fetch_assoc();
        $msg = $conn->real_escape_string("⚠️ {$absentCount} student(s) absent in {$cls['name']} ({$cls['specialty']} Y{$cls['level']}) on $date");
        $admins = $conn->query("SELECT id FROM users WHERE role IN ('admin','director') AND is_active=1");
        while ($a = $admins->fetch_assoc()) {
            $rid = $a['id'];
            $conn->query("INSERT INTO notifications (recipient_id,sender_id,message,type) VALUES ($rid,$delegateId,'$msg','warning')");
        }
    }

    sendResponse(true, 'Attendance saved', ['session_id' => $sessionId, 'absent' => $absentCount]);
}
