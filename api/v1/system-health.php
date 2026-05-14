<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth('admin');

$today    = date('Y-m-d');
$todayDay = strtolower(date('l'));
$issues   = [];
$warnings = [];

// 1. Classrooms without delegates
$r = $conn->query("SELECT COUNT(*) AS c FROM classrooms WHERE delegate_id IS NULL");
$noDelegate = $r->fetch_assoc()['c'];
if ($noDelegate > 0)
    $warnings[] = ['type'=>'delegate', 'msg'=>"$noDelegate classroom(s) have no delegate assigned.", 'link'=>'/edumanage/admin/classrooms.php'];

// 2. Teachers without any timetable slot
$r = $conn->query("SELECT COUNT(*) AS c FROM users u WHERE u.role='teacher' AND u.is_active=1 AND NOT EXISTS (SELECT 1 FROM timetable t WHERE t.teacher_id=u.id)");
$noTimetable = $r->fetch_assoc()['c'];
if ($noTimetable > 0)
    $warnings[] = ['type'=>'timetable', 'msg'=>"$noTimetable teacher(s) have no timetable slots assigned.", 'link'=>'/edumanage/admin/timetable.php'];

// 3. Classrooms with no students
$r = $conn->query("SELECT COUNT(*) AS c FROM classrooms c WHERE (SELECT COUNT(*) FROM students s WHERE s.classroom_id=c.id AND s.is_active=1) = 0");
$noStudents = $r->fetch_assoc()['c'];
if ($noStudents > 0)
    $warnings[] = ['type'=>'students', 'msg'=>"$noStudents classroom(s) have no students yet.", 'link'=>'/edumanage/admin/students.php'];

// 4. Teachers scheduled today who haven't checked in AND it's past their expected time
$r = $conn->query(
    "SELECT u.name FROM timetable t
     JOIN users u ON u.id=t.teacher_id
     WHERE t.day_of_week='$todayDay'
       AND t.start_time < TIME(NOW())
       AND NOT EXISTS (SELECT 1 FROM teacher_attendance ta WHERE ta.teacher_id=t.teacher_id AND ta.date='$today')
     GROUP BY u.id"
);
$missing = $r->fetch_all(MYSQLI_ASSOC);
if (count($missing) > 0) {
    $names = implode(', ', array_column($missing, 'name'));
    $issues[] = ['type'=>'absent', 'msg'=>count($missing)." teacher(s) past their start time with no check-in today: $names", 'link'=>'/edumanage/admin/teacher-attendance.php'];
}

// 5. Pending requests older than 2 days
$r = $conn->query("SELECT COUNT(*) AS c FROM requests WHERE status='pending' AND submitted_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
$oldReqs = $r->fetch_assoc()['c'];
if ($oldReqs > 0)
    $warnings[] = ['type'=>'requests', 'msg'=>"$oldReqs request(s) have been pending for over 2 days.", 'link'=>'/edumanage/admin/requests.php'];

// Stats
$totalUsers     = $conn->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetch_row()[0];
$totalStudents  = $conn->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetch_row()[0];
$totalClasses   = $conn->query("SELECT COUNT(*) FROM classrooms")->fetch_row()[0];
$totalTimetable = $conn->query("SELECT COUNT(*) FROM timetable")->fetch_row()[0];

sendResponse(true, '', [
    'issues'          => $issues,
    'warnings'        => $warnings,
    'health_score'    => max(0, 100 - (count($issues)*20) - (count($warnings)*10)),
    'total_users'     => $totalUsers,
    'total_students'  => $totalStudents,
    'total_classrooms'=> $totalClasses,
    'timetable_slots' => $totalTimetable,
]);
