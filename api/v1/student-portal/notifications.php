<?php
header('Content-Type: application/json');
if (session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/api.php';
if (!isset($_SESSION['student_id'])) { http_response_code(401); sendResponse(false,'Not authenticated'); }
$sid = intval($_SESSION['student_id']);

if ($_SERVER['REQUEST_METHOD']==='POST') {
  $d  = json_decode(file_get_contents('php://input'),true);
  $id = intval($d['id']??0);
  $conn->query("UPDATE notifications SET is_read=1 WHERE id=$id AND recipient_id=$sid");
  sendResponse(true,'Marked read');
}
$r = $conn->query("SELECT * FROM notifications WHERE recipient_id=$sid ORDER BY sent_at DESC LIMIT 50");
sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
