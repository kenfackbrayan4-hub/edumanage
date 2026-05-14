<?php
header('Content-Type: application/json');
if (session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';

if (!isset($_SESSION['student_id'])) { http_response_code(401); sendResponse(false,'Not authenticated'); }

$sid  = intval($_SESSION['student_id']);
$year = $conn->real_escape_string($_GET['year'] ?? '2024-2025');

$r = $conn->query("SELECT * FROM student_fees WHERE student_id=$sid AND academic_year='$year'");
$row = $r->fetch_assoc();

if (!$row) {
  // Return default unpaid record
  sendResponse(true,'',['status'=>'unpaid','amount_due'=>0,'amount_paid'=>0,'academic_year'=>$year]);
} else {
  sendResponse(true,'', $row);
}
