<?php
// Database connection (XAMPP defaults) + session start. Sample copy (blank password). Copy to db.php and fill in.
$db_host = 'localhost';
$db_name = 'seris_db';
$db_user = 'root';
$db_pass = '';   // enter your password here

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Database connection failed.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
