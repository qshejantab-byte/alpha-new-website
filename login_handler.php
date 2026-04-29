<?php
// ============================================
// login_handler.php — Saves login info to DB
// ============================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Get and sanitize input
$full_name    = trim($conn->real_escape_string($_POST['full_name']    ?? ''));
$email        = trim($conn->real_escape_string($_POST['email']        ?? ''));
$country_code = trim($conn->real_escape_string($_POST['country_code'] ?? '+250'));
$phone        = trim($conn->real_escape_string($_POST['phone']        ?? ''));

// Validate
if (!$full_name || !$email || !$phone) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

// Check if email already exists
$check = $conn->query("SELECT id FROM users WHERE email = '$email' LIMIT 1");
if ($check && $check->num_rows > 0) {
    // User exists — treat as returning user (login success)
    echo json_encode(['success' => true, 'message' => "Welcome back, $full_name!"]);
    $conn->close();
    exit;
}

// Insert new user
$sql = "INSERT INTO users (full_name, email, country_code, phone)
        VALUES ('$full_name', '$email', '$country_code', '$phone')";

if ($conn->query($sql)) {
    echo json_encode(['success' => true, 'message' => "Welcome, $full_name! Account created."]);
} else {
    echo json_encode(['success' => false, 'message' => 'Could not save your details. Please try again.']);
}

$conn->close();