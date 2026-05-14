<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

// ── Constants ────────────────────────────────────────────────────────────────
define('GRACE_MINUTES', 0);    // 0 = exact time — any minute after expected = late
define('SCHOOL_OPEN',   '08:00:00'); // 8 AM — terminal opens
define('SCHOOL_CLOSE',  '16:00:00'); // 4 PM — terminal closes

$method  = $_SERVER['REQUEST_METHOD'];
$today   = date('Y-m-d');
$now     = date('H:i:s');
$todayDay = strtolower(date('l')); // e.g. "monday"

// ── Helper: get ALL scheduled teachers for a given day ────────────────────────
// Returns ONE row per (teacher × classroom) slot so we see all their classes.
// The dashboard groups by teacher_id in JS.
function getTodayScheduled($conn, $day) {
    $r = $conn->query(
        "SELECT
             t.id          AS timetable_id,
             t.teacher_id,
             t.start_time,
             t.end_time,
             t.subject,
             u.name        AS teacher_name,
             u.faculty,
             u.email,
             c.id          AS classroom_id,
             c.name        AS classroom_name,
             c.specialty,
             c.level
         FROM timetable t
         JOIN users u ON u.id = t.teacher_id AND u.is_active = 1
         JOIN classrooms c ON c.id = t.classroom_id
         WHERE t.day_of_week = '$day'
         ORDER BY t.start_time ASC, u.name ASC"
    );
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $date    = isset($_GET['date']) ? $conn->real_escape_string($_GET['date']) : $today;
    $absent  = isset($_GET['absent']);
    $limit   = isset($_GET['limit']) ? intval($_GET['limit']) : 200;
    $forDay  = strtolower(date('l', strtotime($date))); // day name for that date

    // Scheduled teachers for that date
    $scheduled = getTodayScheduled($conn, $forDay);
    $scheduledIds = array_unique(array_column($scheduled, 'teacher_id'));

    // Actual check-in records
    $r = $conn->query(
        "SELECT ta.*, u.name AS teacher_name, u.faculty
         FROM teacher_attendance ta
         JOIN users u ON u.id = ta.teacher_id
         WHERE ta.date = '$date'
         ORDER BY ta.check_in ASC
         LIMIT $limit"
    );
    $records = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    $checkedInIds = array_column($records, 'teacher_id');

    if ($absent) {
        // Return scheduled teachers who have NOT checked in
        $absentList = [];
        foreach ($scheduled as $s) {
            if (!in_array($s['teacher_id'], $checkedInIds)) {
                $absentList[] = $s;
            }
        }
        sendResponse(true, '', $absentList);
    }

    // Return check-in records enriched with expected_time from timetable
    foreach ($records as &$rec) {
        // Find earliest class for this teacher that day
        foreach ($scheduled as $s) {
            if ($s['teacher_id'] == $rec['teacher_id']) {
                $rec['expected_time']  = $s['start_time'];
                $rec['subject']        = $s['subject'];
                $rec['classroom_name'] = $s['classroom_name'];
                break;
            }
        }
    }
    unset($rec);

    sendResponse(true, '', $records);
}

// ── GET: scheduled teachers for TODAY (for the terminal sidebar) ──────────────
if ($method === 'GET' && isset($_GET['scheduled'])) {
    $scheduled = getTodayScheduled($conn, $todayDay);
    sendResponse(true, '', $scheduled);
}

