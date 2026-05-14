<?php
require_once __DIR__ . '/../../includes/api.php';
requireApiAuth('admin');

// Generate a full SQL dump of the edumanage database
// Pure PHP implementation — no exec() or shell required
$dbName = DB_NAME;
$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) $tables[] = $row[0];

$dump  = "-- ============================================================\n";
$dump .= "-- EduManage Database Backup\n";
$dump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$dump .= "-- Database:  $dbName\n";
$dump .= "-- ============================================================\n\n";
$dump .= "SET FOREIGN_KEY_CHECKS=0;\n";
$dump .= "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
$dump .= "SET NAMES utf8mb4;\n\n";
$dump .= "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
$dump .= "USE `$dbName`;\n\n";

foreach ($tables as $table) {
    // DROP + CREATE
    $createResult = $conn->query("SHOW CREATE TABLE `$table`");
    $createRow    = $createResult->fetch_assoc();
    $createSQL    = $createRow['Create Table'];

    $dump .= "-- ------------------------------------------------------------\n";
    $dump .= "-- Table: $table\n";
    $dump .= "-- ------------------------------------------------------------\n";
    $dump .= "DROP TABLE IF EXISTS `$table`;\n";
    $dump .= $createSQL . ";\n\n";

    // Data
    $dataResult = $conn->query("SELECT * FROM `$table`");
    $rowCount   = $dataResult->num_rows;

    if ($rowCount > 0) {
        // Get column names
        $fields = [];
        $finfo  = $dataResult->fetch_fields();
        foreach ($finfo as $fi) $fields[] = "`{$fi->name}`";
        $fieldList = implode(', ', $fields);

        $dump .= "INSERT INTO `$table` ($fieldList) VALUES\n";
        $rows  = [];
        while ($row = $dataResult->fetch_row()) {
            $values = array_map(function($val) use ($conn) {
                if ($val === null) return 'NULL';
                return "'" . $conn->real_escape_string($val) . "'";
            }, $row);
            $rows[] = '(' . implode(', ', $values) . ')';
        }
        $dump .= implode(",\n", $rows) . ";\n\n";
    }
}

$dump .= "SET FOREIGN_KEY_CHECKS=1;\n";
$dump .= "-- End of backup\n";

// Stream as downloadable file
$filename = 'edumanage_backup_' . date('Y-m-d_His') . '.sql';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($dump));
header('Cache-Control: no-cache, must-revalidate');
echo $dump;
exit;
