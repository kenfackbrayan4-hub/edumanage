<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $classId = isset($_GET['classroom_id']) ? intval($_GET['classroom_id']) : null;
    if ($classId) {
        $r = $conn->query("SELECT s.*, c.name AS classroom_name, c.faculty, c.specialty, c.level
             FROM students s JOIN classrooms c ON c.id=s.classroom_id
             WHERE s.classroom_id=$classId AND s.is_active=1 ORDER BY s.name");
    } else {
        $r = $conn->query("SELECT s.*, c.name AS classroom_name, c.faculty, c.specialty, c.level
             FROM students s JOIN classrooms c ON c.id=s.classroom_id
             WHERE s.is_active=1 ORDER BY c.faculty,c.specialty,c.level,s.name");
    }
    sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
}

if ($method === 'POST') {
    requireApiAuth('admin');
    $d = json_decode(file_get_contents('php://input'), true);

    // Bulk import
    if (isset($d['bulk'])) {
        $imported = 0;
        foreach ($d['bulk'] as $s) {
            $name   = $conn->real_escape_string(trim($s['name']           ?? ''));
            $num    = $conn->real_escape_string(trim($s['student_number'] ?? ''));
            $clsId  = intval($s['classroom_id'] ?? 0);
            if (!$name || !$num || !$clsId) continue;
            if ($conn->query("INSERT IGNORE INTO students (name,student_number,classroom_id) VALUES ('$name','$num',$clsId)"))
                $imported++;
        }
        sendResponse(true, "Imported $imported students", ['imported' => $imported]);
    }

    $name   = $conn->real_escape_string(trim($d['name']           ?? ''));
    $num    = $conn->real_escape_string(trim($d['student_number'] ?? ''));
    $clsId  = intval($d['classroom_id'] ?? 0);
    $email  = $conn->real_escape_string(trim($d['email']          ?? ''));
    $phone  = $conn->real_escape_string(trim($d['phone']          ?? ''));

    if (!$name || !$num || !$clsId) sendResponse(false, 'Name, number and classroom required');

    $chk = $conn->query("SELECT id FROM students WHERE student_number='$num'");
    if ($chk->num_rows > 0) sendResponse(false, 'Student number already exists');

    $sql = "INSERT INTO students (name,student_number,classroom_id,email,phone) VALUES ('$name','$num',$clsId,'$email','$phone')";
    $conn->query($sql) ? sendResponse(true, 'Student added', ['id'=>$conn->insert_id]) : sendResponse(false, $conn->error);
}

if ($method === 'PUT') {
    requireApiAuth('admin');
    $d     = json_decode(file_get_contents('php://input'), true);
    $id    = intval($d['id'] ?? 0);
    if (!$id) sendResponse(false, 'Invalid ID');

    $name   = $conn->real_escape_string(trim($d['name']           ?? ''));
    $num    = $conn->real_escape_string(trim($d['student_number'] ?? ''));
    $clsId  = intval($d['classroom_id'] ?? 0);
    $email  = $conn->real_escape_string(trim($d['email']          ?? ''));
    $phone  = $conn->real_escape_string(trim($d['phone']          ?? ''));

    if (!$name || !$num || !$clsId) sendResponse(false, 'Missing required fields');

    // Check number uniqueness (excluding this student)
    $chk = $conn->query("SELECT id FROM students WHERE student_number='$num' AND id!=$id");
    if ($chk->num_rows > 0) sendResponse(false, 'Student number already used by another student');

    $sql = "UPDATE students SET name='$name',student_number='$num',classroom_id=$clsId,email='$email',phone='$phone' WHERE id=$id";
    $conn->query($sql) ? sendResponse(true, 'Student updated') : sendResponse(false, $conn->error);
}

if ($method === 'DELETE') {
    requireApiAuth('admin');
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = intval($d['id'] ?? 0);
    $conn->query("UPDATE students SET is_active=0 WHERE id=$id")
        ? sendResponse(true, 'Removed') : sendResponse(false, 'Failed');
}
