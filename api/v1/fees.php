<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $classroomId = isset($_GET['classroom_id']) ? intval($_GET['classroom_id']) : null;
    $year        = $conn->real_escape_string($_GET['year'] ?? '2024-2025');
    $status      = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : null;

    $where = ["sf.academic_year='$year'"];
    if ($classroomId) $where[] = "s.classroom_id=$classroomId";
    if ($status)      $where[] = "sf.status='$status'";

    $sql = "SELECT s.id AS student_id, s.name AS student_name, s.student_number,
                   c.name AS classroom_name, c.faculty, c.specialty, c.level,
                   COALESCE(sf.status,'unpaid')           AS status,
                   COALESCE(sf.amount_due,0)              AS amount_due,
                   COALESCE(sf.amount_paid,0)             AS amount_paid,
                   sf.last_payment, sf.notes, sf.academic_year
            FROM students s
            JOIN classrooms c ON c.id=s.classroom_id
            LEFT JOIN student_fees sf ON sf.student_id=s.id AND sf.academic_year='$year'
            WHERE s.is_active=1
              " . ($where ? 'AND ' . implode(' AND ', array_filter($where, fn($w) => strpos($w,'sf.')!==false || strpos($w,'s.classroom')!==false)) : '') . "
            ORDER BY c.faculty, c.specialty, c.level, s.name";

    // Rebuild properly
    $conditions = ["s.is_active=1"];
    if ($classroomId) $conditions[] = "s.classroom_id=$classroomId";
    if ($status)      $conditions[] = "COALESCE(sf.status,'unpaid')='$status'";

    $sql = "SELECT s.id AS student_id, s.name AS student_name, s.student_number,
                   c.name AS classroom_name, c.faculty, c.specialty, c.level,
                   COALESCE(sf.status,'unpaid')           AS status,
                   COALESCE(sf.amount_due,0)              AS amount_due,
                   COALESCE(sf.amount_paid,0)             AS amount_paid,
                   sf.last_payment, sf.notes, sf.academic_year
            FROM students s
            JOIN classrooms c ON c.id=s.classroom_id
            LEFT JOIN student_fees sf ON sf.student_id=s.id AND sf.academic_year='$year'
            WHERE " . implode(' AND ', $conditions) . "
            ORDER BY c.faculty, c.specialty, c.level, s.name";

    $r = $conn->query($sql);
    sendResponse(true, '', $r ? $r->fetch_all(MYSQLI_ASSOC) : []);
}

if ($method === 'POST') {
    requireApiAuth('admin');
    $d         = json_decode(file_get_contents('php://input'), true);
    $studentId = intval($d['student_id']   ?? 0);
    $year      = $conn->real_escape_string($d['academic_year'] ?? '2024-2025');
    $due       = floatval($d['amount_due']  ?? 0);
    $paid      = floatval($d['amount_paid'] ?? 0);
    $notes     = $conn->real_escape_string(trim($d['notes'] ?? ''));
    $lastPay   = $d['last_payment'] ? $conn->real_escape_string($d['last_payment']) : null;

    if (!$studentId) sendResponse(false, 'Student ID required');

    // Calculate status
    if ($paid <= 0)       $status = 'unpaid';
    elseif ($paid < $due) $status = 'partial';
    else                   $status = 'paid';

    $lastPaySql = $lastPay ? "'$lastPay'" : 'NULL';

    $sql = "INSERT INTO student_fees (student_id,academic_year,amount_due,amount_paid,status,last_payment,notes)
            VALUES ($studentId,'$year',$due,$paid,'$status',$lastPaySql,'$notes')
            ON DUPLICATE KEY UPDATE
              amount_due=$due, amount_paid=$paid, status='$status',
              last_payment=$lastPaySql, notes='$notes', updated_at=NOW()";

    $conn->query($sql) ? sendResponse(true,'Fee record saved',['status'=>$status]) : sendResponse(false,$conn->error);
}

if ($method === 'PUT') {
    requireApiAuth('admin');
    $d = json_decode(file_get_contents('php://input'), true);
    // Batch update: set amount_due for all students in a classroom
    $classroomId = intval($d['classroom_id'] ?? 0);
    $year        = $conn->real_escape_string($d['academic_year'] ?? '2024-2025');
    $due         = floatval($d['amount_due'] ?? 0);

    if (!$classroomId) sendResponse(false, 'Classroom ID required');

    $students = $conn->query("SELECT id FROM students WHERE classroom_id=$classroomId AND is_active=1");
    $count = 0;
    while ($row = $students->fetch_assoc()) {
        $sid = $row['id'];
        $conn->query("INSERT INTO student_fees (student_id,academic_year,amount_due,status)
                      VALUES ($sid,'$year',$due,'unpaid')
                      ON DUPLICATE KEY UPDATE amount_due=$due");
        $count++;
    }
    sendResponse(true, "Updated $count students", ['count'=>$count]);
}
