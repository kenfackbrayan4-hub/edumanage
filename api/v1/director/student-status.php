<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth(['admin','director']);

$year = $conn->real_escape_string($_GET['year'] ?? '2024-2025');
$faculty = isset($_GET['faculty']) ? $conn->real_escape_string(trim($_GET['faculty'])) : '';
$classroomId = isset($_GET['classroom_id']) ? intval($_GET['classroom_id']) : 0;

$where = ['s.is_active=1'];
if ($faculty !== '') $where[] = "c.faculty='$faculty'";
if ($classroomId) $where[] = "s.classroom_id=$classroomId";

$sql = "SELECT
          s.id AS student_id, s.name AS student_name, s.student_number, s.email, s.phone,
          c.id AS classroom_id, c.name AS classroom_name, c.faculty, c.specialty, c.level,
          COALESCE(sf.status,'unpaid') AS fee_status,
          COALESCE(sf.amount_due,0) AS amount_due,
          COALESCE(sf.amount_paid,0) AS amount_paid,
          COUNT(ae.id) AS attendance_records,
          SUM(CASE WHEN ae.status='absent' THEN 1 ELSE 0 END) AS absences,
          SUM(CASE WHEN ae.status='late' THEN 1 ELSE 0 END) AS late_count,
          ROUND(AVG(CASE WHEN m.max_score > 0 THEN (m.score / m.max_score) * 20 ELSE NULL END), 2) AS average_mark
        FROM students s
        JOIN classrooms c ON c.id=s.classroom_id
        LEFT JOIN student_fees sf ON sf.student_id=s.id AND sf.academic_year='$year'
        LEFT JOIN student_attendance_entries ae ON ae.student_id=s.id
        LEFT JOIN marks m ON m.student_id=s.id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY s.id
        ORDER BY c.faculty, c.specialty, c.level, s.name";

$result = $conn->query($sql);
sendResponse(true, '', $result ? $result->fetch_all(MYSQLI_ASSOC) : []);
