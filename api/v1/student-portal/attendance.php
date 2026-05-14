<?php
header('Content-Type: application/json');
if (session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';

if (!isset($_SESSION['student_id'])) { http_response_code(401); sendResponse(false,'Not authenticated'); }

$sid  = intval($_SESSION['student_id']);
$from = isset($_GET['from']) ? $conn->real_escape_string($_GET['from']) : '2024-09-01';
$to   = isset($_GET['to'])   ? $conn->real_escape_string($_GET['to'])   : date('Y-m-d');

// Summary
$r = $conn->query(
  "SELECT
     COUNT(CASE WHEN ae.status='present'   THEN 1 END) AS present,
     COUNT(CASE WHEN ae.status='absent'    THEN 1 END) AS absent,
     COUNT(CASE WHEN ae.status='late'      THEN 1 END) AS late,
     COUNT(CASE WHEN ae.status='justified' THEN 1 END) AS justified,
     COUNT(ae.id) AS total
   FROM student_attendance_entries ae
   JOIN student_sessions ss ON ss.id=ae.session_id
   WHERE ae.student_id=$sid AND ss.date BETWEEN '$from' AND '$to'"
);
$summary = $r->fetch_assoc();

// Detail rows
$r = $conn->query(
  "SELECT ae.status, ss.date, ss.subject,
          c.name AS classroom_name, c.specialty,
          u.name AS delegate_name
   FROM student_attendance_entries ae
   JOIN student_sessions ss ON ss.id=ae.session_id
   JOIN classrooms c ON c.id=ss.classroom_id
   JOIN users u ON u.id=ss.delegate_id
   WHERE ae.student_id=$sid AND ss.date BETWEEN '$from' AND '$to'
   ORDER BY ss.date DESC
   LIMIT 200"
);
$rows = $r->fetch_all(MYSQLI_ASSOC);

sendResponse(true, '', ['summary'=>$summary, 'records'=>$rows]);
