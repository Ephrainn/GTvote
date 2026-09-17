<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'audit_helper.php';
require_once __DIR__ . '/bms_sms.php';

// Check admin authentication
checkAdminAuth();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {
    $target_user_id = (int) $_POST['user_id'];
    $action = $_POST['action'];

    if ($target_user_id > 0 && in_array($action, ['approve', 'reject'], true)) {
        $new_status = $action === 'approve' ? 1 : -1;
        $user_stmt = $conn->prepare("SELECT username, phone FROM users WHERE id = ? LIMIT 1");
        $user_stmt->bind_param('i', $target_user_id);
        $user_stmt->execute();
        $user_row = $user_stmt->get_result()->fetch_assoc();
        $user_stmt->close();

        $stmt = $conn->prepare("UPDATE users SET is_approved = ?, approved_at = CASE WHEN ? = 1 THEN NOW() ELSE NULL END WHERE id = ?");
        $stmt->bind_param('iii', $new_status, $new_status, $target_user_id);
        if ($stmt->execute()) {
            $message = 'User was successfully ' . ($action === 'approve' ? 'approved' : 'rejected') . '.';
            $logAction = $action === 'approve' ? 'user_approved' : 'user_rejected';
            $logDesc = ucfirst($action) . " user ID {$target_user_id}";
            logAudit($conn, $logAction, $logDesc);

            if (!empty($user_row['phone'])) {
                $status_text = $action === 'approve'
                    ? 'Your GTvote account has been approved. You can now log in and vote.'
                    : 'Your GTvote account was not approved. Please contact the election administrator.';
                try {
                    sendBmsSms($user_row['phone'], 'GTvote: ' . $status_text);
                } catch (RuntimeException $sms_exception) {
                    error_log("Approval SMS failed for user ID={$target_user_id}: " . $sms_exception->getMessage());
                    $message .= ' SMS notification could not be sent.';
                }
            }
        } else {
            $message = 'Unable to update the user status right now.';
        }
        $stmt->close();
    }

    if ($target_user_id > 0 && $action === 'delete_user') {
        $user_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
        $user_stmt->bind_param('i', $target_user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        $user_row = $user_result->fetch_assoc();
        $user_stmt->close();

        $username = $user_row['username'] ?? 'Unknown user';

        if ($conn->begin_transaction()) {
            try {
                $delete_votes = $conn->prepare("DELETE FROM votes WHERE user_id = ?");
                $delete_votes->bind_param('i', $target_user_id);
                $delete_votes->execute();
                $delete_votes->close();

                $delete_user = $conn->prepare("DELETE FROM users WHERE id = ?");
                $delete_user->bind_param('i', $target_user_id);
                if (!$delete_user->execute()) {
                    throw new Exception('Unable to delete user record.');
                }
                $delete_user->close();

                $conn->commit();
                $message = "User '{$username}' was removed successfully.";
                logAudit($conn, 'user_deleted', "Deleted user '{$username}' (ID {$target_user_id}) and their vote history");
            } catch (Exception $e) {
                $conn->rollback();
                $message = 'Unable to remove this user right now.';
            }
        } else {
            $message = 'Unable to remove this user right now.';
        }
    }

    if ($message !== '') {
        header('Location: admin-users.php?message=' . urlencode($message));
        exit();
    }
}

if (isset($_GET['message'])) {
    $message = $_GET['message'];
}

// Fetch all users
$users_query = $conn->query("SELECT id, username, phone, faculty, year, is_approved, approved_at, created_at FROM users ORDER BY created_at DESC");
$all_users = [];
if ($users_query) {
    while ($row = $users_query->fetch_assoc()) {
        $all_users[] = $row;
    }
}

$admin_name = isset($_SESSION['admin_username']) ? ucfirst($_SESSION['admin_username']) : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script>
        // Single floating dropdown that uses position:fixed to escape overflow clipping
        const floatingMenu = (() => {
            let panel = null;
            let currentBtn = null;

            function getPanel() {
                if (!panel) {
                    panel = document.createElement('div');
                    panel.id = 'floating-action-panel';
                    panel.style.cssText = [
                        'position:fixed',
                        'z-index:9999',
                        'display:none',
                        'min-width:160px',
                        'background:white',
                        'border:1px solid #e5e7eb',
                        'border-radius:0.9rem',
                        'box-shadow:0 18px 35px rgba(15,23,42,0.15)',
                        'padding:0.4rem'
                    ].join(';');
                    document.body.appendChild(panel);
                }
                return panel;
            }

            function closeMenu() {
                const p = getPanel();
                p.style.display = 'none';
                currentBtn = null;
            }

            function openMenu(btn, html) {
                const p = getPanel();

                // Toggle: clicking same button closes it
                if (currentBtn === btn) {
                    closeMenu();
                    return;
                }

                currentBtn = btn;
                p.innerHTML = html;
                p.style.display = 'block';

                // Position relative to button
                const rect = btn.getBoundingClientRect();
                const panelW = 160;

                let left = rect.right - panelW;
                if (left < 8) left = 8;
                if (left + panelW > window.innerWidth - 8) left = window.innerWidth - panelW - 8;

                // Measure real height after showing
                const panelH = p.getBoundingClientRect().height;
                const spaceBelow = window.innerHeight - rect.bottom;

                let top = spaceBelow >= panelH + 10
                    ? rect.bottom + 6
                    : rect.top - panelH - 6;

                p.style.top  = top + 'px';
                p.style.left = left + 'px';
            }

            // Close on outside click — use capture to detect before bubbling
            document.addEventListener('click', (e) => {
                const p = getPanel();
                if (p.style.display === 'none') return;
                if (p.contains(e.target)) return;
                if (e.target === currentBtn || currentBtn?.contains(e.target)) return;
                closeMenu();
            }, true);

            window.addEventListener('scroll', closeMenu, true);
            window.addEventListener('resize', closeMenu);

            return { openMenu, closeMenu };
        })();

        function toggleUserActionMenu(btn, userId, approvalStatus) {
            const approve = approvalStatus != 1
                ? `<form method="POST" style="margin:0"><input type="hidden" name="user_id" value="${userId}"><input type="hidden" name="action" value="approve"><button type="submit" style="display:block;width:100%;padding:0.6rem 0.75rem;border:none;background:transparent;text-align:left;border-radius:0.65rem;font-size:0.7rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;cursor:pointer;color:#059669;">Approve</button></form>`
                : '';
            const reject = approvalStatus != -1
                ? `<form method="POST" style="margin:0"><input type="hidden" name="user_id" value="${userId}"><input type="hidden" name="action" value="reject"><button type="submit" style="display:block;width:100%;padding:0.6rem 0.75rem;border:none;background:transparent;text-align:left;border-radius:0.65rem;font-size:0.7rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;cursor:pointer;color:#dc2626;">Reject</button></form>`
                : '';
            const remove = `<form method="POST" onsubmit="return confirm('Remove this user and all their vote history? This cannot be undone.')" style="margin:0"><input type="hidden" name="user_id" value="${userId}"><input type="hidden" name="action" value="delete_user"><button type="submit" style="display:block;width:100%;padding:0.6rem 0.75rem;border:none;background:transparent;text-align:left;border-radius:0.65rem;font-size:0.7rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;cursor:pointer;color:#b91c1c;">Remove</button></form>`;

            floatingMenu.openMenu(btn, approve + reject + remove);
        }
    </script>
    <style>
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 50;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
            flex-shrink: 0;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .users-table th,
        .users-table td {
            padding: 0.9rem 0.65rem;
            vertical-align: middle;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            overflow-wrap: normal !important;
            word-break: normal !important;
        }

        .users-table th {
            font-size: 0.7rem;
            line-height: 1.2;
        }

        .users-table td {
            font-size: 0.9rem;
        }

        .users-table .user-column {
            width: 22%;
        }

        .users-table .phone-column {
            width: 20%;
        }

        .users-table .faculty-column {
            width: 24%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .users-table .year-column {
            width: 10%;
        }

        .users-table .status-column {
            width: 12%;
        }

        .users-table .year-column,
        .users-table .status-column {
            white-space: nowrap;
            overflow-wrap: normal;
            word-break: normal;
        }

        .users-table .year-column span,
        .users-table .status-column span {
            white-space: nowrap;
        }

        .users-table .actions-column {
            width: 12%;
            min-width: 60px;
        }

        .users-table .action-toggle {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.8rem;
            border: 1px solid #e5e7eb;
            background: #f8fafc;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .users-table .action-toggle:hover {
            background: #eef2ff;
            border-color: #c7d2fe;
        }

        .users-table td p,
        .users-table td span {
            white-space: nowrap !important;
            overflow-wrap: normal !important;
            word-break: normal !important;
        }

        @media (max-width: 1024px) {
            .users-table {
                table-layout: auto;
            }
            .users-table .faculty-column {
                white-space: nowrap;
                overflow-wrap: normal;
                word-break: normal;
            }

            .users-table th,
            .users-table td {
                padding: 0.75rem 0.5rem;
            }
        }

        @media (max-width: 767px) {
            .users-table {
                min-width: 700px;
                table-layout: fixed;
            }

            .users-table th,
            .users-table td {
                padding: 0.65rem 0.4rem;
            }

            .users-table .user-column {
                width: 140px;
            }

            .users-table .phone-column {
                width: 130px;
            }

            .users-table .faculty-column {
                width: 160px;
            }

            .users-table .year-column {
                width: 75px;
            }

            .users-table .status-column {
                width: 90px;
            }

            .users-table .actions-column {
                width: 60px;
                min-width: 60px;
            }

            .users-table .user-column p,
            .users-table .phone-column span {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 120px;
                display: block;
            }
        }
    </style>
</head>

<body class="bg-slate-50 h-[100dvh] overflow-hidden">
    <div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
        <?php require_once 'admin_sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 md:ml-72 p-6 md:p-10 lg:p-12 h-[100dvh] overflow-y-auto custom-scrollbar">
            <!-- Header -->
            <header class="mb-10 animate-fade-in">
                <div class="flex items-center gap-3 mb-1">
                    <div>
                        <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Users</h2>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-4">
                    <p class="text-sm text-gray-500 font-medium">Manage and view all registered voters.</p>
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-bold text-gray-900">
                            <?php echo count($all_users); ?> Total Users
                        </p>
                        <span class="text-[10px] font-bold text-blue-500 uppercase">System Registry</span>
                    </div>
                </div>
            </header>

            <!-- Users List -->
            <section class="animate-fade-in" style="animation-delay: 0.1s">
                <?php if (!empty($message)): ?>
                    <div class="mb-6 rounded-2xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-700">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="premium-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="users-table w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50">
                                    <th
                                        class="user-column px-3 py-3 text-[10px] font-bold text-black uppercase tracking-widest border-b border-gray-50">
                                        User</th>
                                    <th
                                        class="phone-column px-3 py-3 text-[10px] font-bold text-black uppercase tracking-widest border-b border-gray-50">
                                        Phone</th>
                                    <th
                                        class="faculty-column px-3 py-3 text-[10px] font-bold text-black uppercase tracking-widest border-b border-gray-50">
                                        Faculty</th>
                                    <th
                                        class="year-column px-3 py-3 text-[10px] font-bold text-black uppercase tracking-widest border-b border-gray-50">
                                        Year</th>
                                    <th
                                        class="status-column px-3 py-3 text-[10px] font-bold text-black uppercase tracking-widest border-b border-gray-50">
                                        Status</th>
                                    <th
                                        class="actions-column px-3 py-3 border-b border-gray-50 text-right">
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php if (empty($all_users)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-10 text-center text-gray-500 font-medium">No users
                                            found in the system.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($all_users as $user): ?>
                                        <tr class="hover:bg-gray-50/50 transition-all">
                                            <td class="user-column px-3 py-3">
                                                <div class="flex items-center min-w-0">
                                                    <div class="user-avatar mr-4">
                                                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm font-bold text-gray-900">
                                                            <?php echo htmlspecialchars($user['username']); ?>
                                                        </p>
                                                        <p class="text-[10px] text-gray-400 font-medium">ID: #
                                                            <?php echo $user['id']; ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="phone-column px-3 py-3">
                                                <span class="text-sm text-gray-600 font-medium">
                                                    <?php echo htmlspecialchars($user['phone'] ?? 'No phone'); ?>
                                                </span>
                                            </td>
                                            <td class="faculty-column px-3 py-3">
                                                <span class="text-sm text-gray-600 font-medium">
                                                    <?php echo htmlspecialchars($user['faculty'] ?? '—'); ?>
                                                </span>
                                            </td>
                                            <td class="year-column px-3 py-3">
                                                <span class="px-3 py-1 bg-purple-50 rounded-full text-[10px] font-bold text-purple-600 uppercase tracking-wider">
                                                    <?php echo htmlspecialchars($user['year'] ?? '—'); ?>
                                                </span>
                                            </td>
                                            <td class="status-column px-3 py-3">
                                                <?php $approval_status = isset($user['is_approved']) ? (int) $user['is_approved'] : 1; ?>
                                                <?php if ($approval_status === 1): ?>
                                                    <span class="user-status-badge inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-600">
                                                        Approved
                                                    </span>
                                                <?php elseif ($approval_status === -1): ?>
                                                    <span class="user-status-badge inline-flex items-center rounded-full bg-rose-50 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-rose-600">
                                                        Rejected
                                                    </span>
                                                <?php else: ?>
                                                    <span class="user-status-badge inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-600">
                                                        Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="actions-column px-3 py-3 text-right">
                                                <button type="button"
                                                    class="action-toggle"
                                                    aria-label="Open actions"
                                                    onclick="toggleUserActionMenu(this, <?php echo (int)$user['id']; ?>, <?php echo (int)$approval_status; ?>)">
                                                    <i class="fas fa-ellipsis-v text-sm"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
    <!-- Help Modal -->
    <div id="helpModal"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[250] hidden items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden animate-fade-in">
            <div class="p-8 border-b border-gray-50 flex items-center justify-between bg-[#1e54cc] text-white">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                        <i class="fas fa-info-circle text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Voting Guide</h3>
                        <p class="text-xs text-blue-100 font-medium">System Help & Instructions</p>
                    </div>
                </div>
                <button onclick="hideHelpModal()" class="text-white/60 hover:text-[#5e6165] transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-8 space-y-6 max-h-[60vh] overflow-y-auto custom-scrollbar">
                <div>
                    <h4 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 bg-[#1e54cc] rounded-full"></span> Voting Process
                    </h4>
                    <p class="text-sm text-gray-600 leading-relaxed font-medium">
                        Voters can cast their ballots for active elections by visiting the <span
                            class="text-blue-600">vote.php</span> page. Each voter is limited to one vote per position
                        to ensure fairness.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-50 rounded-2xl">
                        <i class="fas fa-clock text-blue-600 mb-2"></i>
                        <h5 class="text-xs font-bold text-gray-900 mb-1">Timing</h5>
                        <p class="text-[10px] text-gray-500 leading-tight font-medium">Votes can only be cast between
                            the defined start and end dates.</p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-2xl">
                        <i class="fas fa-fingerprint text-blue-600 mb-2"></i>
                        <h5 class="text-xs font-bold text-gray-900 mb-1">Security</h5>
                        <p class="text-[10px] text-gray-500 leading-tight font-medium">All votes are encrypted and
                            linked to verified user accounts.</p>
                    </div>
                </div>
                <div>
                    <h4 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 bg-[#1e54cc] rounded-full"></span> Admin Responsibilities
                    </h4>
                    <ul class="space-y-2">
                        <li class="flex items-start gap-3 text-xs text-gray-600 font-medium">
                            <i class="fas fa-check text-blue-500 mt-0.5"></i>
                            Ensure all candidates have clear descriptions and photos.
                        </li>
                        <li class="flex items-start gap-3 text-xs text-gray-600 font-medium">
                            <i class="fas fa-check text-blue-500 mt-0.5"></i>
                            Monitor live results to detect any system anomalies.
                        </li>
                        <li class="flex items-start gap-3 text-xs text-gray-600 font-medium">
                            <i class="fas fa-check text-blue-500 mt-0.5"></i>
                            Publish winners only after the election has officially ended.
                        </li>
                    </ul>
                </div>
            </div>
            <div class="p-6 bg-gray-50 border-t border-gray-100 text-center">
                <button onclick="hideHelpModal()"
                    class="px-8 py-3 bg-gray-900 text-white rounded-xl font-bold text-xs hover:bg-black transition-all">
                    Got it, thanks!
                </button>
            </div>
        </div>
    </div>

    <script>
        function showHelpModal() {
            document.getElementById('helpModal').classList.remove('hidden');
            document.getElementById('helpModal').classList.add('flex');
        }

        function hideHelpModal() {
            document.getElementById('helpModal').classList.add('hidden');
            document.getElementById('helpModal').classList.remove('flex');
        }

        function showNotifications() { /* replaced by admin_notifications_bell.php */ }
    </script>
</body>

</html>