<?php
/**
 * Logs an admin action to the audit_log table.
 */
function logAudit($conn, $action, $description = '') {
    $admin = $_SESSION['admin_username'] ?? 'admin';
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '';

    // Ensure table exists
    $conn->query("CREATE TABLE IF NOT EXISTS audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_username VARCHAR(100) NOT NULL,
        action VARCHAR(100) NOT NULL,
        description TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $conn->prepare("INSERT INTO audit_log (admin_username, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssss', $admin, $action, $description, $ip);
    $stmt->execute();
    $stmt->close();
}
?>
