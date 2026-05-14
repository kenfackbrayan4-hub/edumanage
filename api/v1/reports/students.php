<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();

$from = $conn->real_escape_string($_GET['from'] ?? date('Y-m-d', strtotime('-7 days')));
$to   = $conn->real_escape_string($_GET['to']   ?? date('Y-m-d'));

$sql = "SELECT s.id AS student_id, s.name AS student_name, s.student_number, c.name AS classroom_name, c.faculty, c.specialty,
        COALESCE(sf.status,'unpaid') AS fee_status,
        COUNT(CASE WHEN ae.status='absent' AND ss.id IS NOT NULL THEN 1 END) AS absence_count,
        COUNT(ss.id) AS total_sessions,
        ROUND(COUNT(CASE WHEN ae.status='absent' AND ss.id IS NOT NULL THEN 1 END) / NULLIF(COUNT(ss.id),0) * 100, 1) AS absence_rate
        FROM students s
        JOIN classrooms c ON c.id=s.classroom_id
        LEFT JOIN student_fees sf ON sf.student_id=s.id AND sf.academic_year=c.academic_year
        LEFT JOIN student_attendance_entries ae ON ae.student_id=s.id
        LEFT JOIN student_sessions ss ON ss.id=ae.session_id AND ss.date BETWEEN '$from' AND '$to'
        WHERE s.is_active=1
        GROUP BY s.id HAVING absence_count > 0
        ORDER BY absence_count DESC LIMIT 50";

$result = $conn->query($sql);
sendResponse(true, '', $result->fetch_all(MYSQLI_ASSOC));
