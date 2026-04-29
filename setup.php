<?php
// ============================================
// setup.php — Setup database and tables
// Run this once: http://localhost/alpha/setup.php
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'alpha_computer_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

echo "<h2>Alpha Computer - Database Setup</h2>";

// Create database
if ($conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME)) {
    echo "✅ Database <strong>" . DB_NAME . "</strong> ready.<br>";
} else {
    echo "❌ Error creating database: " . $conn->error . "<br>";
}

$conn->select_db(DB_NAME);

// ── users table ──────────────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    full_name    VARCHAR(255) NOT NULL,
    email        VARCHAR(255) NOT NULL UNIQUE,
    country_code VARCHAR(10)  NOT NULL,
    phone        VARCHAR(20)  NOT NULL,
    company      VARCHAR(255) DEFAULT '',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "✅ Table <strong>users</strong> ready.<br>";

// ── quote_requests table ─────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS quote_requests (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    email         VARCHAR(255) NOT NULL,
    subject       VARCHAR(255) NOT NULL,
    product_name  VARCHAR(500) DEFAULT '',
    description   TEXT         NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "✅ Table <strong>quote_requests</strong> ready.<br>";

// ── support_messages table ───────────────────
$conn->query("CREATE TABLE IF NOT EXISTS support_messages (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    email         VARCHAR(255) NOT NULL,
    subject       VARCHAR(255) NOT NULL,
    description   TEXT         NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
echo "✅ Table <strong>support_messages</strong> ready.<br>";

$conn->close();

echo "<br><strong style='color:green'>✅ Setup complete! All tables are ready.</strong>";
echo "<br><br><a href='index.html'>← Go to Website</a>";
?>
