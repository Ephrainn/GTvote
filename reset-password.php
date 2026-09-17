<?php
session_start();
require_once 'db.php';

$message = '';
$message_type = '';
$code_verified  = !empty($_SESSION['password_reset_verified']);
$password_updated = false;

$reset_user_id = (int) ($_SESSION['password_reset_user_id'] ?? 0);
$acct_type     = $_SESSION['password_reset_type'] ?? 'user'; // 'user' or 'admin'
$table         = ($acct_type === 'admin') ? 'admins' : 'users';
$user          = null;

if ($reset_user_id <= 0) {
    $message      = 'No password reset request was found. Please request a new SMS code.';
    $message_type = 'error';
} else {
    $stmt = $conn->prepare("SELECT id, username FROM {$table} WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $reset_user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        $message      = 'The password reset request is no longer available. Please request a new SMS code.';
        $message_type = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        // Step 1 — verify OTP
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'verify_code') {
            $token      = trim($_POST['otp'] ?? '');
            $token_hash = hash('sha256', $token);

            $stmt = $conn->prepare("SELECT id FROM {$table} WHERE id = ? AND reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
            $stmt->bind_param('is', $reset_user_id, $token_hash);
            $stmt->execute();
            $res = $stmt->get_result();
            $stmt->close();

            if ($res && $res->num_rows === 1) {
                $_SESSION['password_reset_verified'] = true;
                $code_verified = true;
                $message       = 'Code confirmed. You can now create a new password.';
                $message_type  = 'success';
            } else {
                $message      = 'This SMS reset code is invalid, expired, or has already been used. Please try again.';
                $message_type = 'error';
            }

        // Step 2 — update password
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update_password') {
            if (!$code_verified) {
                $message      = 'Please confirm the SMS reset code before setting a new password.';
                $message_type = 'error';
            } else {
                $stmt = $conn->prepare("SELECT id FROM {$table} WHERE id = ? AND reset_token IS NOT NULL AND reset_token_expires > NOW() LIMIT 1");
                $stmt->bind_param('i', $reset_user_id);
                $stmt->execute();
                $res = $stmt->get_result();
                $stmt->close();

                $new_password     = $_POST['password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';

                if (!$res || $res->num_rows !== 1) {
                    $message      = 'This reset code has expired. Please request a new code.';
                    $message_type = 'error';
                    $code_verified = false;
                    unset($_SESSION['password_reset_verified']);
                } elseif ($new_password === '' || $confirm_password === '') {
                    $message      = 'Please fill in all fields.';
                    $message_type = 'error';
                } elseif ($new_password !== $confirm_password) {
                    $message      = 'Passwords do not match.';
                    $message_type = 'error';
                } elseif (strlen($new_password) < 6) {
                    $message      = 'Password must be at least 6 characters.';
                    $message_type = 'error';
                } else {
                    $new_hash    = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_stmt = $conn->prepare("UPDATE {$table} SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
                    $update_stmt->bind_param('si', $new_hash, $reset_user_id);

                    if ($update_stmt->execute()) {
                        unset($_SESSION['password_reset_user_id'], $_SESSION['password_reset_verified'], $_SESSION['password_reset_type']);
                        $_SESSION['login_notice'] = 'Your password has been successfully updated. You can now log in with your new password.';
                        header('Location: login.php');
                        exit;
                    } else {
                        $message      = 'An error occurred during password update. Please try again.';
                        $message_type = 'error';
                    }
                    $update_stmt->close();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Set New Password - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        .ent-input {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            color: #0f172a;
            background-color: #f8fafc;
            transition: all 0.2s ease;
        }
        .ent-input:focus {
            outline: none;
            border-color: var(--primary);
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 233, 0.1);
        }
        .ent-input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            transition: color 0.2s ease;
        }
        .ent-input:focus ~ .ent-input-icon {
            color: var(--primary);
        }
        .strength-weak { background-color: #ef4444; }
        .strength-medium { background-color: #f59e0b; }
        .strength-strong { background-color: #10b981; }

        .hero-bg {
            background: radial-gradient(circle at top left, #0f172a, #1e293b),
                linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            position: relative;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            animation: float 20s infinite linear;
        }

        @keyframes float {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% {
                transform: translateY(-100vh) rotate(360deg);
                opacity: 0;
            }
        }
    </style>
</head>

<body class="hero-bg min-h-[100dvh] w-screen overflow-y-auto sm:overflow-hidden flex items-center justify-center text-slate-900 py-8 sm:py-0">

    <!-- Animated particles -->
    <div class="particle w-2 h-2" style="left: 10%; animation-delay: 0s;"></div>
    <div class="particle w-3 h-3" style="left: 20%; animation-delay: 2s;"></div>
    <div class="particle w-1 h-1" style="left: 30%; animation-delay: 4s;"></div>
    <div class="particle w-4 h-4" style="left: 40%; animation-delay: 6s;"></div>
    <div class="particle w-2 h-2" style="left: 50%; animation-delay: 8s;"></div>
    <div class="particle w-3 h-3" style="left: 60%; animation-delay: 10s;"></div>
    <div class="particle w-1 h-1" style="left: 70%; animation-delay: 12s;"></div>
    <div class="particle w-2 h-2" style="left: 80%; animation-delay: 14s;"></div>
    <div class="particle w-3 h-3" style="left: 90%; animation-delay: 16s;"></div>

    <div class="w-full max-w-md px-4 sm:px-0 relative z-10 flex items-center justify-center">

        <div class="pro-card w-full shadow-lg border-slate-200">
            
            <!-- Header Section -->
            <div class="text-center pt-6 pb-4 px-8 border-b border-slate-100">
                <div class="inline-flex items-center justify-center w-11 h-11 bg-blue-600 rounded-xl mb-2 shadow-sm">
                    <i class="fas fa-vote-yea text-xl text-white"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">GTvote</h1>
                <p class="text-xs text-slate-500 font-semibold tracking-wide uppercase mt-1">Password Configuration</p>
            </div>

            <!-- Form/Message Section -->
            <div class="p-8">
                <?php if (!empty($message)): ?>
                    <?php if ($message_type === 'success'): ?>
                        <div class="bg-emerald-50 text-emerald-700 text-sm border border-emerald-200 px-4 py-3 rounded-lg mb-4">
                            <div class="flex items-start">
                                <i class="fas fa-check-circle mt-0.5 mr-2"></i>
                                <span class="font-medium"><?php echo $message; ?></span>
                            </div>
                        </div>
                        <?php if ($password_updated): ?>
                            <a href="login.php" class="pro-btn w-full shadow-sm text-base py-3.5 no-underline flex items-center justify-center">
                                <i class="fas fa-sign-in-alt mr-2"></i> Access Secure Portal
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="bg-red-50 text-red-700 text-sm border border-red-200 px-4 py-3 rounded-lg flex items-center mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <span class="font-medium whitespace-break-spaces"><?php echo $message; ?></span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!$code_verified && $user): ?>
                    <form action="reset-password.php" method="POST" class="space-y-4 flex flex-col justify-center">
                        <input type="hidden" name="action" value="verify_code">
                        <div class="space-y-1">
                            <label for="otp" class="block text-xs font-bold text-slate-600 uppercase tracking-widest pl-1">SMS Reset Code</label>
                            <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="Enter the 6-digit code" required class="ent-input text-base">
                        </div>
                        <p class="text-xs text-slate-500 font-medium">
                            Confirm the code sent to your registered phone before creating a new password.
                        </p>
                        <button type="submit" class="pro-btn w-full shadow-sm text-base py-3.5">
                            <i class="fas fa-check mr-2"></i> Confirm Code
                        </button>
                    </form>
                <?php elseif ($code_verified && $user): ?>
                    <form action="reset-password.php" method="POST" class="space-y-4 flex flex-col justify-center" id="resetForm">
                        <input type="hidden" name="action" value="update_password">
                        <p class="text-xs text-emerald-700 font-semibold mb-2">
                            Code confirmed for username: <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        </p>
                        <div class="space-y-1">
                            <label for="password" class="block text-xs font-bold text-slate-600 uppercase tracking-widest pl-1">
                                New Password
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <input type="password" id="password" name="password" placeholder="Minimum 6 characters" required
                                    class="ent-input text-base pr-10" oninput="checkPasswordStrength()">
                                <i class="fas fa-lock ent-input-icon z-10"></i>
                                <button type="button" onclick="togglePassword('password', this)" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-slate-400 hover:text-slate-600 z-10 p-1">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                            
                            <!-- Strength Indicator -->
                            <div class="flex space-x-1 mt-1.5 px-0.5">
                                <div class="h-1 flex-1 rounded-full bg-slate-200" id="strength-1"></div>
                                <div class="h-1 flex-1 rounded-full bg-slate-200" id="strength-2"></div>
                                <div class="h-1 flex-1 rounded-full bg-slate-200" id="strength-3"></div>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label for="confirm_password" class="block text-xs font-bold text-slate-600 uppercase tracking-widest pl-1">
                                Confirm New Password
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat new password" required
                                    class="ent-input text-base pr-10" oninput="checkPasswordMatch()">
                                <i class="fas fa-shield-alt ent-input-icon z-10"></i>
                                <button type="button" onclick="togglePassword('confirm_password', this)" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-slate-400 hover:text-slate-600 z-10 p-1">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                            <p class="text-[10px] h-3 px-1 mt-0.5" id="match-text"></p>
                        </div>

                        <button type="submit" class="pro-btn w-full mt-2 shadow-sm text-base py-3.5">
                            <i class="fas fa-save mr-2"></i> Update Password
                        </button>
                        
                    </form>
                <?php endif; ?>
            </div>

            <!-- Footer Links -->
            <?php if (!$code_verified || $message_type === 'error'): ?>
                <div class="bg-slate-50 px-8 py-5 border-t border-slate-100 flex flex-col items-center">
                    <div class="flex items-center space-x-6">
                        <a href="forgot-password.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                            <i class="fas fa-redo flex-shrink-0 mr-1.5"></i> Request New Code
                        </a>
                        <a href="login.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                            <i class="fas fa-sign-in-alt flex-shrink-0 mr-1.5"></i> Back to Login
                        </a>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        function togglePassword(id, btn) {
            var input = document.getElementById(id);
            var iTag = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                iTag.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                iTag.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strength1 = document.getElementById('strength-1');
            const strength2 = document.getElementById('strength-2');
            const strength3 = document.getElementById('strength-3');

            // Reset classes
            strength1.className = 'h-1 flex-1 rounded-full bg-slate-200';
            strength2.className = 'h-1 flex-1 rounded-full bg-slate-200';
            strength3.className = 'h-1 flex-1 rounded-full bg-slate-200';

            if (password.length === 0) return;

            let score = 0;
            if (password.length >= 6) score++;
            if (password.length >= 8) score++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
            if (/\d/.test(password)) score++;
            if (/[^a-zA-Z\d]/.test(password)) score++;

            if (score <= 2) {
                strength1.className = 'h-1 flex-1 rounded-full strength-weak';
            } else if (score <= 3) {
                strength1.className = 'h-1 flex-1 rounded-full strength-medium';
                strength2.className = 'h-1 flex-1 rounded-full strength-medium';
            } else {
                strength1.className = 'h-1 flex-1 rounded-full strength-strong';
                strength2.className = 'h-1 flex-1 rounded-full strength-strong';
                strength3.className = 'h-1 flex-1 rounded-full strength-strong';
            }
        }

        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('match-text');

            if (confirmPassword.length === 0) {
                matchText.textContent = '';
                return;
            }

            if (password === confirmPassword) {
                matchText.textContent = '✓ Passwords match';
                matchText.className = 'text-[10px] text-emerald-600 font-bold';
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.className = 'text-[10px] text-red-500 font-bold';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('resetForm');
            if (form) {
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;

                form.addEventListener('submit', function (e) {
                    const password = document.getElementById('password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;

                    if (password !== confirmPassword) {
                        e.preventDefault();
                        return;
                    }

                    if (password.length < 6) {
                        e.preventDefault();
                        return;
                    }

                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Resetting...';
                    
                    setTimeout(() => {
                        submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                    }, 10);
                });
            }
        });
    </script>
</body>
</html>
