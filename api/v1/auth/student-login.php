<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendResponse(false, 'Method not allowed');
$d   = json_decode(file_get_contents('php://input'), true);
$num = $conn->real_escape_string(trim($d['student_number'] ?? ''));
$pwd = $d['password'] ?? '';

if (!$num || !$pwd) sendResponse(false, 'Student number and password required');

$r = $conn->query(
  "SELECT s.*, c.name AS classroom_name, c.faculty, c.specialty, c.level, c.id AS classroom_id
   FROM students s
   JOIN classrooms c ON c.id = s.classroom_id
   WHERE s.student_number = '$num' AND s.is_active = 1"
);
$student = $r->fetch_assoc();
if (!$student) sendResponse(false, 'Student number not found');

// If no password set yet, default password = student_number
$storedHash = $student['password_hash'];
if (!$storedHash) {
  // First login: default password is the student number
  if ($pwd !== $student['student_number']) {
    sendResponse(false, 'Incorrect password. Your default password is your student number.');
  }
  // Set a real password hash now
  $hash = password_hash($pwd, PASSWORD_BCRYPT);
  $sid  = $student['id'];
  $conn->query("UPDATE students SET password_hash='$hash' WHERE id=$sid");
} else {
  if (!password_verify($pwd, $storedHash)) {
    sendResponse(false, 'Incorrect password');
  }
}

// Update last login
$sid = $student['id'];
$conn->query("UPDATE students SET last_login=NOW() WHERE id=$sid");

$_SESSION['student_id']      = $student['id'];
$_SESSION['student_name']    = $student['name'];
$_SESSION['student_number']  = $student['student_number'];
$_SESSION['classroom_id']    = $student['classroom_id'];
$_SESSION['classroom_name']  = $student['classroom_name'];
$_SESSION['faculty']         = $student['faculty'];
$_SESSION['specialty']       = $student['specialty'];
$_SESSION['level']           = $student['level'];
$_SESSION['role']            = 'student';

sendResponse(true, 'Login successful', ['name' => $student['name']]);
