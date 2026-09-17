<?php
/**
 * Notification helper — thin wrapper around the admin_notifications table.
 *
 * Types used in this project:
 *   new_user  – a voter just registered and needs approval
 */

function _ensureNotificationsTable($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS admin_notifications (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        type        VARCHAR(50)  NOT NULL,
        title       VARCHAR(255) NOT NULL,
        body        TEXT,
        link        VARCHAR(255) DEFAULT NULL,
        is_read     TINYINT(1)   NOT NULL DEFAULT 0,
        created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/**
 * Write a notification for the admin panel.
 */
function addNotification($conn, $type, $title, $body = '', $link = null) {
    _ensureNotificationsTable($conn);
    $stmt = $conn->prepare(
        "INSERT INTO admin_notifications (type, title, body, link) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('ssss', $type, $title, $body, $link);
    $stmt->execute();
    $stmt->close();
}

/**
 * Return the count of unread notifications.
 */
function getUnreadNotificationCount($conn) {
    _ensureNotificationsTable($conn);
    $r = $conn->query("SELECT COUNT(*) AS c FROM admin_notifications WHERE is_read = 0");
    return $r ? (int)$r->fetch_assoc()['c'] : 0;
}

/**
 * Return the N most-recent notifications (read or unread).
 */
function getRecentNotifications($conn, $limit = 10) {
    _ensureNotificationsTable($conn);
    $stmt = $conn->prepare(
        "SELECT * FROM admin_notifications ORDER BY created_at DESC LIMIT ?"
    );
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/**
 * Mark one notification as read.
 */
function markNotificationRead($conn, $id) {
    _ensureNotificationsTable($conn);
    $stmt = $conn->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
}

/**
 * Mark ALL notifications as read.
 */
function markAllNotificationsRead($conn) {
    _ensureNotificationsTable($conn);
    $conn->query("UPDATE admin_notifications SET is_read = 1 WHERE is_read = 0");
}
?>
