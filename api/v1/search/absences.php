<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/api.php';
requireApiAuth();

// ── Academic year boundaries ──────────────────────────────────────────────────
// Semester 1: September 1 → January 31
// Semester 2: February 1 → July 31
// Full year:  September 1 → July 31
$currentYear  = intval(date('Y'));
$currentMonth = intval(date('n'));
// If we are in Jan–Jul, academic year started previous September
$acadYearStart = ($currentMonth >= 9) ? "$currentYear-09-01" : ($currentYear-1)."-09-01";
$acadYearEnd   = ($currentMonth >= 9) ? ($currentYear+1)."-07-31" : "$currentYear-07-31";

$type  = $_GET['type'] ?? 'student'; // 'student' or 'teacher'
$query = $conn->real_escape_string(trim($_GET['q'] ?? ''));
$from  = $conn->real_escape_string($_GET['from'] ?? $acadYearStart);
$to    = $conn->real_escape_string($_GET['to']   ?? $acadYearEnd);
$limit = min(intval($_GET['limit'] ?? 200), 500);

// Clamp to academic year — users cannot search outside it
if ($from < $acadYearStart) $from = $acadYearStart;
if ($to   > $acadYearEnd)   $to   = $acadYearEnd;

// ── STUDENT SEARCH ─────────────────────────────────────────────────────────
if ($type === 'student') {
    $qFilter = $query
        ? "AND (s.name LIKE '%$query%' OR s.student_number LIKE '%$query%' OR c.specialty LIKE '%$query%')"
        : '';

    $sql = "SELECT
              s.id AS student_id,
              s.name AS student_name,
              s.student_number,
              c.name AS classroom_name,
              c.specialty,
              c.level,
              ss.date,
              ss.subject,
              ae.status,
              u.name AS delegate_name
            FROM student_attendance_entries ae
            JOIN student_sessions ss  ON ss.id  = ae.session_id
            JOIN students s           ON s.id   = ae.student_id
            JOIN classrooms c         ON c.id   = ss.classroom_id
            JOIN users u              ON u.id   = ss.delegate_id
            WHERE ae.status IN ('absent','late','justified')
              AND ss.date BETWEEN '$from' AND '$to'
              $qFilter
            ORDER BY ss.date DESC, s.name
            LIMIT $limit";

    $r    = $conn->query($sql);
    $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

    // Group by student
    $summary = [];
    foreach ($rows as $row) {
        $key = $row['student_number'];
        if (!isset($summary[$key])) {
            $summary[$key] = [
                'student_name'    => $row['student_name'],
                'student_number'  => $row['student_number'],
                'classroom_name'  => $row['classroom_name'],
                'specialty'       => $row['specialty'],
                'level'           => $row['level'],
                'total_absent'    => 0,
                'total_late'      => 0,
                'total_justified' => 0,
                'absences'        => [],
            ];
        }
        if ($row['status'] === 'absent')    $summary[$key]['total_absent']++;
        if ($row['status'] === 'late')      $summary[$key]['total_late']++;
        if ($row['status'] === 'justified') $summary[$key]['total_justified']++;
        $summary[$key]['absences'][] = [
            'date'    => $row['date'],
            'subject' => $row['subject'],
            'status'  => $row['status'],
        ];
    }

    sendResponse(true, '', [
        'academic_year_start' => $acadYearStart,
        'academic_year_end'   => $acadYearEnd,
        'results'             => array_values($summary),
    ]);
}

// ── TEACHER SEARCH ─────────────────────────────────────────────────────────
if ($type === 'teacher') {
    $qFilter = $query
        ? "AND (u.name LIKE '%$query%' OR u.faculty LIKE '%$query%')"
        : '';

    // Get all teachers matching the query
    $tRes  = $conn->query("SELECT id, name, faculty FROM users WHERE role='teacher' AND is_active=1 $qFilter ORDER BY name");
    $teachers = $tRes ? $tRes->fetch_all(MYSQLI_ASSOC) : [];

    $results = [];
    foreach ($teachers as $t) {
        $tid = $t['id'];

        // All attendance records for this teacher in the academic year
        $recs = $conn->query(
            "SELECT ta.date, ta.expected_time, ta.check_in, ta.check_out,
                    ta.hours_done, ta.minutes_late, ta.status,
                    GROUP_CONCAT(DISTINCT tt.subject ORDER BY tt.start_time SEPARATOR ', ') AS subjects
             FROM teacher_attendance ta
             LEFT JOIN timetable tt ON tt.teacher_id = ta.teacher_id
               AND tt.day_of_week = LOWER(DAYNAME(ta.date))
             WHERE ta.teacher_id = $tid
               AND ta.date BETWEEN '$from' AND '$to'
             GROUP BY ta.id
             ORDER BY ta.date DESC
             LIMIT $limit"
        );
        $records = $recs ? $recs->fetch_all(MYSQLI_ASSOC) : [];

        $totalPresent = 0; $totalLate = 0; $totalHours = 0;
        foreach ($records as $rec) {
            if ($rec['check_in']) { $totalPresent++; $totalHours += floatval($rec['hours_done']); }
            if ($rec['status'] === 'late') $totalLate++;
        }

        // Count scheduled days in range (days with timetable entry in that day-of-week)
        // Simple approach: count distinct dates teacher was scheduled
        $schedCount = $conn->query(
            "SELECT COUNT(DISTINCT ss.date) AS c
             FROM (
               SELECT ADDDATE('$from', t1.i*10 + t0.i) AS date
               FROM
                 (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4
                  UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) t0,
                 (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4
                  UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) t1
             ) ss
             JOIN timetable tt ON tt.teacher_id=$tid AND tt.day_of_week=LOWER(DAYNAME(ss.date))
             WHERE ss.date BETWEEN '$from' AND '$to' AND ss.date <= CURDATE()"
        )->fetch_assoc()['c'] ?? 0;

        $results[] = [
            'teacher_name'    => $t['name'],
            'faculty'         => $t['faculty'],
            'scheduled_days'  => $schedCount,
            'total_present'   => $totalPresent,
            'total_late'      => $totalLate,
            'total_absent'    => max(0, $schedCount - $totalPresent),
            'total_hours'     => round($totalHours, 2),
            'records'         => $records,
        ];
    }

    sendResponse(true, '', [
        'academic_year_start' => $acadYearStart,
        'academic_year_end'   => $acadYearEnd,
        'results'             => $results,
    ]);
}

sendResponse(false, 'Invalid type parameter');
