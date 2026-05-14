<?php
// includes/student_guard.php
if (session_status() === PHP_SESSION_NONE) session_start();

function requireStudent() {
    if (!isset($_SESSION['student_id'])) {
        header('Location: /edumanage/student-login.php'); exit;
    }
}

function currentStudent() {
    return [
        'id'             => $_SESSION['student_id']     ?? null,
        'name'           => $_SESSION['student_name']   ?? '',
        'student_number' => $_SESSION['student_number'] ?? '',
        'classroom_id'   => $_SESSION['classroom_id']   ?? null,
        'classroom_name' => $_SESSION['classroom_name'] ?? '',
        'faculty'        => $_SESSION['faculty']        ?? '',
        'specialty'      => $_SESSION['specialty']      ?? '',
        'level'          => $_SESSION['level']          ?? '',
    ];
}
