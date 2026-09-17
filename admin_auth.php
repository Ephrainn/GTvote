<?php
/**
 * Admin authentication helpers.
 * Supports the database-backed admins table used for multi-admin access.
 */

function getAdminDbConnection()
{
    global $conn;

    if (isset($conn) && $conn instanceof mysqli) {
        return $conn;
    }

    require_once __DIR__ . '/db.php';

    if (isset($conn) && $conn instanceof mysqli) {
        return $conn;
    }

    return null;
}

function checkAdminAuth()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
        $conn = getAdminDbConnection();
        $username = $_SESSION['admin_username'] ?? '';
        $is_active = false;
        if ($conn && $username !== '') {
            $stmt = $conn->prepare('SELECT id FROM admins WHERE BINARY username = BINARY ? AND is_active = 1 LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $is_active = (bool) $stmt->get_result()->fetch_assoc();
                $stmt->close();
            }
        }

        if ($is_active) {
            return;
        }

        session_unset();
        session_destroy();
    }

    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
        if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'voter') {
            header('Location: access_denied.php');
            exit();
        }

        header('Location: login.php?error=admin_access_required');
        exit();
    }
}

function loginAdmin($username, $password)
{
    $username = trim((string) $username);
    if ($username === '' || !is_string($password)) {
        return false;
    }

    $conn = getAdminDbConnection();
    if (!$conn) {
        return false;
    }

    $admin_stmt = $conn->prepare("SELECT username, password, role FROM admins WHERE BINARY username = BINARY ? AND is_active = 1 LIMIT 1");
    if (!$admin_stmt) {
        return false;
    }

    $admin_stmt->bind_param('s', $username);
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();
    $admin = $admin_result ? $admin_result->fetch_assoc() : null;
    $admin_stmt->close();

    if ($admin && password_verify($password, $admin['password'])) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['is_admin'] = true;
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['role'] = $admin['role'] ?? 'admin';

        require_once __DIR__ . '/audit_helper.php';
        logAudit($conn, 'admin_login', "Admin '{$admin['username']}' logged in from " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

        return true;
    }

    return false;
}

function logoutAdmin()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $username = $_SESSION['admin_username'] ?? 'admin';
    $conn = getAdminDbConnection();

    require_once __DIR__ . '/audit_helper.php';
    if (function_exists('logAudit') && $conn) {
        logAudit($conn, 'admin_logout', "Admin '$username' logged out");
    }

    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}
?>