<?php
header('Location: admin-settings.php');
exit();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'admin_auth.php';
require_once 'db.php';
require_once 'audit_helper.php';
checkAdminAuth();

$message = '';
$message_type = '';
$logout_required = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_username = $_SESSION['admin_username'] ?? ($_SESSION['username'] ?? 'admin');

    if (isset($_POST['new_username'])) {
        $current_password = $_POST['current_password_username'] ?? '';
        $new_username = trim((string) ($_POST['new_username'] ?? ''));

        if ($new_username === '') {
            $message = 'New username cannot be empty.';
            $message_type = 'error';
        } elseif (strlen($new_username) < 3) {
            $message = 'Username must be at least 3 characters long.';
            $message_type = 'error';
        } elseif (preg_match('/[^A-Za-z0-9_.-]/', $new_username)) {
            $message = 'Username can only contain letters, numbers, dots, underscores, and hyphens.';
            $message_type = 'error';
        } else {
            $admin_record = null;
            $admin_stmt = $conn->prepare("SELECT username, password FROM admins WHERE username = ? AND is_active = 1 LIMIT 1");
            if ($admin_stmt) {
                $admin_stmt->bind_param('s', $admin_username);
                $admin_stmt->execute();
                $admin_result = $admin_stmt->get_result();
                $admin_record = $admin_result ? $admin_result->fetch_assoc() : null;
                $admin_stmt->close();
            }

            if (!$admin_record || !password_verify($current_password, $admin_record['password'])) {
                $message = 'Current password is incorrect.';
                $message_type = 'error';
            } else {
                $existing_stmt = $conn->prepare("SELECT id FROM admins WHERE username = ? AND username != ? LIMIT 1");
                if ($existing_stmt) {
                    $existing_stmt->bind_param('ss', $new_username, $admin_username);
                    $existing_stmt->execute();
                    $existing_result = $existing_stmt->get_result();
                    $existing_admin = $existing_result ? $existing_result->fetch_assoc() : null;
                    $existing_stmt->close();
                } else {
                    $existing_admin = null;
                }

                if (!$existing_admin) {
                    $user_check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND username != ? LIMIT 1");
                    if ($user_check_stmt) {
                        $user_check_stmt->bind_param('ss', $new_username, $admin_username);
                        $user_check_stmt->execute();
                        $user_check_result = $user_check_stmt->get_result();
                        $existing_user = $user_check_result ? $user_check_result->fetch_assoc() : null;
                        $user_check_stmt->close();
                    } else {
                        $existing_user = null;
                    }
                } else {
                    $existing_user = null;
                }

                if ($existing_admin || $existing_user) {
                    $message = 'That username is already in use. Please choose another one.';
                    $message_type = 'error';
                } else {
                    $update_stmt = $conn->prepare("UPDATE admins SET username = ? WHERE username = ?");
                    $update_stmt->bind_param('ss', $new_username, $admin_username);
                    $update_stmt->execute();
                    $update_stmt->close();

                    $_SESSION['admin_username'] = $new_username;
                    $_SESSION['username'] = $new_username;
                    $message = 'Username changed successfully. You are now signed in as ' . $new_username . '.';
                    $message_type = 'success';
                    logAudit($conn, 'admin_username_changed', "Admin '{$admin_username}' changed username to '{$new_username}'");
                    $admin_username = $new_username;
                    $logout_required = false;
                }
            }
        }
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (strlen($new_password) < 6) {
            $message = 'New password must be at least 6 characters long.';
            $message_type = 'error';
        } elseif ($new_password !== $confirm_password) {
            $message = 'New password and confirmation do not match.';
            $message_type = 'error';
        } else {
            $admin_record = null;
            $admin_stmt = $conn->prepare("SELECT username, password FROM admins WHERE username = ? AND is_active = 1 LIMIT 1");
            if ($admin_stmt) {
                $admin_stmt->bind_param('s', $admin_username);
                $admin_stmt->execute();
                $admin_result = $admin_stmt->get_result();
                $admin_record = $admin_result ? $admin_result->fetch_assoc() : null;
                $admin_stmt->close();
            }

            if ($admin_record && password_verify($current_password, $admin_record['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = ?");
                $update_stmt->bind_param('ss', $hashed_password, $admin_username);
                $update_stmt->execute();
                $update_stmt->close();

                $message = 'Password changed successfully. Please log in again.';
                $message_type = 'success';
                logAudit($conn, 'admin_password_changed', "Admin '{$admin_username}' updated their password");
                $logout_required = true;
                session_unset();
                session_destroy();
            } else {
                $message = 'Current password is incorrect.';
                $message_type = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 50;
        }

        .security-shell {
            width: min(1100px, 100%);
        }

        .security-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.5rem 1.75rem;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.06), rgba(14, 165, 233, 0.05), rgba(255,255,255,1));
        }

        .security-hero__content {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .security-hero__icon {
            width: 3.25rem;
            height: 3.25rem;
            border-radius: 1rem;
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.18);
        }

        .security-eyebrow {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            font-weight: 800;
            color: #3b82f6;
            margin-bottom: 0.35rem;
        }

        .security-hero h3 {
            font-size: clamp(1.6rem, 2vw, 2.2rem);
            font-weight: 800;
            letter-spacing: -0.04em;
            color: #0f172a;
            margin: 0;
        }

        .security-hero p {
            margin-top: 0.3rem;
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .security-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.5rem;
        }

        .security-card {
            padding: 1.5rem;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .card-icon {
            width: 2.8rem;
            height: 2.8rem;
            border-radius: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
        }

        .card-icon.blue {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
        }

        .card-icon.violet {
            background: linear-gradient(135deg, #7c3aed, #8b5cf6);
        }

        .card-header h4 {
            font-size: 1.15rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }

        .card-header p {
            margin: 0.2rem 0 0;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
        }

        @media (max-width: 900px) {
            .security-hero {
                flex-direction: column;
                align-items: flex-start;
            }

            .security-grid {
                grid-template-columns: 1fr;
            }
        }
        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); }
        @media (min-width: 768px) { #notif-fixed { top: 1rem; } }
    </style>
</head>

<body class="bg-slate-50 h-[100dvh] overflow-hidden">
    <div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
        <?php require_once 'admin_sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 md:ml-72 p-6 md:p-10 lg:p-12 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden">
            <!-- Notification Bell — fixed top-right -->
            <div id="notif-fixed" class="fixed right-4 z-[400]">
                <?php require_once 'admin_notifications_bell.php'; ?>
            </div>
            <!-- Mobile Header -->
            <header class="md:hidden flex items-center justify-between mb-8">
                <h1 class="text-xl font-bold text-gray-900 tracking-tight">Security</h1>
            </header>
            <!-- Header -->
            <header class="flex flex-col sm:flex-row sm:items-center justify-between mb-10 animate-fade-in pr-14">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Security</h2>
                    <p class="text-sm text-gray-500 font-medium">Manage your administrative credentials</p>
                </div>
                <div class="flex items-center gap-4 mt-5 sm:mt-0">
                    <div class="text-right mr-4 hidden sm:block">
                        <p class="text-sm font-bold text-gray-900">Security Center</p>
                        <span class="text-[10px] font-bold text-indigo-500 uppercase">Protection</span>
                    </div>
                </div>
            </header>

            <div class="security-shell mx-auto animate-fade-in" style="animation-delay: 0.1s">
                <div class="security-hero premium-card mb-8">
                    <div class="security-hero__content">
                        <div class="security-hero__icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <p class="security-eyebrow">Account protection</p>
                            <h3>Security Settings</h3>
                            <p>Manage your admin identity and protect access to the GTvote dashboard.</p>
                        </div>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="mb-8 p-4 rounded-2xl flex items-center gap-3 <?php echo $message_type === 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
                        <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> text-lg"></i>
                        <span class="text-sm font-bold"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!$logout_required): ?>
                    <div class="security-grid">
                        <div class="security-card premium-card">
                            <div class="card-header">
                                <div class="card-icon blue">
                                    <i class="fas fa-key"></i>
                                </div>
                                <div>
                                    <h4>Change Password</h4>
                                    <p>Update your authentication credentials</p>
                                </div>
                            </div>

                            <form method="POST" class="space-y-6 mt-6">
                                <div>
                                    <label for="current_password" class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Current Password</label>
                                    <div class="relative group">
                                        <input type="password" id="current_password" name="current_password" required class="w-full px-5 py-4 rounded-2xl border border-gray-100 bg-gray-50/50 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/5 transition-all outline-none font-medium" placeholder="••••••••">
                                        <button type="button" onclick="togglePasswordVisibility('current_password', 'current_password_icon')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                                            <i id="current_password_icon" class="fas fa-eye text-sm"></i>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label for="new_password" class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">New Password</label>
                                    <div class="relative group">
                                        <input type="password" id="new_password" name="new_password" required minlength="6" class="w-full px-5 py-4 rounded-2xl border border-gray-100 bg-gray-50/50 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/5 transition-all outline-none font-medium" placeholder="Min. 6 characters">
                                        <button type="button" onclick="togglePasswordVisibility('new_password', 'new_password_icon')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                                            <i id="new_password_icon" class="fas fa-eye text-sm"></i>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label for="confirm_password" class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Confirm New Password</label>
                                    <div class="relative group">
                                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6" class="w-full px-5 py-4 rounded-2xl border border-gray-100 bg-gray-50/50 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/5 transition-all outline-none font-medium" placeholder="Confirm selection">
                                        <button type="button" onclick="togglePasswordVisibility('confirm_password', 'confirm_password_icon')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                                            <i id="confirm_password_icon" class="fas fa-eye text-sm"></i>
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" class="btn-premium w-full py-4 shadow-lg flex items-center justify-center gap-2">
                                    <i class="fas fa-save text-sm"></i>
                                    Update Password
                                </button>
                            </form>
                        </div>

                        <div class="security-card premium-card">
                            <div class="card-header">
                                <div class="card-icon violet">
                                    <i class="fas fa-user-edit"></i>
                                </div>
                                <div>
                                    <h4>Change Username</h4>
                                    <p>Update your admin login name</p>
                                </div>
                            </div>

                            <form method="POST" class="space-y-6 mt-6">
                                <div>
                                    <label for="new_username" class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">New Username</label>
                                    <div class="relative group">
                                        <input type="text" id="new_username" name="new_username" required value="<?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'admin'); ?>" class="w-full px-5 py-4 rounded-2xl border border-gray-100 bg-gray-50/50 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/5 transition-all outline-none font-medium" placeholder="Enter new username">
                                    </div>
                                </div>

                                <div>
                                    <label for="current_password_username" class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Current Password</label>
                                    <div class="relative group">
                                        <input type="password" id="current_password_username" name="current_password_username" required class="w-full px-5 py-4 rounded-2xl border border-gray-100 bg-gray-50/50 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/5 transition-all outline-none font-medium" placeholder="••••••••">
                                        <button type="button" onclick="togglePasswordVisibility('current_password_username', 'current_password_username_icon')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                                            <i id="current_password_username_icon" class="fas fa-eye text-sm"></i>
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" class="btn-premium w-full py-4 shadow-lg flex items-center justify-center gap-2">
                                    <i class="fas fa-user-edit text-sm"></i>
                                    Change Username
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-10 premium-card px-8">
                        <div class="w-20 h-20 bg-green-50 rounded-3xl flex items-center justify-center mx-auto mb-6 text-green-600">
                            <i class="fas fa-check-double text-3xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Change Complete</h3>
                        <p class="text-gray-500 font-medium mb-8">You have been logged out for security purposes. Please sign in with your new credentials.</p>
                        <a href="login.php" class="inline-flex items-center px-8 py-4 bg-gray-900 text-white rounded-2xl font-bold shadow-lg shadow-gray-200 hover:bg-black transition-all transform hover:scale-[1.02] active:scale-[0.98] gap-2">
                            <i class="fas fa-sign-in-alt text-sm"></i>
                            Proceed to Login
                        </a>
                    </div>
                <?php endif; ?>

                <div class="mt-8 p-6 bg-blue-50 rounded-2xl border border-blue-100">
                    <h4 class="text-xs font-bold text-blue-700 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <i class="fas fa-info-circle"></i>
                        Security Notice
                    </h4>
                    <ul class="text-[11px] text-blue-600 space-y-2 font-medium">
                        <li class="flex items-start gap-2"><span class="w-1 h-1 rounded-full bg-blue-300 mt-1.5"></span> Passwords must be at least 6 characters long.</li>
                        <li class="flex items-start gap-2"><span class="w-1 h-1 rounded-full bg-blue-300 mt-1.5"></span> After a successful change, your session will be reset for security.</li>
                        <li class="flex items-start gap-2"><span class="w-1 h-1 rounded-full bg-blue-300 mt-1.5"></span> Use a unique username and avoid personal or common dictionary words.</li>
                    </ul>
                </div>
            </div>

            <footer class="mt-20 text-center">
                <p class="text-[10px] font-bold text-black uppercase tracking-widest">GTvote Secure Administrative
                    Access Panel</p>
            </footer>
        </main>
    </div>

    <script>
        function togglePasswordVisibility(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.className = 'fas fa-eye-slash text-sm';
            } else {
                passwordInput.type = 'password';
                icon.className = 'fas fa-eye text-sm';
            }
        }

        document.getElementById('confirm_password')?.addEventListener('input', function () {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;

            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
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
```