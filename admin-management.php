<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'audit_helper.php';

checkAdminAuth();

$message = '';
$message_type = 'success';
$current_admin = $_SESSION['admin_username'] ?? '';

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $message_type = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target_id = (int) ($_POST['admin_id'] ?? 0);

    if ($action === 'create') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $phone = trim((string) ($_POST['phone'] ?? ''));

        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $message = 'Username must be 3-50 characters and use only letters, numbers, dots, underscores, or hyphens.';
            $message_type = 'error';
        } elseif (strlen($password) < 8) {
            $message = 'Password must be at least 8 characters long.';
            $message_type = 'error';
        } elseif ($password !== $confirmation) {
            $message = 'Passwords do not match.';
            $message_type = 'error';
        } elseif ($phone === '') {
            $message = 'A recovery phone number is required for password reset via OTP.';
            $message_type = 'error';
        } else {
            $check = $conn->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
            $check->bind_param('s', $username);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();
            $check->close();

            if ($exists) {
                $message = 'That administrator username already exists.';
                $message_type = 'error';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $conn->prepare("INSERT INTO admins (username, password, role, is_active, phone) VALUES (?, ?, 'admin', 1, ?)");
                $insert->bind_param('sss', $username, $hash, $phone);
                if ($insert->execute()) {
                    $message = "Administrator '{$username}' was created successfully.";
                    logAudit($conn, 'admin_created', "Administrator '{$username}' was created by '{$current_admin}'");
                } else {
                    $message = 'Unable to create the administrator account.';
                    $message_type = 'error';
                }
                $insert->close();
            }
        }
    } elseif (in_array($action, ['toggle', 'delete'], true) && $target_id > 0) {
        $lookup = $conn->prepare('SELECT username, is_active FROM admins WHERE id = ? LIMIT 1');
        $lookup->bind_param('i', $target_id);
        $lookup->execute();
        $target = $lookup->get_result()->fetch_assoc();
        $lookup->close();

        if (!$target) {
            $message = 'Administrator account was not found.';
            $message_type = 'error';
        } elseif ($target['username'] === $current_admin) {
            $message = 'You cannot disable or delete the administrator account currently in use.';
            $message_type = 'error';
        } elseif ($action === 'toggle') {
            $new_status = (int) !$target['is_active'];
            $update = $conn->prepare('UPDATE admins SET is_active = ? WHERE id = ?');
            $update->bind_param('ii', $new_status, $target_id);
            $update->execute();
            $update->close();
            $message = $new_status ? "Administrator '{$target['username']}' was enabled." : "Administrator '{$target['username']}' was disabled.";
            logAudit($conn, 'admin_status_changed', "Administrator '{$target['username']}' was " . ($new_status ? 'enabled' : 'disabled'));
        } else {
            $delete = $conn->prepare('DELETE FROM admins WHERE id = ?');
            if (!$delete) {
                $message = 'Delete prepare failed: ' . $conn->error;
                $message_type = 'error';
            } else {
                $delete->bind_param('i', $target_id);
                if ($delete->execute() && $delete->affected_rows > 0) {
                    $delete->close();
                    $message = "Administrator '{$target['username']}' was deleted.";
                    logAudit($conn, 'admin_deleted', "Administrator '{$target['username']}' was deleted");
                    header('Location: admin-management.php?msg=' . urlencode($message));
                    exit();
                } else {
                    $err = $delete->error ?: $conn->error;
                    $message = 'Delete failed' . ($err ? ': ' . $err : ' — no rows affected (ID may not exist).');
                    $message_type = 'error';
                    $delete->close();
                }
            }
        }
    }
}

$admins = [];
$result = $conn->query('SELECT id, username, role, is_active, phone, created_at FROM admins ORDER BY created_at ASC');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $admins[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Access - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        @media (max-width: 767px) {
            .admins-table {
                min-width: 620px;
            }

            .admins-table th,
            .admins-table td {
                white-space: nowrap;
            }

            .admins-table th:last-child,
            .admins-table td:last-child {
                min-width: 150px;
            }
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen">
    <?php require_once 'admin_sidebar.php'; ?>
    <main class="md:ml-72 p-6 md:p-10 lg:p-12">
        <header class="mb-8">
            <div class="flex items-center gap-3 mb-1">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900">Administrator Access</h2>
                    <p class="mt-1 text-sm text-gray-500">Create and manage administrator credentials separately from voters.</p>
                </div>
            </div>
        </header>

        <?php if ($message !== ''): ?>
            <div class="mb-6 rounded-2xl border px-4 py-3 text-sm font-medium <?php echo $message_type === 'error' ? 'border-red-100 bg-red-50 text-red-700' : 'border-blue-100 bg-blue-50 text-blue-700'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <section class="premium-card p-6 mb-8 max-w-2xl">
            <h3 class="text-lg font-bold text-gray-900 mb-1">Add administrator</h3>
            <p class="text-sm text-gray-500 mb-6">This account will log in through the secure admin portal and will not be a voter.</p>
            <form method="POST" class="grid gap-4 sm:grid-cols-2">
                <input type="hidden" name="action" value="create">
                <label class="text-sm font-semibold text-gray-700">Username
                    <input name="username" required maxlength="50" autocomplete="username" class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3" placeholder="e.g. elections_manager">
                </label>
                <label class="text-sm font-semibold text-gray-700">Phone Number
                    <input type="tel" name="phone" required autocomplete="tel" class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3" placeholder="e.g. 233241234567">
                </label>
                <label class="text-sm font-semibold text-gray-700">Password
                    <input type="password" name="password" required minlength="8" autocomplete="new-password" class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3" placeholder="At least 8 characters">
                </label>
                <label class="text-sm font-semibold text-gray-700">Confirm password
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3">
                </label>
                <div class="flex items-end sm:col-span-2">
                    <button class="w-full rounded-xl bg-blue-600 px-4 py-3 font-bold text-white hover:bg-blue-700">Create admin account</button>
                </div>
            </form>
        </section>

        <section class="premium-card overflow-hidden">
            <div class="border-b border-gray-100 px-6 py-4">
                <h3 class="font-bold text-gray-900">Existing administrators</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="admins-table w-full text-left">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                        <tr><th class="px-6 py-4">Username</th><th class="px-6 py-4">Phone</th><th class="px-6 py-4">Status</th><th class="px-6 py-4">Created</th><th class="px-6 py-4 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td class="px-6 py-4 font-semibold text-gray-900"><?php echo htmlspecialchars($admin['username']); ?></td>
                                <td class="px-6 py-4 text-sm text-gray-500"><?php echo !empty($admin['phone']) ? htmlspecialchars($admin['phone']) : '<span class="text-orange-400 font-medium">Not set</span>'; ?></td>
                                <td class="px-6 py-4"><?php echo (int) $admin['is_active'] === 1 ? 'Active' : 'Disabled'; ?></td>
                                <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($admin['created_at']); ?></td>
                                <td class="px-6 py-4 text-right">
                                    <?php if ($admin['username'] !== $current_admin): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="admin_id" value="<?php echo (int) $admin['id']; ?>">
                                            <input type="hidden" name="action" value="toggle">
                                            <button class="mr-3 text-sm font-bold text-blue-600"><?php echo (int) $admin['is_active'] === 1 ? 'Disable' : 'Enable'; ?></button>
                                        </form>
                                        <form method="POST" class="inline" onsubmit="return confirm('Delete this administrator account?');">
                                            <input type="hidden" name="admin_id" value="<?php echo (int) $admin['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button class="text-sm font-bold text-red-600">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-xs font-bold uppercase text-gray-400">Current account</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
