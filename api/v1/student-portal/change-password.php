<?php
header('Content-Type: application/json');
if (session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';
if (!isset($_SESSION['student_id'])) { http_response_code(401); sendResponse(false,'Not authenticated'); }
$d      = json_decode(file_get_contents('php://input'),true);
$oldPwd = $d['old_password'] ?? '';
$newPwd = $d['new_password'] ?? '';
$sid    = intval($_SESSION['student_id']);
if (!$oldPwd||!$newPwd) sendResponse(false,'All fields required');
if (strlen($newPwd)<6)  sendResponse(false,'Password must be at least 6 characters');
$r = $conn->query("SELECT password_hash,student_number FROM students WHERE id=$sid");
$student = $r->fetch_assoc();
$stored  = $student['password_hash'];
// Verify old password (could be hash or default = student_number)
$valid = $stored ? password_verify($oldPwd,$stored) : ($oldPwd===$student['student_number']);
if (!$valid) sendResponse(false,'Current password is incorrect');
$hash = password_hash($newPwd, PASSWORD_BCRYPT);
$hash = $conn->real_escape_string($hash);
$conn->query("UPDATE students SET password_hash='$hash' WHERE id=$sid");
sendResponse(true,'Password changed successfully');
