<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'audit_helper.php';
require_once 'notification_helper.php';
checkAdminAuth();

// Auto-create settings table
$conn->query("CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Seed default if not exists
$conn->query("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES ('show_results', '1')");

$success = '';
$security_message = '';
$security_message_type = '';
$username_message = '';
$username_message_type = '';

$phone_message = '';
$phone_message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['settings_action'] ?? 'general';

    if ($action === 'general') {
        $show = isset($_POST['show_results']) ? '1' : '0';
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('show_results', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param('ss', $show, $show);
        $stmt->execute();
        $stmt->close();
        $label = $show === '1' ? 'enabled' : 'disabled';
        logAudit($conn, 'results_toggled', "Public results visibility set to: $label");
        $success = 'Settings saved.';
    } elseif ($action === 'username') {
        $admin_username = $_SESSION['admin_username'] ?? 'admin';
        $current_password = $_POST['current_password_username'] ?? '';
        $new_username = trim((string) ($_POST['new_username'] ?? ''));
        $record_stmt = $conn->prepare("SELECT password FROM admins WHERE username = ? AND is_active = 1 LIMIT 1");
        $record_stmt->bind_param('s', $admin_username);
        $record_stmt->execute();
        $record = $record_stmt->get_result()->fetch_assoc();
        $record_stmt->close();

        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $new_username)) {
            $username_message = 'Username must be 3-50 characters and use only letters, numbers, dots, underscores, or hyphens.';
            $username_message_type = 'error';
        } elseif (!$record || !password_verify($current_password, $record['password'])) {
            $username_message = 'Current password is incorrect.';
            $username_message_type = 'error';
        } else {
            $check_stmt = $conn->prepare("SELECT id FROM admins WHERE username = ? UNION SELECT id FROM users WHERE username = ? LIMIT 1");
            $check_stmt->bind_param('ss', $new_username, $new_username);
            $check_stmt->execute();
            $taken = $check_stmt->get_result()->fetch_assoc();
            $check_stmt->close();
            if ($taken && $new_username !== $admin_username) {
                $username_message = 'That username is already in use.';
                $username_message_type = 'error';
            } else {
                $update = $conn->prepare("UPDATE admins SET username = ? WHERE username = ?");
                $update->bind_param('ss', $new_username, $admin_username);
                $update->execute();
                $update->close();
                $_SESSION['admin_username'] = $new_username;
                $_SESSION['username'] = $new_username;
                logAudit($conn, 'admin_username_changed', "Admin '{$admin_username}' changed username to '{$new_username}'");
                $username_message = 'Username changed successfully.';
                $username_message_type = 'success';
            }
        }
    } elseif ($action === 'phone') {
        $admin_username = $_SESSION['admin_username'] ?? 'admin';
        $new_phone = trim((string) ($_POST['phone'] ?? ''));
        $current_password = $_POST['current_password_phone'] ?? '';

        $record_stmt = $conn->prepare("SELECT password FROM admins WHERE username = ? AND is_active = 1 LIMIT 1");
        $record_stmt->bind_param('s', $admin_username);
        $record_stmt->execute();
        $record = $record_stmt->get_result()->fetch_assoc();
        $record_stmt->close();

        if ($new_phone === '') {
            $phone_message = 'Phone number cannot be empty.';
            $phone_message_type = 'error';
        } elseif (!$record || !password_verify($current_password, $record['password'])) {
            $phone_message = 'Current password is incorrect.';
            $phone_message_type = 'error';
        } else {
            $update = $conn->prepare("UPDATE admins SET phone = ? WHERE username = ?");
            $update->bind_param('ss', $new_phone, $admin_username);
            $update->execute();
            $update->close();
            logAudit($conn, 'admin_phone_updated', "Admin '{$admin_username}' updated their recovery phone number");
            $phone_message = 'Recovery phone number updated successfully.';
            $phone_message_type = 'success';
        }
    } elseif ($action === 'password') {
        $admin_username = $_SESSION['admin_username'] ?? 'admin';
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $stmt = $conn->prepare("SELECT password FROM admins WHERE username = ? AND is_active = 1 LIMIT 1");
        $stmt->bind_param('s', $admin_username);
        $stmt->execute();
        $record = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (strlen($new_password) < 6) {
            $security_message = 'New password must be at least 6 characters long.';
            $security_message_type = 'error';
        } elseif ($new_password !== $confirm_password) {
            $security_message = 'New password and confirmation do not match.';
            $security_message_type = 'error';
        } elseif (!$record || !password_verify($current_password, $record['password'])) {
            $security_message = 'Current password is incorrect.';
            $security_message_type = 'error';
        } else {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE admins SET password = ? WHERE username = ?");
            $update->bind_param('ss', $hash, $admin_username);
            $update->execute();
            $update->close();
            logAudit($conn, 'admin_password_changed', "Admin '{$admin_username}' updated their password");
            session_unset();
            session_destroy();
            header('Location: login.php?message=' . urlencode('Password changed successfully. Please log in again.'));
            exit();
        }
    }
}

