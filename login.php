<?php
session_start();
require_once 'db.php';

$login_error = '';
$login_notice = '';

if (isset($_SESSION['login_notice'])) {
    $login_notice = $_SESSION['login_notice'];
    unset($_SESSION['login_notice']);
}

// Pick up admin reset success notice
if (isset($_SESSION['admin_login_notice'])) {
    $login_notice = $_SESSION['admin_login_notice'];
    unset($_SESSION['admin_login_notice']);
}

// Check for error messages from redirects
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'admin_access_required') {
        $login_error = 'Admin access required. Please login with admin credentials.';
    } elseif ($_GET['error'] === 'account_pending_approval') {
        $login_error = 'Your account is pending admin approval. Please wait for an administrator to approve your account before voting.';
    } else {
        $login_error = 'Access denied: ' . htmlspecialchars($_GET['error']);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['voter_id']);
    $password = $_POST['password'];

    // Check for admin credentials using admin_auth.php
    require_once 'admin_auth.php';
    if (loginAdmin($username, $password)) {
        $_SESSION['user_id'] = 0; // Special admin user ID
        $_SESSION['username'] = $_SESSION['admin_username'];
        $_SESSION['role'] = 'admin';

        error_log("Admin login successful for: {$_SESSION['admin_username']}");
        header('Location: admin-dashboard.php');
        exit();
    }

    // Check regular users in database
    $sql = "SELECT * FROM users WHERE BINARY username = BINARY ? AND role != 'admin' LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $is_approved = isset($user['is_approved']) ? (int) $user['is_approved'] : 1;

            if ($user['role'] !== 'admin' && $is_approved !== 1) {
                $login_error = 'Your account is pending admin approval. Please wait for an administrator to approve your account before voting.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Debug: Log successful login
                error_log("Login successful for user: {$user['username']}, role: {$user['role']}");

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    // Set admin session variables for database admin users
                    $_SESSION['is_admin'] = true;
                    $_SESSION['admin_username'] = $user['username'];
                    header('Location: admin-dashboard.php');
                } else {
                    header('Location: vote.php');
                }
                exit();
            }
        } else {
            $login_error = 'Invalid password.';
        }
    } else {
        $login_error = 'Invalid credentials. Please check your username and password.';
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    
    <!-- Enterprise Tailoring: Strict No-Scroll -->
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        /* Form Inputs */
        .ent-input {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.65rem 1rem 0.65rem 2.5rem;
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
        /* Home Page Background Matching */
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

<body class="hero-bg h-[100dvh] w-screen overflow-hidden flex items-center justify-center text-slate-900">

    <!-- Animated particles matching home page -->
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

        <!-- Core Login Card using Enterprise Design System -->
        <div class="pro-card w-full shadow-lg border-slate-200">
            
            <!-- Header Section -->
            <div class="text-center pt-5 pb-3 px-8 border-b border-slate-100">
                <div class="inline-flex items-center justify-center w-11 h-11 bg-blue-600 rounded-xl mb-3 shadow-sm">
                    <i class="fas fa-vote-yea text-xl text-white"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">GTvote</h1>
            </div>

            <!-- Form Section -->
            <div class="p-6">
                <form action="login.php" method="POST" class="space-y-4 flex flex-col justify-center">

                    <?php if (!empty($login_notice)): ?>
                        <div class="bg-emerald-50 text-emerald-700 text-sm border border-emerald-200 px-4 py-3 rounded-lg flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span class="font-medium whitespace-break-spaces"><?php echo htmlspecialchars($login_notice); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($login_error)): ?>
                        <div class="bg-red-50 text-red-700 text-sm border border-red-200 px-4 py-3 rounded-lg flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <span class="font-medium whitespace-break-spaces"><?php echo htmlspecialchars($login_error); ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-1">
                        <label for="voter_id" class="block text-xs font-bold text-slate-600 uppercase tracking-widest pl-1">
                            Username
                        </label>
                        <div class="relative flex flex-col-reverse group">
                            <input type="text" id="voter_id" name="voter_id" placeholder="Enter credentials" required
                                class="ent-input text-base">
                            <i class="fas fa-user ent-input-icon z-10"></i>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="password" class="block text-xs font-bold text-slate-600 uppercase tracking-widest pl-1">
                            Password
                        </label>
                        <div class="relative flex flex-col-reverse group">
                            <input type="password" id="password" name="password" placeholder="Enter secure password" required
                                class="ent-input text-base pr-10">
                            <i class="fas fa-lock ent-input-icon z-10"></i>
                            <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-slate-400 hover:text-slate-600 z-10 p-1">
                                <i id="toggleIcon" class="fas fa-eye text-sm"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="pro-btn w-full mt-1 shadow-sm text-base py-3">
                        <i class="fas fa-sign-in-alt mr-2"></i> Login
                    </button>
                    
                </form>
            </div>

            <!-- Footer Links -->
            <div class="bg-slate-50 px-8 py-4 border-t border-slate-100 flex flex-col items-center">
                <div class="flex items-center space-x-6">
                    <a href="register.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                        <i class="fas fa-id-card flex-shrink-0 mr-1.5"></i> Register
                    </a>
                    <a href="forgot-password.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                        <i class="fas fa-key flex-shrink-0 mr-1.5"></i> Forgot Password?
                    </a>
                    <a href="index.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                        <i class="fas fa-home flex-shrink-0 mr-1.5"></i> Home
                    </a>
                </div>
            </div>

        </div>
    </div>

    <script>
        function togglePassword() {
            var pwd = document.getElementById('password');
            var icon = document.getElementById('toggleIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('form');
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            form.addEventListener('submit', function () {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Authenticating...';
                
                // Allow form submission while showing state
                setTimeout(() => {
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                }, 10);
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                }, 5000);
            });
        });
    </script>
</body>
</html>