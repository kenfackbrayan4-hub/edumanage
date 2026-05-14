<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();

$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$todayDay  = strtolower(date('l'));   // e.g. "monday"
$yDay      = strtolower(date('l', strtotime('-1 day')));
$userId    = $_SESSION['user_id'];

// ── Scheduled today — count DISTINCT teachers on timetable for today ──────────
$r = $conn->query(
    "SELECT COUNT(DISTINCT t.teacher_id) AS cnt
     FROM timetable t
     JOIN users u ON u.id = t.teacher_id AND u.is_active = 1
     WHERE t.day_of_week = '$todayDay'"
);
$scheduledToday = $r->fetch_assoc()['cnt'] ?? 0;

// ── Checked-in today ──────────────────────────────────────────────────────────
$r = $conn->query(
    "SELECT COUNT(*) AS cnt FROM teacher_attendance WHERE date='$today' AND check_in IS NOT NULL"
);
$presentToday = $r->fetch_assoc()['cnt'] ?? 0;

// ── Late today ────────────────────────────────────────────────────────────────
$r = $conn->query(
    "SELECT COUNT(*) AS cnt FROM teacher_attendance WHERE date='$today' AND status='late'"
);
$lateToday = $r->fetch_assoc()['cnt'] ?? 0;

// ── Absent today = scheduled but not checked in ───────────────────────────────
$absentToday = max(0, $scheduledToday - $presentToday);

// ── Student absences TODAY only ───────────────────────────────────────────────
$r = $conn->query(
    "SELECT COUNT(*) AS cnt
     FROM student_attendance_entries ae
     JOIN student_sessions ss ON ss.id = ae.session_id
     WHERE ss.date = '$today' AND ae.status = 'absent'"
);
$studentAbsences = $r->fetch_assoc()['cnt'] ?? 0;

$r = $conn->query(
    "SELECT COUNT(*) AS cnt
     FROM student_attendance_entries ae
     JOIN student_sessions ss ON ss.id = ae.session_id
     WHERE ss.date = '$today' AND ae.status = 'present'"
);
$studentsPresent = $r->fetch_assoc()['cnt'] ?? 0;

$r = $conn->query(
    "SELECT COUNT(*) AS cnt
     FROM student_attendance_entries ae
     JOIN student_sessions ss ON ss.id = ae.session_id
     WHERE ss.date = '$today' AND ae.status = 'late'"
);
$studentsLate = $r->fetch_assoc()['cnt'] ?? 0;

// ── Totals ────────────────────────────────────────────────────────────────────
$totalTeachers  = $conn->query("SELECT COUNT(*) FROM users WHERE role='teacher' AND is_active=1")->fetch_row()[0];
$totalStudents  = $conn->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetch_row()[0];
$totalClassrooms= $conn->query("SELECT COUNT(*) FROM classrooms")->fetch_row()[0];
$pendingReqs    = $conn->query("SELECT COUNT(*) FROM requests WHERE status='pending'")->fetch_row()[0];
$unreadNotifs   = $conn->query("SELECT COUNT(*) FROM notifications WHERE recipient_id=$userId AND is_read=0")->fetch_row()[0];

// ── YESTERDAY summary ─────────────────────────────────────────────────────────
$r = $conn->query(
    "SELECT COUNT(DISTINCT t.teacher_id) AS cnt
     FROM timetable t
     JOIN users u ON u.id=t.teacher_id AND u.is_active=1
     WHERE t.day_of_week='$yDay'"
);
$ySched   = $r->fetch_assoc()['cnt'] ?? 0;
$yPresent = $conn->query("SELECT COUNT(*) FROM teacher_attendance WHERE date='$yesterday' AND check_in IS NOT NULL")->fetch_row()[0];
$yLate    = $conn->query("SELECT COUNT(*) FROM teacher_attendance WHERE date='$yesterday' AND status='late'")->fetch_row()[0];
$yAbsent  = max(0, $ySched - $yPresent);
$yStudentAbs = $conn->query(
    "SELECT COUNT(*) FROM student_attendance_entries ae
     JOIN student_sessions ss ON ss.id=ae.session_id
     WHERE ss.date='$yesterday' AND ae.status='absent'"
)->fetch_row()[0];

sendResponse(true, '', [
    'today'                => $today,
    'today_day'            => $todayDay,
    'scheduled_today'      => (int)$scheduledToday,
    'teachers_present'     => (int)$presentToday,
    'teachers_late'        => (int)$lateToday,
    'teachers_absent'      => (int)$absentToday,
    'student_absences'     => (int)$studentAbsences,
    'students_present'     => (int)$studentsPresent,
    'students_late'        => (int)$studentsLate,
    'pending_requests'     => (int)$pendingReqs,
    'unread_notifications' => (int)$unreadNotifs,
    'total_teachers'       => (int)$totalTeachers,
    'total_students'       => (int)$totalStudents,
    'total_classrooms'     => (int)$totalClassrooms,
    'yesterday'            => $yesterday,
    'y_scheduled'          => (int)$ySched,
    'y_present'            => (int)$yPresent,
    'y_late'               => (int)$yLate,
    'y_absent'             => (int)$yAbsent,
    'y_student_absences'   => (int)$yStudentAbs,
]);
