<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/api.php';

function chatActor() {
    if (isset($_SESSION['user_id'])) {
        return [
            'type' => 'user',
            'id' => intval($_SESSION['user_id']),
            'role' => $_SESSION['role'] ?? '',
            'name' => $_SESSION['name'] ?? 'User',
            'faculty' => $_SESSION['faculty'] ?? ''
        ];
    }
    if (isset($_SESSION['student_id'])) {
        return [
            'type' => 'student',
            'id' => intval($_SESSION['student_id']),
            'role' => 'student',
            'name' => $_SESSION['student_name'] ?? 'Student',
            'faculty' => $_SESSION['faculty'] ?? '',
            'classroom_id' => intval($_SESSION['classroom_id'] ?? 0)
        ];
    }
    http_response_code(401);
    sendResponse(false, 'Not authenticated');
}

function actorKey($type, $id) { return $type . ':' . intval($id); }
function splitKey($key) {
    $parts = explode(':', $key, 2);
    return count($parts) === 2 ? [$parts[0], intval($parts[1])] : [null, 0];
}
function actorDisplayName($conn, $type, $id) {
    $type = $conn->real_escape_string($type);
    $id = intval($id);
    if ($type === 'user') {
        $r = $conn->query("SELECT name FROM users WHERE id=$id LIMIT 1");
    } else {
        $r = $conn->query("SELECT name FROM students WHERE id=$id LIMIT 1");
    }
    $row = $r ? $r->fetch_assoc() : null;
    return $row ? $row['name'] : 'Conversation';
}
function actorFaculty($conn, $actor) {
    if (!empty($actor['faculty'])) return $actor['faculty'];
    if ($actor['type'] === 'student') {
        $id = intval($actor['id']);
        $r = $conn->query("SELECT c.faculty FROM students s JOIN classrooms c ON c.id=s.classroom_id WHERE s.id=$id LIMIT 1");
        $row = $r ? $r->fetch_assoc() : null;
        return $row['faculty'] ?? '';
    }
    return '';
}
function ensureChatParticipant($conn, $actor, $conversationId) {
    $type = $conn->real_escape_string($actor['type']);
    $id = intval($actor['id']);
    $conversationId = intval($conversationId);
    $r = $conn->query("SELECT id FROM chat_participants WHERE conversation_id=$conversationId AND participant_type='$type' AND participant_id=$id LIMIT 1");
    if (!$r || !$r->num_rows) sendResponse(false, 'Conversation not found');
}
function allowedRecipients($conn, $actor) {
    $items = [];
    $role = $actor['role'];
    $actorKey = actorKey($actor['type'], $actor['id']);

    if (in_array($role, ['admin','director'])) {
        $u = $conn->query("SELECT id,name,role,faculty FROM users WHERE is_active=1 ORDER BY role,name");
        while ($row = $u->fetch_assoc()) {
            $key = actorKey('user', $row['id']);
            if ($key !== $actorKey) $items[$key] = ['key'=>$key,'type'=>'user','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>ucfirst($row['role']) . ($row['faculty'] ? ' - '.$row['faculty'] : ''),'group'=>'Staff'];
        }
        $s = $conn->query("SELECT s.id,s.name,s.student_number,c.name AS classroom_name,c.faculty FROM students s JOIN classrooms c ON c.id=s.classroom_id WHERE s.is_active=1 ORDER BY c.faculty,c.name,s.name");
        while ($row = $s->fetch_assoc()) {
            $key = actorKey('student', $row['id']);
            $items[$key] = ['key'=>$key,'type'=>'student','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>$row['student_number'].' - '.$row['faculty'].' - '.$row['classroom_name'],'group'=>'Students'];
        }
        return $items;
    }

    if ($role === 'teacher') {
        $faculty = $conn->real_escape_string(actorFaculty($conn, $actor));
        $u = $conn->query("SELECT id,name,role,faculty FROM users WHERE is_active=1 AND role='teacher' AND COALESCE(faculty,'')='$faculty' ORDER BY name");
        while ($row = $u->fetch_assoc()) {
            $key = actorKey('user', $row['id']);
            if ($key !== $actorKey) $items[$key] = ['key'=>$key,'type'=>'user','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>ucfirst($row['role']) . ($row['faculty'] ? ' - '.$row['faculty'] : ''),'group'=>'Staff'];
        }
        $s = $conn->query("SELECT s.id,s.name,s.student_number,c.name AS classroom_name,c.faculty FROM students s JOIN classrooms c ON c.id=s.classroom_id WHERE s.is_active=1 AND c.faculty='$faculty' ORDER BY c.name,s.name");
        while ($row = $s->fetch_assoc()) {
            $key = actorKey('student', $row['id']);
            $items[$key] = ['key'=>$key,'type'=>'student','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>$row['student_number'].' - '.$row['faculty'].' - '.$row['classroom_name'],'group'=>'Faculty Students'];
        }
        return $items;
    }

    if ($role === 'delegate') {
        $userId = intval($actor['id']);
        $c = $conn->query("SELECT id,faculty FROM classrooms WHERE delegate_id=$userId LIMIT 1")->fetch_assoc();
        $classroomId = intval($c['id'] ?? 0);
        $faculty = $conn->real_escape_string($c['faculty'] ?? $actor['faculty']);
        $u = $conn->query("SELECT DISTINCT u.id,u.name,u.role,u.faculty FROM users u LEFT JOIN timetable t ON t.teacher_id=u.id WHERE u.is_active=1 AND u.role='teacher' AND COALESCE(u.faculty,'')='$faculty' ORDER BY u.name");
        while ($row = $u->fetch_assoc()) {
            $key = actorKey('user', $row['id']);
            if ($key !== $actorKey) $items[$key] = ['key'=>$key,'type'=>'user','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>ucfirst($row['role']),'group'=>'Staff'];
        }
        $s = $conn->query("SELECT s.id,s.name,s.student_number,c.name AS classroom_name,c.faculty FROM students s JOIN classrooms c ON c.id=s.classroom_id WHERE s.is_active=1 AND c.faculty='$faculty' ORDER BY c.name,s.name");
        while ($row = $s->fetch_assoc()) {
            $key = actorKey('student', $row['id']);
            $items[$key] = ['key'=>$key,'type'=>'student','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>$row['student_number'].' - '.$row['classroom_name'],'group'=>'Students'];
        }
        return $items;
    }

    $faculty = $conn->real_escape_string(actorFaculty($conn, $actor));
    $classroomId = intval($actor['classroom_id'] ?? 0);
    $s = $conn->query("SELECT s.id,s.name,s.student_number,c.name AS classroom_name,c.faculty FROM students s JOIN classrooms c ON c.id=s.classroom_id WHERE s.is_active=1 AND c.faculty='$faculty' ORDER BY c.name,s.name");
    while ($row = $s->fetch_assoc()) {
        $key = actorKey('student', $row['id']);
        if ($key !== $actorKey) $items[$key] = ['key'=>$key,'type'=>'student','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>$row['student_number'].' - '.$row['classroom_name'],'group'=>'My Faculty'];
    }
    $u = $conn->query("SELECT u.id,u.name,u.role,u.faculty FROM users u WHERE u.is_active=1 AND u.role='teacher' AND COALESCE(u.faculty,'')='$faculty' ORDER BY u.name");
    while ($row = $u->fetch_assoc()) {
        $key = actorKey('user', $row['id']);
        $items[$key] = ['key'=>$key,'type'=>'user','id'=>(int)$row['id'],'name'=>$row['name'],'subtitle'=>ucfirst($row['role']) . ' - ' . ($row['faculty'] ?: $faculty),'group'=>'Faculty Staff'];
    }
    return $items;
}

$actor = chatActor();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'recipients') {
    sendResponse(true, '', array_values(allowedRecipients($conn, $actor)));
}

if ($method === 'GET' && $action === 'conversations') {
    $type = $conn->real_escape_string($actor['type']);
    $id = intval($actor['id']);
    $sql = "SELECT c.*,
            (SELECT body FROM chat_messages m WHERE m.conversation_id=c.id ORDER BY m.sent_at DESC LIMIT 1) AS last_message,
            (SELECT sent_at FROM chat_messages m WHERE m.conversation_id=c.id ORDER BY m.sent_at DESC LIMIT 1) AS last_message_at,
            (SELECT COUNT(*) FROM chat_messages m WHERE m.conversation_id=c.id AND (p.last_read_at IS NULL OR m.sent_at > p.last_read_at) AND NOT (m.sender_type='$type' AND m.sender_id=$id)) AS unread_count
            FROM chat_conversations c
            JOIN chat_participants p ON p.conversation_id=c.id
            WHERE p.participant_type='$type' AND p.participant_id=$id
            ORDER BY COALESCE(last_message_at,c.created_at) DESC";
    $r = $conn->query($sql);
    $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    foreach ($rows as &$row) {
        if ($row['type'] === 'direct') {
            $cid = intval($row['id']);
            $other = $conn->query("SELECT participant_type, participant_id FROM chat_participants
                WHERE conversation_id=$cid AND NOT (participant_type='$type' AND participant_id=$id)
                ORDER BY id LIMIT 1");
            $otherRow = $other ? $other->fetch_assoc() : null;
            if ($otherRow) {
                $row['display_title'] = actorDisplayName($conn, $otherRow['participant_type'], $otherRow['participant_id']);
            }
        }
        if (empty($row['display_title'])) $row['display_title'] = $row['title'] ?: 'Conversation';
    }
    sendResponse(true, '', $rows);
}

if ($method === 'GET' && $action === 'messages') {
    $conversationId = intval($_GET['conversation_id'] ?? 0);
    ensureChatParticipant($conn, $actor, $conversationId);
    $type = $conn->real_escape_string($actor['type']);
    $id = intval($actor['id']);
    $conn->query("UPDATE chat_participants SET last_read_at=NOW() WHERE conversation_id=$conversationId AND participant_type='$type' AND participant_id=$id");
    $sql = "SELECT m.*,
            CASE WHEN m.sender_type='user' THEN u.name ELSE s.name END AS sender_name,
            CASE WHEN m.sender_type='user' THEN u.role ELSE 'student' END AS sender_role
            FROM chat_messages m
            LEFT JOIN users u ON m.sender_type='user' AND u.id=m.sender_id
            LEFT JOIN students s ON m.sender_type='student' AND s.id=m.sender_id
            WHERE m.conversation_id=$conversationId
            ORDER BY m.sent_at ASC";
    $r = $conn->query($sql);
    sendResponse(true, '', $r ? $r->fetch_all(MYSQLI_ASSOC) : []);
}

if ($method === 'POST' && $action === 'create') {
    $d = json_decode(file_get_contents('php://input'), true) ?: [];
    $title = $conn->real_escape_string(trim($d['title'] ?? ''));
    $type = in_array(($d['type'] ?? 'direct'), ['direct','group','announcement']) ? $d['type'] : 'direct';
    $participants = array_values(array_unique($d['participants'] ?? []));
    $allowed = allowedRecipients($conn, $actor);
    $members = [actorKey($actor['type'], $actor['id'])];
    $recipientNames = [];
    foreach ($participants as $key) {
        if (isset($allowed[$key])) {
            $members[] = $key;
            $recipientNames[] = $allowed[$key]['name'];
        }
    }
    $members = array_values(array_unique($members));
    if (count($members) < 2) sendResponse(false, 'Choose at least one valid recipient');
    if ($type === 'direct' && count($members) > 2) $type = 'group';
    if (!$title) $title = $type === 'direct' && count($members) === 2 ? ($recipientNames[0] ?? 'Direct Message') : 'Group Chat';
    $creatorType = $conn->real_escape_string($actor['type']);
    $creatorId = intval($actor['id']);
    $conn->query("INSERT INTO chat_conversations (title,type,faculty,created_by_type,created_by_id) VALUES ('$title','$type','" . $conn->real_escape_string($actor['faculty'] ?? '') . "','$creatorType',$creatorId)");
    $conversationId = $conn->insert_id;
    foreach ($members as $key) {
        [$ptype, $pid] = splitKey($key);
        if (!$ptype || !$pid) continue;
        $ptype = $conn->real_escape_string($ptype);
        $conn->query("INSERT IGNORE INTO chat_participants (conversation_id,participant_type,participant_id) VALUES ($conversationId,'$ptype',$pid)");
    }
    sendResponse(true, 'Conversation created', ['id'=>$conversationId]);
}

if ($method === 'POST' && $action === 'send') {
    $d = json_decode(file_get_contents('php://input'), true) ?: [];
    $conversationId = intval($d['conversation_id'] ?? 0);
    $body = $conn->real_escape_string(trim($d['body'] ?? ''));
    if (!$body) sendResponse(false, 'Message cannot be empty');
    ensureChatParticipant($conn, $actor, $conversationId);
    $type = $conn->real_escape_string($actor['type']);
    $id = intval($actor['id']);
    $conn->query("INSERT INTO chat_messages (conversation_id,sender_type,sender_id,body) VALUES ($conversationId,'$type',$id,'$body')")
        ? sendResponse(true, 'Message sent', ['id'=>$conn->insert_id])
        : sendResponse(false, $conn->error);
}

sendResponse(false, 'Unsupported message action');
