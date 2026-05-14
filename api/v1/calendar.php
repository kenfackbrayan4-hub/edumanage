<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth();

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: fetch events, optionally check if a date is a school day ──
if ($method === 'GET') {
    // ?check=YYYY-MM-DD → is this date a closed day?
    if (isset($_GET['check'])) {
        $date = $conn->real_escape_string($_GET['check']);
        $r = $conn->query(
            "SELECT id, title, event_type FROM academic_calendar
             WHERE '$date' BETWEEN start_date AND end_date
             AND event_type IN ('holiday','break')
             LIMIT 1"
        );
        $row = $r->fetch_assoc();
        sendResponse(true, '', [
            'is_closed' => (bool)$row,
            'reason'    => $row ? $row['title'] : null,
            'type'      => $row ? $row['event_type'] : null,
        ]);
    }

    // ?from=&to= → events in a date range
    $from = $conn->real_escape_string($_GET['from'] ?? date('Y-m-01'));
    $to   = $conn->real_escape_string($_GET['to']   ?? date('Y-m-t'));

    $r = $conn->query(
        "SELECT * FROM academic_calendar
         WHERE start_date <= '$to' AND end_date >= '$from'
         ORDER BY start_date ASC"
    );
    sendResponse(true, '', $r->fetch_all(MYSQLI_ASSOC));
}

// ── POST: create event (admin only) ──
if ($method === 'POST') {
    requireApiAuth('admin');
    $d          = json_decode(file_get_contents('php://input'), true);
    $title      = $conn->real_escape_string(trim($d['title']       ?? ''));
    $type       = $conn->real_escape_string($d['event_type']       ?? 'holiday');
    $start      = $conn->real_escape_string($d['start_date']       ?? '');
    $end        = $conn->real_escape_string($d['end_date']         ?? $start);
    $desc       = $conn->real_escape_string(trim($d['description'] ?? ''));
    $createdBy  = $_SESSION['user_id'];

    if (!$title || !$start) sendResponse(false, 'Title and start date required');
    if ($end < $start)      sendResponse(false, 'End date cannot be before start date');

    $conn->query(
        "INSERT INTO academic_calendar (title,event_type,start_date,end_date,description,created_by)
         VALUES ('$title','$type','$start','$end','$desc',$createdBy)"
    );
    sendResponse(true, 'Event added', ['id' => $conn->insert_id]);
}

// ── DELETE ──
if ($method === 'DELETE') {
    requireApiAuth('admin');
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = intval($d['id'] ?? 0);
    $conn->query("DELETE FROM academic_calendar WHERE id=$id");
    sendResponse(true, 'Deleted');
}
