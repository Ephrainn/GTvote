<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/bms_sms.php';

$message = '';
$message_type = '';
$reset_requested = false;
$redirect_to_reset = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');

    if ($identity === '') {
        $message = 'Please enter your username or phone number.';
        $message_type = 'error';
    } else {
        $normalized_identity = normalizePhoneNumber($identity);
        $found    = null;
        $acct_type = null; // 'user' or 'admin'

        // --- 1. Check users table ---
        $stmt = $conn->prepare("SELECT id, username, phone FROM users WHERE username = ? OR phone = ? LIMIT 1");
        $stmt->bind_param('ss', $identity, $identity);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows === 1) {
            $found     = $res->fetch_assoc();
            $acct_type = 'user';
        }
        $stmt->close();

        // Normalized phone fallback for users
        if (!$found && $normalized_identity !== '') {
            $phone_query = $conn->query("SELECT id, username, phone FROM users WHERE phone IS NOT NULL AND phone != ''");
            if ($phone_query) {
                while ($row = $phone_query->fetch_assoc()) {
                    if (normalizePhoneNumber($row['phone']) === $normalized_identity) {
                        $found     = $row;
                        $acct_type = 'user';
                        break;
                    }
                }
            }
        }

        // --- 2. If not a user, check admins table ---
        if (!$found) {
            $stmt = $conn->prepare("SELECT id, username, phone FROM admins WHERE (username = ? OR phone = ?) AND is_active = 1 LIMIT 1");
            $stmt->bind_param('ss', $identity, $identity);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows === 1) {
                $found     = $res->fetch_assoc();
                $acct_type = 'admin';
            }
            $stmt->close();

            // Normalized phone fallback for admins
            if (!$found && $normalized_identity !== '') {
                $phone_query = $conn->query("SELECT id, username, phone FROM admins WHERE phone IS NOT NULL AND phone != '' AND is_active = 1");
                if ($phone_query) {
                    while ($row = $phone_query->fetch_assoc()) {
                        if (normalizePhoneNumber($row['phone']) === $normalized_identity) {
                            $found     = $row;
                            $acct_type = 'admin';
                            break;
                        }
                    }
                }
            }
        }

        // --- 3. Process the found account ---
        if ($found) {
            if (empty($found['phone'])) {
                $message = "The account '<strong>" . htmlspecialchars($found['username']) . "</strong>' does not have a recovery phone number registered. Please contact the system administrator.";
                $message_type = 'error';
            } else {
                $otp        = (string) random_int(100000, 999999);
                $token_hash = hash('sha256', $otp);
                $expiry     = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $table      = ($acct_type === 'admin') ? 'admins' : 'users';
                $update_stmt = $conn->prepare("UPDATE {$table} SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
                $update_stmt->bind_param('ssi', $token_hash, $expiry, $found['id']);

                if ($update_stmt->execute()) {
                    $_SESSION['password_reset_user_id'] = (int) $found['id'];
                    $_SESSION['password_reset_type']    = $acct_type;
                    unset($_SESSION['password_reset_verified']);

                    try {
                        sendBmsSms($found['phone'], "GTvote password reset code: {$otp}. It expires in 10 minutes.");
                        $message          = 'A password reset code was sent by SMS. Enter it on the next page.';
                        $message_type     = 'success';
                        $reset_requested  = true;
                        $redirect_to_reset = true;
                    } catch (RuntimeException $sms_exception) {
                        error_log('Password reset SMS failed for ' . $acct_type . ' ID=' . $found['id'] . ': ' . $sms_exception->getMessage());
                        $message      = 'We could not send the reset SMS right now. Please try again later.';
                        $message_type = 'error';
                    }
                } else {
                    $message      = 'An error occurred while generating the reset token. Please try again.';
                    $message_type = 'error';
                }
                $update_stmt->close();
            }
        } else {
            // Vague to prevent enumeration
            $message      = 'A password reset code has been sent if the account has a registered phone number.';
            $message_type = 'success';
        }

        if ($redirect_to_reset) {
            header('Location: reset-password.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Forgot Password - GTvote Enterprise</title>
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
            <div class="text-center pt-8 pb-4 px-8 border-b border-slate-100">
                <div class="inline-flex items-center justify-center w-14 h-14 bg-blue-600 rounded-xl mb-4 shadow-sm">
                    <i class="fas fa-key text-2xl text-white"></i>
                </div>
                <h1 class="text-2xl font-bold tracking-tight mb-1 text-slate-900">Reset Password</h1>
                <p class="text-xs text-slate-500 font-semibold tracking-wide uppercase">Identity Recovery</p>
            </div>

            <!-- Form Section -->
            <div class="p-8">
                <form action="forgot-password.php" method="POST" class="space-y-5 flex flex-col justify-center">

                    <?php if (!empty($message)): ?>
                        <?php if ($message_type === 'success'): ?>
                            <div class="bg-emerald-50 text-emerald-700 text-sm border border-emerald-200 px-4 py-3 rounded-lg">
                                <div class="flex items-start">
                                    <i class="fas fa-check-circle mt-0.5 mr-2"></i>
                                    <span class="font-medium"><?php echo $message; ?></span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="bg-red-50 text-red-700 text-sm border border-red-200 px-4 py-3 rounded-lg flex items-center">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span class="font-medium whitespace-break-spaces"><?php echo $message; ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($reset_requested): ?>
                        <a href="reset-password.php" class="block text-center pro-btn w-full mt-2 shadow-sm text-base py-3.5 no-underline">
                            <i class="fas fa-key mr-2"></i> Enter Reset Code
                        </a>
                    <?php endif; ?>

                    <div class="space-y-1">
                        <label for="identity" class="block text-xs font-bold text-slate-600 uppercase tracking-widest pl-1">
                            Username or Phone Number
                        </label>
                        <div class="relative flex flex-col-reverse group">
                            <input type="text" id="identity" name="identity" placeholder="Enter your username or phone number" required
                                class="ent-input text-base">
                            <i class="fas fa-user ent-input-icon z-10"></i>
                        </div>
                        <p class="text-[10px] text-slate-400 pl-1 mt-1">Enter the number as registered, for example 024XXXXXXX or 23324XXXXXXX.</p>
                    </div>

                    <button type="submit" class="pro-btn w-full mt-2 shadow-sm text-base py-3.5">
                        <i class="fas fa-mobile-alt mr-2"></i> Send SMS Code
                    </button>
                    
                </form>
            </div>

            <!-- Footer Links -->
            <div class="bg-slate-50 px-8 py-5 border-t border-slate-100 flex flex-col items-center">
                <div class="flex items-center space-x-6">
                    <a href="login.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                        <i class="fas fa-arrow-left flex-shrink-0 mr-1.5"></i> Back to Login
                    </a>
                    <a href="index.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                        <i class="fas fa-home flex-shrink-0 mr-1.5"></i> Back to Home
                    </a>
                </div>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('form');
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            form.addEventListener('submit', function () {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Initializing...';
                
                setTimeout(() => {
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                }, 10);
            });
        });
    </script>
</body>
</html>
