<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();

$from = $conn->real_escape_string($_GET['from'] ?? date('Y-m-d', strtotime('-7 days')));
$to   = $conn->real_escape_string($_GET['to']   ?? date('Y-m-d'));

$sql = "SELECT u.id, u.name, u.faculty,
        COALESCE(SUM(ta.hours_done),0) AS total_hours,
        COUNT(ta.id) AS days_present
        FROM users u
        LEFT JOIN teacher_attendance ta ON ta.teacher_id=u.id AND ta.date BETWEEN '$from' AND '$to'
        WHERE u.role='teacher' AND u.is_active=1
        GROUP BY u.id ORDER BY total_hours DESC";

$result = $conn->query($sql);
sendResponse(true, '', $result->fetch_all(MYSQLI_ASSOC));
