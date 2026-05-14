<?php
// index.php — Entry point, redirects to appropriate dashboard
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['student_id'])) {
    header('Location: /edumanage/student/dashboard.php'); exit;
}
if (isset($_SESSION['user_id'])) {
    $redirects = [
        'admin'    => '/edumanage/admin/dashboard.php',
        'director' => '/edumanage/director/dashboard.php',
        'teacher'  => '/edumanage/teacher/dashboard.php',
        'delegate' => '/edumanage/delegate/dashboard.php',
    ];
    header('Location: ' . ($redirects[$_SESSION['role']] ?? '/edumanage/login.php'));
} else {
    header('Location: /edumanage/login.php');
}
exit;
