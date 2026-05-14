<?php
header('Content-Type: application/json');
if (session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';

if (!isset($_SESSION['student_id'])) { http_response_code(401); sendResponse(false,'Not authenticated'); }

$sid = intval($_SESSION['student_id']);

$r = $conn->query(
  "SELECT m.*, u.name AS teacher_name
   FROM marks m
   JOIN users u ON u.id=m.teacher_id
   WHERE m.student_id=$sid
   ORDER BY m.date DESC, m.subject"
);
$rows = $r->fetch_all(MYSQLI_ASSOC);

// Group by subject for averages
$subjects = [];
foreach ($rows as $row) {
  $key = $row['subject'];
  if (!isset($subjects[$key])) $subjects[$key] = ['subject'=>$key,'marks'=>[],'avg'=>0];
  $subjects[$key]['marks'][] = $row;
}
foreach ($subjects as &$sub) {
  $pcts = array_map(fn($m)=>floatval($m['score'])/floatval($m['max_score'])*20, $sub['marks']);
  $sub['avg'] = round(array_sum($pcts)/count($pcts), 2);
}
unset($sub);

sendResponse(true, '', $rows); // flat list for dashboard; client can group
