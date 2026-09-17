<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/bms_sms.php';

// Verify database connection
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $faculty = trim($_POST['faculty'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($username === '' || $password === '' || $confirm === '' || $faculty === '' || $year === '' || $phone === '') {
        $msg = 'Please fill in all fields, including your phone number.';
    } elseif ($password !== $confirm) {
        $msg = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $msg = 'Password must be at least 6 characters.';
    } else {
        // Check if the username already exists in the users table.
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $existing = $res->fetch_assoc();
            if ($existing['username'] === $username) {
                $msg = 'Username already exists.';
            } else {
                $msg = 'Username already exists.';
            }
            $stmt->close();
        } else {
            $stmt->close();
            // Start transaction to ensure data integrity
            $conn->begin_transaction();

            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Verify password hash was created successfully
                if (!$hash) {
                    throw new Exception('Failed to hash password');
                }

                // Check if created_at column exists and include it in the insert
                // Add faculty and year columns if they don't exist
                $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS faculty VARCHAR(100) DEFAULT NULL");
                $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS year VARCHAR(20) DEFAULT NULL");
                $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL");

                $is_approved = 0;
                $stmt2 = $conn->prepare("INSERT INTO users (username, password, faculty, year, phone, is_approved, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                if (!$stmt2) {
                    throw new Exception('Failed to prepare statement: ' . $conn->error);
                }
                $stmt2->bind_param('sssssi', $username, $hash, $faculty, $year, $phone, $is_approved);
                if ($stmt2->execute()) {
                    // Verify the user was actually inserted
                    $new_user_id = $conn->insert_id;
                    if ($new_user_id > 0) {
                        // Double-check the user exists in database
                        $verify_stmt = $conn->prepare("SELECT id, username FROM users WHERE id = ? LIMIT 1");
                        if (!$verify_stmt) {
                            throw new Exception('Failed to prepare verification statement: ' . $conn->error);
                        }
                        $verify_stmt->bind_param('i', $new_user_id);
                        $verify_stmt->execute();
                        $verify_result = $verify_stmt->get_result();

                        if ($verify_result->num_rows > 0) {
                            // Commit the transaction
                            $conn->commit();

                            // Notify admin of new pending registration
                            require_once __DIR__ . '/notification_helper.php';
                            addNotification(
                                $conn,
                                'new_user',
                                'New user registration',
                                $username . ' has registered and is awaiting approval.',
                                'admin-users.php'
                            );

                            // Registration successful and verified - hold the account for admin approval
                            $_SESSION['login_notice'] = 'Registration successful. Your account is now pending admin approval before you can vote.';

                            // Clear any potential existing session data to prevent incorrect redirects
                            unset($_SESSION['user_id']);
                            unset($_SESSION['username']);
                            unset($_SESSION['role']);
                            unset($_SESSION['is_admin']);
                            unset($_SESSION['admin_username']);

                            // Log successful registration
                            error_log("User registration successful: ID=$new_user_id, Username=$username, Role=voter, Time=" . getLocalTime('Y-m-d H:i:s'));

                            try {
                                sendBmsSms($phone, "GTvote: Your registration was received and is pending admin approval.");
                            } catch (RuntimeException $sms_exception) {
                                error_log("Registration SMS failed for user ID=$new_user_id: " . $sms_exception->getMessage());
                            }

                            $verify_stmt->close();
                            $stmt2->close();

                            // Redirect to login page so the user can see the pending approval message
                            header('Location: login.php');
                            exit();
                        } else {
                            throw new Exception('User could not be verified in database after insertion');
                        }
                    } else {
                        throw new Exception('No user ID generated after insertion');
                    }
                } else {
                    throw new Exception('Failed to execute insert statement: ' . $stmt2->error);
                }
            } catch (Exception $e) {
                // Rollback transaction on any error
                $conn->rollback();
                $msg = 'Registration failed: ' . $e->getMessage();

                // Close statements if they exist
                if (isset($stmt2)) {
                    $stmt2->close();
                }
                if (isset($verify_stmt)) {
                    $verify_stmt->close();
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
    <title>Register - GTvote</title>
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
            padding: 0.45rem 0.75rem 0.45rem 2.1rem;
            color: #0f172a;
            background-color: #f8fafc;
            transition: all 0.2s ease;
            font-size: 0.875rem;
        }
        .ent-input:focus {
            outline: none;
            border-color: var(--primary);
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 233, 0.1);
        }
        .ent-input-icon {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            transition: color 0.2s ease;
            font-size: 0.875rem;
        }
        .ent-input:focus ~ .ent-input-icon {
            color: var(--primary);
        }

        /* Password strength indicator */
        .strength-weak { background-color: #ef4444; }
        .strength-medium { background-color: #f59e0b; }
        .strength-strong { background-color: #10b981; }

        /* Mobile: keep inputs compact */
        @media (max-width: 640px) {
            .ent-input {
                padding-top: 0.4rem;
                padding-bottom: 0.4rem;
                font-size: 0.8rem !important;
            }
            .pro-btn {
                min-height: unset !important;
                padding-top: 0.5rem !important;
                padding-bottom: 0.5rem !important;
            }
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

    <div class="w-full max-w-lg px-4 sm:px-0 relative z-10 flex items-center justify-center max-h-[100dvh] overflow-y-auto">

        <!-- Core Login Card using Enterprise Design System -->
        <div class="pro-card w-full shadow-lg border-slate-200">
            
            <!-- Header Section -->
            <div class="text-center pt-4 pb-3 px-6 border-b border-slate-100 flex flex-col items-center">
                <div class="inline-flex items-center justify-center w-11 h-11 bg-blue-600 rounded-xl mb-2 shadow-sm">
                    <i class="fas fa-vote-yea text-xl text-white"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">GTvote</h1>
                <p class="text-xs text-slate-500 font-semibold tracking-wide uppercase mt-0.5">Create Account</p>
            </div>

            <!-- Form Section -->
            <div class="p-3 md:p-4">
                <form action="register.php" method="POST" class="space-y-2.5 flex flex-col justify-center" id="registrationForm">

                    <?php if ($msg): ?>
                        <?php if (strpos($msg, 'successful') !== false): ?>
                            <div class="bg-emerald-50 text-emerald-700 text-sm border border-emerald-200 px-4 py-3 rounded-lg flex items-center">
                                <i class="fas fa-check-circle mr-2"></i>
                                <span class="font-medium"><?php echo htmlspecialchars($msg); ?></span>
                            </div>
                        <?php else: ?>
                            <div class="bg-red-50 text-red-700 text-sm border border-red-200 px-4 py-3 rounded-lg flex items-center">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span class="font-medium whitespace-break-spaces"><?php echo htmlspecialchars($msg); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 keep-mobile-grid gap-2">
                        <div class="space-y-0.5">
                            <label for="reg_username" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest pl-1">
                                Username
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <input type="text" id="reg_username" name="username" placeholder="Choose a username" required
                                    class="ent-input text-sm">
                                <i class="fas fa-user ent-input-icon z-10"></i>
                            </div>
                        </div>

                        <div class="space-y-0.5">
                            <label for="reg_phone" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest pl-1">
                                Phone Number
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <input type="tel" id="reg_phone" name="phone" placeholder="233XXXXXXXXX"
                                    autocomplete="tel" required class="ent-input text-sm">
                                <i class="fas fa-mobile-alt ent-input-icon z-10"></i>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 keep-mobile-grid gap-2">
                        <div class="space-y-0.5">
                            <label for="reg_faculty" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest pl-1">
                                Programme
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <select id="reg_faculty" name="faculty" required class="ent-input text-sm appearance-none">
                                    <option value="">Select Programme</option>
                                    <option value="Computer Science">Computer Science</option>
                                    <option value="Software Engineering">Software Engineering</option>
                                    <option value="Information Technology">Information Technology</option>
                                    <option value="Cybersecurity">Cybersecurity</option>
                                    <option value="Data Science & Analytics">Data Science & Analytics</option>
                                    <option value="Artificial Intelligence">Artificial Intelligence</option>
                                    <option value="Computer Networking">Computer Networking</option>
                                    <option value="Information Systems">Information Systems</option>
                                    <option value="Web & Mobile Development">Web & Mobile Development</option>
                                    <option value="Cloud Computing">Cloud Computing</option>
                                </select>
                                <i class="fas fa-university ent-input-icon z-10"></i>
                            </div>
                        </div>

                        <div class="space-y-0.5">
                            <label for="reg_year" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest pl-1">
                                Year of Study
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <select id="reg_year" name="year" required class="ent-input text-sm appearance-none">
                                    <option value="">Select Year</option>
                                    <option value="Year 1">Year 1</option>
                                    <option value="Year 2">Year 2</option>
                                    <option value="Year 3">Year 3</option>
                                    <option value="Year 4">Year 4</option>
                                </select>
                                <i class="fas fa-graduation-cap ent-input-icon z-10"></i>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 keep-mobile-grid gap-2">
                        <div class="space-y-0.5">
                            <label for="reg_password" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest pl-1">
                                Password
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <input type="password" id="reg_password" name="password" placeholder="Min 6 characters" required
                                    class="ent-input text-sm pr-9" oninput="checkPasswordStrength()">
                                <i class="fas fa-lock ent-input-icon z-10"></i>
                                <button type="button" onclick="togglePassword('reg_password', this)" class="absolute right-2 top-1/2 transform -translate-y-1/2 text-slate-400 hover:text-slate-600 z-10 p-1">
                                    <i class="fas fa-eye text-xs"></i>
                                </button>
                            </div>
                            
                            <!-- Strength Indicator -->
                            <div class="flex space-x-1 mt-1 px-0.5">
                                <div class="h-0.5 flex-1 rounded-full bg-slate-200" id="strength-1"></div>
                                <div class="h-0.5 flex-1 rounded-full bg-slate-200" id="strength-2"></div>
                                <div class="h-0.5 flex-1 rounded-full bg-slate-200" id="strength-3"></div>
                            </div>

                        </div>

                        <div class="space-y-0.5">
                            <label for="confirm_password" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest pl-1">
                                Confirm Password
                            </label>
                            <div class="relative flex flex-col-reverse group">
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat exactly" required
                                    class="ent-input text-sm pr-9" oninput="checkPasswordMatch()">
                                <i class="fas fa-shield-alt ent-input-icon z-10"></i>
                                <button type="button" onclick="togglePassword('confirm_password', this)" class="absolute right-2 top-1/2 transform -translate-y-1/2 text-slate-400 hover:text-slate-600 z-10 p-1">
                                    <i class="fas fa-eye text-xs"></i>
                                </button>
                            </div>
                            <p class="text-[10px] h-3 px-1 mt-0.5" id="match-text"></p>
                        </div>
                    </div>

                    <button type="submit" class="pro-btn w-full mt-1 shadow-sm text-sm py-2">
                        <i class="fas fa-user-plus mr-2"></i> Register
                    </button>
                    
                </form>
            </div>

            <!-- Footer Links -->
            <div class="bg-slate-50 px-6 py-2.5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-500 font-medium">Already registered?</span>
                <div class="flex items-center space-x-4">
                    <a href="login.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                        <i class="fas fa-sign-in-alt flex-shrink-0 mr-1.5"></i> Sign In
                    </a>
                    <div class="w-px h-3 bg-slate-300"></div>
                    <a href="index.php" class="text-xs font-bold text-slate-600 hover:text-blue-600 transition-colors flex items-center">
                        <i class="fas fa-home flex-shrink-0 mr-1.5"></i> Home
                    </a>
                </div>
            </div>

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
            const password = document.getElementById('reg_password').value;
            const strength1 = document.getElementById('strength-1');
            const strength2 = document.getElementById('strength-2');
            const strength3 = document.getElementById('strength-3');

            // Reset
            strength1.className = 'h-0.5 flex-1 rounded-full bg-slate-200';
            strength2.className = 'h-0.5 flex-1 rounded-full bg-slate-200';
            strength3.className = 'h-0.5 flex-1 rounded-full bg-slate-200';

            if (password.length === 0) return;

            let score = 0;
            if (password.length >= 6) score++;
            if (password.length >= 8) score++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
            if (/\d/.test(password)) score++;
            if (/[^a-zA-Z\d]/.test(password)) score++;

            if (score <= 2) {
                strength1.className = 'h-0.5 flex-1 rounded-full strength-weak';
            } else if (score <= 3) {
                strength1.className = 'h-0.5 flex-1 rounded-full strength-medium';
                strength2.className = 'h-0.5 flex-1 rounded-full strength-medium';
            } else {
                strength1.className = 'h-0.5 flex-1 rounded-full strength-strong';
                strength2.className = 'h-0.5 flex-1 rounded-full strength-strong';
                strength3.className = 'h-0.5 flex-1 rounded-full strength-strong';
            }
        }

        function checkPasswordMatch() {
            const password = document.getElementById('reg_password').value;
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
            const form = document.getElementById('registrationForm');
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            form.addEventListener('submit', function (e) {
                const password = document.getElementById('reg_password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                const faculty = document.getElementById('reg_faculty').value;
                const year = document.getElementById('reg_year').value;

                if (!faculty || !year) {
                    e.preventDefault();
                    return;
                }

                if (password !== confirmPassword) {
                    e.preventDefault();
                    // Alert handles inline now visually
                    return;
                }

                if (password.length < 6) {
                    e.preventDefault();
                    return;
                }

                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Registering...';
                
                setTimeout(() => {
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                }, 10);

                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                }, 5000);
            });

            document.getElementById('reg_password').addEventListener('input', checkPasswordStrength);
            document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
        });
    </script>
</body>
</html>