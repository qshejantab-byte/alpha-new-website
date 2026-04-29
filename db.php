<?php
// ============================================
// db.php — Database Connection
// Place this file in your project root
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'alphacom_alpharw');
define('DB_PASS', 'pB^o$)t6F*]He.S$');
define('DB_NAME', 'alphacom_alphanew');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

$conn->set_charset('utf8mb4');