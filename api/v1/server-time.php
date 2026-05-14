<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/db.php'; // loads timezone setting
echo json_encode([
    'time'     => date('Y-m-d H:i:s'),
    'date'     => date('Y-m-d'),
    'timezone' => date_default_timezone_get(),
]);