// Fetch current value
$row = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'show_results'")->fetch_assoc();
$show_results = ($row['setting_value'] ?? '1') === '1';

// Fetch current admin phone
$admin_username_session = $_SESSION['admin_username'] ?? 'admin';
$phone_row = $conn->prepare("SELECT phone FROM admins WHERE username = ? LIMIT 1");
$phone_row->bind_param('s', $admin_username_session);
$phone_row->execute();
$phone_data = $phone_row->get_result()->fetch_assoc();
$phone_row->close();
$current_phone = $phone_data['phone'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); }
        @media (min-width: 768px) { #notif-fixed { top: 1rem; } }
    </style>
</head>
<body class="bg-slate-50 h-screen overflow-hidden">
<div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
    <?php require_once 'admin_sidebar.php'; ?>

    <main class="flex-1 md:ml-72 p-6 md:p-10 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden">
        <!-- Notification Bell — fixed top-right -->
        <div id="notif-fixed" class="fixed right-4 z-[400]">
            <?php require_once 'admin_notifications_bell.php'; ?>
        </div>

        <header class="flex items-center justify-between mb-8 pr-14">
            <div>
                <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">System Settings</h2>
                <p class="text-sm text-gray-500 font-medium">Control public-facing features of GTvote.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 rounded-2xl p-4 mb-6 flex items-center gap-3">
                <i class="fas fa-check-circle text-green-600"></i>
                <span class="font-bold"><?php echo $success; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" class="max-w-xl space-y-6">
            <input type="hidden" name="settings_action" value="general">

            <!-- Results Visibility Toggle -->
            <div class="premium-card rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-black text-gray-900 text-lg">Public Results</h3>
                        <p class="text-sm text-gray-500 mt-1">When enabled, anyone can view live results on the results page without logging in.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer ml-6 shrink-0">
                        <input type="checkbox" name="show_results" id="show_results" class="sr-only peer"
                            <?php echo $show_results ? 'checked' : ''; ?>>
                        <div class="w-14 h-7 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-7 after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <div id="status-label" class="mt-3 text-xs font-bold uppercase tracking-widest <?php echo $show_results ? 'text-green-600' : 'text-red-500'; ?>">
                    <?php echo $show_results ? '● Results are publicly visible' : '● Results are hidden from public'; ?>
                </div>
            </div>

            <button type="submit" class="btn-premium text-white font-bold py-3 px-8 rounded-xl">
                <i class="fas fa-save mr-2"></i> Save Settings
            </button>
        </form>

        <?php if ($security_message): ?>
            <div class="max-w-xl mt-8 rounded-2xl p-4 <?php echo $security_message_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-green-50 border border-green-200 text-green-700'; ?>">
                <?php echo htmlspecialchars($security_message); ?>
            </div>
        <?php endif; ?>

        <section class="premium-card max-w-xl mt-8 p-6">
            <h3 class="font-black text-gray-900 text-lg">Security Settings</h3>
            <p class="text-sm text-gray-500 mt-1 mb-5">Change the password used to access the admin dashboard.</p>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="settings_action" value="password">
                <input type="password" name="current_password" class="form-input" placeholder="Current password" required>
                <input type="password" name="new_password" class="form-input" placeholder="New password (minimum 6 characters)" minlength="6" required>
                <input type="password" name="confirm_password" class="form-input" placeholder="Confirm new password" minlength="6" required>
                <button type="submit" class="btn-premium text-white font-bold py-3 px-6 rounded-xl">
                    <i class="fas fa-key mr-2"></i>Change Password
                </button>
            </form>
        </section>

        <?php if ($username_message): ?>
            <div class="max-w-xl mt-8 rounded-2xl p-4 <?php echo $username_message_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-green-50 border border-green-200 text-green-700'; ?>">
                <?php echo htmlspecialchars($username_message); ?>
            </div>
        <?php endif; ?>

        <section class="premium-card max-w-xl mt-8 p-6">
            <h3 class="font-black text-gray-900 text-lg">Change Username</h3>
            <p class="text-sm text-gray-500 mt-1 mb-5">Update the name used to sign in to the admin dashboard.</p>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="settings_action" value="username">
                <input type="text" name="new_username" class="form-input" placeholder="New username" minlength="3" maxlength="50" required>
                <input type="password" name="current_password_username" class="form-input" placeholder="Current password" required>
                <button type="submit" class="btn-premium text-white font-bold py-3 px-6 rounded-xl">
                    <i class="fas fa-user-edit mr-2"></i>Change Username
                </button>
            </form>
        </section>

        <?php if ($phone_message): ?>
            <div class="max-w-xl mt-8 rounded-2xl p-4 <?php echo $phone_message_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-green-50 border border-green-200 text-green-700'; ?>">
                <i class="fas <?php echo $phone_message_type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?> mr-2"></i>
                <?php echo htmlspecialchars($phone_message); ?>
            </div>
        <?php endif; ?>

        <section class="premium-card max-w-xl mt-8 p-6">
            <h3 class="font-black text-gray-900 text-lg flex items-center gap-2">
                Recovery Phone Number
                <?php if (empty($current_phone)): ?>
                    <span class="text-xs font-bold text-orange-500 bg-orange-50 border border-orange-200 px-2 py-0.5 rounded-full">Not set</span>
                <?php endif; ?>
            </h3>
            <p class="text-sm text-gray-500 mt-1 mb-2">Used to receive OTP codes when you use "Forgot Password" on the admin login page.</p>
            <?php if (!empty($current_phone)): ?>
                <p class="text-xs font-bold text-blue-600 mb-4"><i class="fas fa-mobile-alt mr-1"></i> Current: <?php echo htmlspecialchars($current_phone); ?></p>
            <?php else: ?>
                <p class="text-xs font-bold text-orange-500 mb-4"><i class="fas fa-exclamation-triangle mr-1"></i> No phone set — the forgot password feature will not work until this is added.</p>
            <?php endif; ?>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="settings_action" value="phone">
                <input type="tel" name="phone" class="form-input" placeholder="e.g. 233241234567"
                    value="<?php echo htmlspecialchars($current_phone); ?>" required>
                <input type="password" name="current_password_phone" class="form-input" placeholder="Current password to confirm" required>
                <button type="submit" class="btn-premium text-white font-bold py-3 px-6 rounded-xl">
                    <i class="fas fa-mobile-alt mr-2"></i>Update Phone Number
                </button>
            </form>
        </section>
    </main>
</div>

<script>
document.getElementById('show_results').addEventListener('change', function() {
    const label = document.getElementById('status-label');
    if (this.checked) {
        label.textContent = '● Results are publicly visible';
        label.className = 'mt-3 text-xs font-bold uppercase tracking-widest text-green-600';
    } else {
        label.textContent = '● Results are hidden from public';
        label.className = 'mt-3 text-xs font-bold uppercase tracking-widest text-red-500';
    }
});
</script>
</body>
</html>
