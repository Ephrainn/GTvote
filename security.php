<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="flex flex-col min-h-screen bg-gray-50">

    <!-- Navbar -->
    <nav class="glass-nav shadow-xl sticky top-0 z-50">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl flex items-center justify-center mr-3 shadow-xl">
                        <i class="fas fa-vote-yea text-white text-xl"></i>
                    </div>
                    <a href="index.php" class="gradient-text font-black text-3xl tracking-tight">GTvote</a>
                </div>
                <div class="hidden md:flex md:items-center md:space-x-8">
                    <a href="index.php" class="text-gray-600 hover:text-blue-600 transition duration-200 font-semibold">Home</a>
                    <a href="register.php" class="text-gray-600 hover:text-blue-600 transition duration-200 font-semibold px-4">Register</a>
                    <a href="login.php" class="btn-premium text-white font-bold py-2.5 px-8 rounded-xl shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <section class="bg-gradient-to-br from-gray-900 to-slate-800 py-20 text-white text-center">
        <div class="container mx-auto px-4">
            <div class="w-20 h-20 bg-white/10 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-shield-alt text-4xl text-blue-400"></i>
            </div>
            <h1 class="text-4xl md:text-6xl font-black mb-4">Security</h1>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">How GTvote protects your elections and voter data.</p>
        </div>
    </section>

    <section class="py-20">
        <div class="container mx-auto px-4 max-w-4xl space-y-8">

            <!-- Overview -->
            <div class="premium-card rounded-2xl p-8">
                <div class="flex items-center mb-6">
                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mr-4">
                        <i class="fas fa-lock text-blue-600 text-xl"></i>
                    </div>
                    <h2 class="text-2xl font-black text-gray-900">Our Security Commitment</h2>
                </div>
                <p class="text-gray-600 leading-relaxed">GTvote is built with security as a core principle. We implement multiple layers of protection to ensure that every election is fair, tamper-proof, and that voter data remains private.</p>
            </div>

            <!-- Security Features Grid -->
            <div class="grid md:grid-cols-2 gap-6">

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-user-check text-green-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">Voter Authentication</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">Every voter must register and authenticate before accessing the ballot. Sessions are managed securely and expire automatically after inactivity.</p>
                </div>

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-vote-yea text-blue-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">One Vote Per Voter</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">The system enforces a strict one-vote-per-voter rule at the database level. Duplicate votes are rejected regardless of how the request is made.</p>
                </div>

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-eye-slash text-purple-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">Vote Anonymity</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">Votes are stored without any direct link to the voter's identity. The system records that a voter has voted, but not which candidate they chose.</p>
                </div>

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-key text-yellow-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">Password Security</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">All passwords are hashed using PHP's <code class="bg-gray-100 px-1 rounded text-xs font-mono">password_hash()</code> with bcrypt. Plain-text passwords are never stored.</p>
                </div>

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-shield-virus text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">SQL Injection Prevention</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">All database queries use prepared statements with bound parameters, preventing SQL injection attacks across the entire application.</p>
                </div>

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-teal-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-code text-teal-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">XSS Protection</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">All user-supplied data is sanitized with <code class="bg-gray-100 px-1 rounded text-xs font-mono">htmlspecialchars()</code> before being rendered in the browser, preventing cross-site scripting attacks.</p>
                </div>

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-user-lock text-indigo-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">Admin Access Control</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">The admin panel is protected by a separate authentication system. All admin pages verify session credentials on every request.</p>
                </div>

                <div class="premium-card rounded-2xl p-6">
                    <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-sign-out-alt text-orange-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-2">Session Management</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">Sessions are invalidated on logout and the system supports forced logout for all active sessions when needed by an administrator.</p>
                </div>
            </div>

            <!-- Responsible Disclosure -->
            <div class="bg-gray-900 rounded-2xl p-8 text-white">
                <div class="flex items-center mb-4">
                    <i class="fas fa-bug text-yellow-400 text-2xl mr-4"></i>
                    <h2 class="text-2xl font-black">Responsible Disclosure</h2>
                </div>
                <p class="text-gray-300 leading-relaxed mb-6">If you discover a security vulnerability in GTvote, please report it responsibly. Do not exploit the vulnerability or disclose it publicly before we have had a chance to address it.</p>
                <a href="contact.php" class="inline-flex items-center bg-white/10 hover:bg-white/20 text-white font-bold py-3 px-6 rounded-xl transition-all border border-white/20">
                    <i class="fas fa-envelope mr-2"></i>Report a Vulnerability
                </a>
            </div>

        </div>
    </section>

    <?php include 'footer.php'; ?>
</body>
</html>
