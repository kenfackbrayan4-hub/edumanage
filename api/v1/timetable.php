<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
// Allow student portal to read timetable (no staff auth required for GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['student_id']) && !isset($_SESSION['user_id'])) {
    // Student authenticated — allow read
    $classroomId = intval($_SESSION['classroom_id'] ?? 0);
    if (!$classroomId) { sendResponse(false, 'Student classroom not found'); }
    $r = $conn->query(
        "SELECT t.*, u.name AS teacher_name, u.faculty AS teacher_faculty,
                c.name AS classroom_name, c.faculty, c.specialty, c.level, c.id AS classroom_id
         FROM timetable t
         JOIN users u ON u.id=t.teacher_id
         JOIN classrooms c ON c.id=t.classroom_id
         WHERE t.classroom_id=$classroomId
         ORDER BY FIELD(t.day_of_week,'monday','tuesday','wednesday','thursday','friday','saturday'), t.start_time"
    );
    sendResponse(true, '', $r ? $r->fetch_all(MYSQLI_ASSOC) : []);
}
requireApiAuth();

$method  = $_SERVER['REQUEST_METHOD'];
$role    = $_SESSION['role'];
$userId  = $_SESSION['user_id'];

if ($method === 'GET') {
    $teacherId   = isset($_GET['teacher_id'])   ? intval($_GET['teacher_id'])   : null;
    $classroomId = isset($_GET['classroom_id']) ? intval($_GET['classroom_id']) : null;
    $day         = isset($_GET['day'])          ? $conn->real_escape_string($_GET['day']) : null;

    // Role-based restriction
    if ($role === 'teacher') $teacherId = $userId;
    if ($role === 'delegate') {
        // Get this delegate's classroom from DB — not from request
        $r = $conn->query("SELECT id FROM classrooms WHERE delegate_id=$userId LIMIT 1");
        $row = $r->fetch_assoc();
        $classroomId = $row ? $row['id'] : null;
        if (!$classroomId) sendResponse(true, 'No classroom assigned', []);
    }

    $where = ['1=1'];
    if ($teacherId)   $where[] = "t.teacher_id=$teacherId";
    if ($classroomId) $where[] = "t.classroom_id=$classroomId";
    if ($day)         $where[] = "t.day_of_week='$day'";

    $sql = "SELECT t.*, u.name AS teacher_name, u.faculty AS teacher_faculty,
            c.name AS classroom_name, c.faculty, c.specialty, c.level, c.id AS classroom_id
            FROM timetable t
            JOIN users u ON u.id=t.teacher_id
            JOIN classrooms c ON c.id=t.classroom_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(t.day_of_week,'monday','tuesday','wednesday','thursday','friday','saturday'), t.start_time";

    $r = $conn->query($sql);
    sendResponse(true, '', $r ? $r->fetch_all(MYSQLI_ASSOC) : []);
}

if ($method === 'POST') {
    requireApiAuth('admin');
    $d           = json_decode(file_get_contents('php://input'), true);
    $teacherId   = intval($d['teacher_id']            ?? 0);
    $classroomId = intval($d['classroom_id']           ?? 0);
    $subject     = $conn->real_escape_string(trim($d['subject']   ?? ''));
    $day         = $conn->real_escape_string($d['day_of_week']    ?? '');
    $start       = $conn->real_escape_string($d['start_time']     ?? '');
    $end         = $conn->real_escape_string($d['end_time']       ?? '');
    $hpw         = floatval($d['hours_per_week']        ?? 1.5);
    $hps         = floatval($d['total_hours_semester']  ?? 30);

    if (!$teacherId || !$classroomId || !$subject || !$day) sendResponse(false, 'Missing required fields');

    $conn->query("INSERT INTO timetable (classroom_id,teacher_id,subject,day_of_week,start_time,end_time,hours_per_week,total_hours_semester)
                  VALUES ($classroomId,$teacherId,'$subject','$day','$start','$end',$hpw,$hps)")
        ? sendResponse(true, 'Slot added', ['id'=>$conn->insert_id])
        : sendResponse(false, $conn->error);
}

if ($method === 'DELETE') {
    requireApiAuth('admin');
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = intval($d['id'] ?? 0);
    $conn->query("DELETE FROM timetable WHERE id=$id")
        ? sendResponse(true, 'Deleted') : sendResponse(false, 'Failed');
}
