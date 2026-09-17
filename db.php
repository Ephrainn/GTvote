<?php
// db.php - Database connection for Voting System
$host = 'mysql-gtvot3.alwaysdata.net';
$db = 'gtvot3_voting_system';
$user = 'gtvot3';
$pass = 'Qu@r$hie23';

// Timezone configuration - Change this to match your local timezone
$local_timezone = 'UTC'; // Examples: 'America/New_York', 'Europe/London', 'Asia/Tokyo', 'Africa/Lagos'

// Set timezone for PHP
date_default_timezone_set($local_timezone);

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

// Automatic DB Migrations
$conn->query("CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'admin',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

$default_admins = [
    ['admin', 'admin123']
];

foreach ($default_admins as [$admin_username, $admin_password]) {
    $check_stmt = $conn->prepare("SELECT id FROM admins WHERE username = ? LIMIT 1");
    $check_stmt->bind_param('s', $admin_username);
    $check_stmt->execute();
    $existing = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();

    if (!$existing) {
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        $insert_stmt = $conn->prepare("INSERT INTO admins (username, password, role, is_active) VALUES (?, ?, 'admin', 1)");
        $insert_stmt->bind_param('ss', $admin_username, $hashed_password);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
}

$conn->query("ALTER TABLE admins ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL");
$conn->query("ALTER TABLE admins ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) DEFAULT NULL");
$conn->query("ALTER TABLE admins ADD COLUMN IF NOT EXISTS reset_token_expires DATETIME DEFAULT NULL");

$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS faculty VARCHAR(100) DEFAULT NULL");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS year VARCHAR(20) DEFAULT NULL");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) DEFAULT NULL");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token_expires DATETIME DEFAULT NULL");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_approved TINYINT(1) NOT NULL DEFAULT 1");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS approved_at DATETIME DEFAULT NULL");
$conn->query("UPDATE users SET is_approved = 1 WHERE is_approved IS NULL");

// Set MySQL timezone to match PHP timezone
$timezone_offset = date('P'); // Gets the timezone offset (e.g., +01:00, -05:00)
$conn->query("SET time_zone = '$timezone_offset'");

// Function to get formatted local time
function getLocalTime($format = 'Y-m-d H:i:s', $timestamp = null)
{
    global $local_timezone;
    $dt = new DateTime($timestamp ? '@' . $timestamp : 'now', new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone($local_timezone));
    return $dt->format($format);
}

// Function to convert database time to local time for display
function formatLocalTime($db_time, $format = 'M j, Y g:i A')
{
    if (!$db_time)
        return 'N/A';
    $dt = new DateTime($db_time, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone($GLOBALS['local_timezone']));
    return $dt->format($format);
}
?>
