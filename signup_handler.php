<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$full_name    = trim(strip_tags(htmlspecialchars($_POST['full_name']    ?? '', ENT_QUOTES, 'UTF-8')));
$email        = trim(strip_tags(htmlspecialchars($_POST['email']        ?? '', ENT_QUOTES, 'UTF-8')));
$country_code = trim(strip_tags(htmlspecialchars($_POST['country_code'] ?? '+250', ENT_QUOTES, 'UTF-8')));
$phone        = trim(strip_tags(htmlspecialchars($_POST['phone']        ?? '', ENT_QUOTES, 'UTF-8')));
$company      = trim(strip_tags(htmlspecialchars($_POST['company']      ?? '', ENT_QUOTES, 'UTF-8')));

if (!$full_name || !$email || !$phone) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

$check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
    $check->close();
    $conn->close();
    exit;
}
$check->close();

$stmt = $conn->prepare("INSERT INTO users (full_name, email, country_code, phone, company) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $full_name, $email, $country_code, $phone, $company);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => "Welcome, $full_name! Your account has been created."]);
} else {
    echo json_encode(['success' => false, 'message' => 'Could not create account. Please try again.']);
}

$stmt->close();
$conn->close();