// ── POST: check-in / check-out ────────────────────────────────────────────────
if ($method === 'POST') {
    $d        = json_decode(file_get_contents('php://input'), true);
    $action   = $d['action']   ?? '';
    $email    = $conn->real_escape_string(trim($d['email']    ?? ''));
    $password = $d['password'] ?? '';

    if (!$email || !$password) sendResponse(false, 'Email and password required');

    // ── Terminal lock: only open 08:00 – 16:00 ─────────────────────────────────
    if ($now < SCHOOL_OPEN) {
        sendResponse(false, 'The check-in terminal is not open yet. School opens at 08:00.');
    }
    if ($now >= SCHOOL_CLOSE) {
        sendResponse(false, 'The check-in terminal is closed. School closes at 16:00 (4 PM).');
    }

    // ── Academic calendar check: block check-in on holidays / breaks ──────────
    $calCheck = $conn->query(
        "SELECT title, event_type FROM academic_calendar
         WHERE '$today' BETWEEN start_date AND end_date
         AND event_type IN ('holiday','break') LIMIT 1"
    );
    if ($calRow = $calCheck->fetch_assoc()) {
        sendResponse(false, "School is closed today: {$calRow['title']}. No check-in required.");
    }

    // Verify teacher credentials
    $r = $conn->query("SELECT id,name,faculty,password_hash FROM users WHERE email='$email' AND role='teacher' AND is_active=1");
    $teacher = $r->fetch_assoc();
    if (!$teacher || !password_verify($password, $teacher['password_hash'])) {
        sendResponse(false, 'Invalid credentials. Teacher not found or wrong password.');
    }

    $teacherId = $teacher['id'];

    // ── CHECK IN ──────────────────────────────────────────────────────────────
    if ($action === 'checkin') {
        // Check already checked in
        $chk = $conn->query("SELECT id FROM teacher_attendance WHERE teacher_id=$teacherId AND date='$today'");
        if ($chk->num_rows > 0) sendResponse(false, 'Already checked in today.');

        // Find expected start time from timetable for today
        $ttRow = $conn->query(
            "SELECT MIN(start_time) AS earliest FROM timetable
             WHERE teacher_id=$teacherId AND day_of_week='$todayDay'"
        )->fetch_assoc();
        $expectedTime = $ttRow['earliest'] ?? null;

        // Calculate lateness
        $minutesLate = 0;
        $status      = 'on_time';
        if ($expectedTime) {
            $exp  = new DateTime($today . ' ' . $expectedTime);
            $act  = new DateTime($today . ' ' . $now);
            $diff = $exp->diff($act);
            $diffMin = $diff->invert ? -($diff->h*60+$diff->i) : ($diff->h*60+$diff->i);
            if ($diffMin > GRACE_MINUTES) {
                $minutesLate = $diffMin;
                $status      = 'late';
            }
        }

        $expSql = $expectedTime ? "'$expectedTime'" : 'NULL';
        $conn->query(
            "INSERT INTO teacher_attendance (teacher_id,date,expected_time,check_in,minutes_late,status,validated)
             VALUES ($teacherId,'$today',$expSql,'$now',$minutesLate,'$status',1)"
        );
        if (!$conn->insert_id) sendResponse(false, 'Database error: ' . $conn->error);

        // Notify admin + director if teacher is LATE
        if ($status === 'late') {
            $msg = $conn->real_escape_string(
                "⏰ {$teacher['name']} is {$minutesLate} minutes late (expected " .
                substr($expectedTime,0,5) . ", arrived " . substr($now,0,5) . ")"
            );
            $admins = $conn->query("SELECT id FROM users WHERE role IN ('admin','director') AND is_active=1");
            while ($a = $admins->fetch_assoc()) {
                $rid = $a['id'];
                $conn->query("INSERT INTO notifications (recipient_id,sender_id,message,type)
                              VALUES ($rid,$teacherId,'$msg','warning')");
            }
        }

        sendResponse(true, 'Check-in recorded', [
            'name'          => $teacher['name'],
            'check_in'      => $now,
            'expected_time' => $expectedTime,
            'status'        => $status,
            'minutes_late'  => $minutesLate,
        ]);
    }

    // ── CHECK OUT ─────────────────────────────────────────────────────────────
    if ($action === 'checkout') {
        $r = $conn->query(
            "SELECT id, check_in FROM teacher_attendance
             WHERE teacher_id=$teacherId AND date='$today' AND check_out IS NULL"
        );
        $row = $r->fetch_assoc();
        if (!$row) sendResponse(false, 'No open check-in found for today.');

        $checkIn  = new DateTime($row['check_in']);
        $checkOut = new DateTime($now);
        $diff     = $checkIn->diff($checkOut);
        $hours    = round($diff->h + $diff->i / 60, 2);
        $recId    = $row['id'];

        $conn->query("UPDATE teacher_attendance SET check_out='$now', hours_done=$hours WHERE id=$recId");
        sendResponse(true, 'Check-out recorded', [
            'name'      => $teacher['name'],
            'check_out' => $now,
            'hours_done'=> $hours,
        ]);
    }

    sendResponse(false, 'Unknown action');
}
