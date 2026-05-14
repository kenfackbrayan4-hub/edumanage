<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $classroomId = isset($_GET['classroom_id']) ? intval($_GET['classroom_id']) : null;
    $subject     = $_GET['subject'] ?? null;
    $role        = $_SESSION['role'];
    $userId      = $_SESSION['user_id'];

    $where = ['1=1'];
    if ($role === 'teacher') $where[] = "m.teacher_id=$userId";
    if ($classroomId)        $where[] = "m.classroom_id=$classroomId";
    if ($subject)            { $s = $conn->real_escape_string($subject); $where[] = "m.subject='$s'"; }

    $sql = 'SELECT m.*, s.name AS student_name, s.student_number,
            c.name AS classroom_name, u.name AS teacher_name
            FROM marks m
            JOIN students s ON s.id=m.student_id
            JOIN classrooms c ON c.id=m.classroom_id
            JOIN users u ON u.id=m.teacher_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY m.date DESC, s.name';
    $result = $conn->query($sql);
    sendResponse(true, '', $result ? $result->fetch_all(MYSQLI_ASSOC) : []);
}

if ($method === 'POST') {
    requireApiAuth('teacher');
    $d           = json_decode(file_get_contents('php://input'), true);
    $studentId   = intval($d['student_id']   ?? 0);
    $classroomId = intval($d['classroom_id'] ?? 0);
    $subject     = $conn->real_escape_string(trim($d['subject']   ?? ''));
    $markType    = $conn->real_escape_string(trim($d['mark_type'] ?? 'exam'));
    $score       = floatval($d['score']   ?? 0);
    $maxScore    = floatval($d['max_score'] ?? 20);
    $comment     = $conn->real_escape_string(trim($d['comment']   ?? ''));
    $date        = $conn->real_escape_string($d['date'] ?? date('Y-m-d'));
    $teacherId   = $_SESSION['user_id'];
    if (!$studentId || !$classroomId || !$subject) sendResponse(false, 'Missing required fields');
    $sql = "INSERT INTO marks (student_id,teacher_id,classroom_id,subject,mark_type,score,max_score,comment,date)
            VALUES ($studentId,$teacherId,$classroomId,'$subject','$markType',$score,$maxScore,'$comment','$date')";
    $conn->query($sql) ? sendResponse(true,'Mark added',['id'=>$conn->insert_id]) : sendResponse(false,$conn->error);
}

if ($method === 'DELETE') {
    $d = json_decode(file_get_contents('php://input'), true);
    $id = intval($d['id'] ?? 0);
    $tid = $_SESSION['user_id'];
    $conn->query("DELETE FROM marks WHERE id=$id AND teacher_id=$tid")
        ? sendResponse(true,'Deleted') : sendResponse(false,'Failed');
}
