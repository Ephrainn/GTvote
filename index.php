<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GTvote - Secure Online Voting Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Page-specific overrides or specialized animations */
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

            10% {
                opacity: 1;
            }

            90% {
                opacity: 1;
            }

            100% {
                transform: translateY(-100vh) rotate(360deg);
                opacity: 0;
            }
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body class="flex flex-col min-h-screen">
    <!-- Modern Navbar -->
    <nav class="glass-nav shadow-xl sticky top-0 z-50">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo/Brand -->
                <div class="flex items-center">
                    <div
                        class="w-12 h-12 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl flex items-center justify-center mr-3 shadow-xl">
                        <i class="fas fa-vote-yea text-white text-xl"></i>
                    </div>
                    <a href="index.php" class="gradient-text font-black text-3xl tracking-tight">GTvote</a>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex md:items-center md:space-x-8">
                    <a href="index.php"
                        class="text-gray-600 hover:text-blue-600 transition duration-200 font-semibold">Home</a>
                    <a href="register.php"
                        class="text-gray-600 hover:text-blue-600 transition duration-200 font-semibold px-4">Register</a>
                    <a href="login.php" class="btn-premium text-white font-bold py-2.5 px-8 rounded-xl shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden">
                    <button id="mobile-menu-button"
                        class="text-gray-700 hover:text-yellow-600 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-yellow-500 rounded-md p-2">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="md:hidden hidden bg-white/95 backdrop-blur-lg border-t border-gray-200">
            <div class="px-4 pt-2 pb-3 space-y-1">
                <a href="index.php"
                    class="block rounded-xl px-4 py-3 text-gray-700 hover:bg-yellow-50 hover:text-yellow-600 font-semibold">Home</a>
                <a href="register.php"
                    class="block rounded-xl px-4 py-3 text-gray-700 hover:bg-yellow-50 hover:text-yellow-600 font-semibold">Register</a>
                <a href="login.php"
                    class="block w-full text-center mt-4 bg-blue-600 text-white font-bold py-3 rounded-xl shadow-md">
                    Login
                </a>
            </div>
        </div>
    </nav>

    <!-- Migration Notice -->
    <?php
    // Check if migration is needed
    require_once 'db.php';
    $needs_migration = false;
    try {
        $check_positions = $conn->query("SHOW TABLES LIKE 'positions'");
        if (!$check_positions || $check_positions->num_rows == 0) {
            $needs_migration = true;
        }
    } catch (Exception $e) {
        $needs_migration = true;
    }

    if ($needs_migration):
        ?>
        <div class="bg-indigo-600 text-white py-4 shadow-inner">
            <div class="container mx-auto px-4 text-center">
                <div class="flex items-center justify-center">
                    <i class="fas fa-sparkles mr-3 text-xl animate-pulse text-blue-200"></i>
                    <div>
                        <span class="font-bold">System Upgrade:</span> Multi-position voting is now live!
                        <a href="migrate_to_multi_position.php"
                            class="ml-2 font-bold bg-white/20 px-3 py-1 rounded-full hover:bg-white/30 transition-all">
                            Upgrade <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    endif; ?>

    <!-- Hero Section -->
    <header class="hero-bg py-20 md:py-32 flex-grow flex items-center relative overflow-hidden">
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

        <div class="container mx-auto px-4 text-center relative z-10">
            <div class="fade-in">
                <div
                    class="inline-flex items-center px-6 py-3 bg-white/10 backdrop-blur-lg rounded-full text-white mb-8 border border-white/20">
                    <i class="fas fa-shield-alt mr-2 pulse-slow"></i>
                    <span class="text-sm font-medium">Trusted by thousands of organizations</span>
                </div>

                <h1 class="text-5xl md:text-7xl lg:text-8xl font-black text-white leading-tight mb-8">
                    The Future of
                    <span
                        class="block bg-gradient-to-r from-blue-400 via-indigo-400 to-purple-400 bg-clip-text text-transparent">
                        Modern Democracy
                    </span>
                </h1>

                <p class="text-xl md:text-2xl text-gray-300 mb-12 max-w-3xl mx-auto leading-relaxed">
                    Empower your community with our cutting-edge, secure, and transparent online voting platform.
                    From student elections to corporate governance, every vote matters.
                </p>

                <div class="flex flex-col sm:flex-row justify-center gap-6">
                    <div class="flex flex-col sm:flex-row justify-center gap-6">
                        <a href="register.php"
                            class="btn-premium text-white font-bold py-5 px-12 rounded-2xl shadow-2xl text-xl">
                            <i class="fas fa-rocket mr-3"></i>Start Voting Today
                        </a>
                        <a href="login.php"
                            class="px-12 py-5 rounded-2xl border-2 border-white/30 text-white font-bold text-xl hover:bg-white/10 transition-all backdrop-blur-md">
                            <i class="fas fa-sign-in-alt mr-3"></i>Sign In
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Features Section -->
    <section class="py-20 md:py-32 bg-gradient-to-br from-gray-50 to-white relative">
        <div class="container mx-auto px-4">
            <div class="text-center max-w-3xl mx-auto mb-20 fade-in">
                <span class="text-yellow-500 font-bold tracking-widest uppercase text-sm mb-4 block">Capabilities</span>
                <h2 class="text-4xl md:text-5xl font-black text-gray-900 mb-6 tracking-tight">Everything you need to run
                    a flawless election</h2>
                <p class="text-xl text-gray-600 font-medium">Designed for simplicity, built for security.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <!-- Feature 1 -->
                <div class="premium-card p-10 rounded-3xl animate-fade-in" style="animation-delay: 100ms;">
                    <div
                        class="w-16 h-16 rounded-2xl bg-blue-50 flex items-center justify-center mb-8 border border-blue-100">
                        <i class="fas fa-shield-alt text-2xl text-blue-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Secure Registration</h3>
                    <p class="text-gray-600 font-medium leading-relaxed">Voters can easily register and log in with
                        their credentials. Our system ensures every user is authenticated for a fair and secure voting
                        process.</p>
                </div>

                <!-- Feature 2 -->
                <div class="feature-card p-10 rounded-3xl fade-in" style="transition-delay: 200ms;">
                    <div
                        class="w-16 h-16 rounded-2xl bg-yellow-50 flex items-center justify-center mb-8 border border-yellow-100">
                        <i class="fas fa-bolt text-2xl text-yellow-500"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Real-time Counting</h3>
                    <p class="text-gray-600 font-medium leading-relaxed">Experience zero-delay tracking with our instant
                        aggregation engine.</p>
                </div>

                <!-- Feature 3 -->
                <div class="feature-card p-8 rounded-3xl shadow-xl text-center border border-gray-100 fade-in">
                    <div
                        class="w-20 h-20 bg-gradient-to-r from-purple-500 to-purple-600 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <i class="fas fa-chart-line text-3xl text-white"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-4">Live Results</h3>
                    <p class="text-gray-600 leading-relaxed">
                        View live election results as votes come in. Our dynamic charts and tables
                        provide instant insights into the voting process and candidate standings.
                    </p>
                </div>
            </div>

            <!-- Additional Features Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mt-20 fade-in">
                <div class="text-center p-6">
                    <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-clock text-green-600 text-xl"></i>
                    </div>
                    <h4 class="font-bold text-gray-900 mb-2">24/7 Support</h4>
                    <p class="text-sm text-gray-600">Round-the-clock assistance</p>
                </div>

                <div class="text-center p-6">
                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <h4 class="font-bold text-gray-900 mb-2">Multi-Position</h4>
                    <p class="text-sm text-gray-600">Complex election support</p>
                </div>

                <div class="text-center p-6">
                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-download text-purple-600 text-xl"></i>
                    </div>
                    <h4 class="font-bold text-gray-900 mb-2">Export Results</h4>
                    <p class="text-sm text-gray-600">PDF and Excel reports</p>
                </div>

                <div class="text-center p-6">
                    <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-globe text-orange-600 text-xl"></i>
                    </div>
                    <h4 class="font-bold text-gray-900 mb-2">Global Access</h4>
                    <p class="text-sm text-gray-600">Vote from anywhere</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Call-to-Action Section -->
    <section class="bg-gray-900 py-24 md:py-36 relative overflow-hidden">
        <!-- Background decoration -->
        <div class="absolute inset-0 bg-gradient-to-br from-blue-600/20 via-transparent to-purple-600/20"></div>
        <div class="absolute top-0 left-0 w-full h-full">
            <div class="absolute top-10 left-10 w-20 h-20 bg-white/10 rounded-full"></div>
            <div class="absolute top-32 right-20 w-16 h-16 bg-white/5 rounded-full"></div>
            <div class="absolute bottom-20 left-1/4 w-24 h-24 bg-white/5 rounded-full"></div>
            <div class="absolute bottom-10 right-10 w-12 h-12 bg-white/10 rounded-full"></div>
        </div>

        <div class="container mx-auto px-4 text-center relative z-10">
            <div class="fade-in">
                <div
                    class="inline-flex items-center px-6 py-3 bg-white/20 backdrop-blur-lg rounded-full text-white mb-8 border border-white/30">
                    <i class="fas fa-rocket mr-2"></i>
                    <span class="text-sm font-medium">Join thousands of organizations</span>
                </div>

                <h2 class="text-4xl md:text-6xl font-black text-white mb-6 leading-tight">
                    Ready to Transform
                    <span class="block">Your Elections?</span>
                </h2>

                <p class="text-xl md:text-2xl text-green-100 mb-12 max-w-3xl mx-auto leading-relaxed">
                    Join thousands of organizations worldwide who trust GTvote for their democratic processes.
                    Start your first election in minutes, not hours.
                </p>

                <div class="flex flex-col sm:flex-row justify-center gap-6 mb-16">
                    <a href="register.php"
                        class="bg-blue-600 text-white font-bold py-4 px-10 rounded-2xl shadow-2xl hover:bg-blue-700 transition-all duration-300 transform hover:scale-105 text-xl">
                        <i class="fas fa-user-plus mr-3"></i>Create Account
                    </a>
                    <a href="login.php"
                        class="bg-white/10 backdrop-blur-lg text-white font-bold py-4 px-10 rounded-2xl border-2 border-white/20 hover:bg-white/20 transition-all duration-300 transform hover:scale-105 text-xl">
                        <i class="fas fa-sign-in-alt mr-3"></i>Sign In
                    </a>
                </div>

                <!-- Trust indicators -->
                <div class="flex flex-wrap justify-center items-center gap-8 opacity-70">
                    <div class="flex items-center text-white/80">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span class="text-sm">No Credit Card Required</span>
                    </div>
                    <div class="flex items-center text-white/80">
                        <i class="fas fa-shield-alt mr-2"></i>
                        <span class="text-sm">Enterprise Security</span>
                    </div>
                    <div class="flex items-center text-white/80">
                        <i class="fas fa-headset mr-2"></i>
                        <span class="text-sm">24/7 Support</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>

    <script>
        // Mobile menu toggle
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');

        mobileMenuButton.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });

        // Scroll animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);

        // Observe all fade-in elements
        document.querySelectorAll('.fade-in').forEach(el => {
            observer.observe(el);
        });

        // Counter animation
        function animateCounter(element, target, duration = 2000) {
            let start = 0;
            const increment = target / (duration / 16);

            const timer = setInterval(() => {
                start += increment;
                if (start >= target) {
                    element.textContent = target.toLocaleString();
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(start).toLocaleString();
                }
            }, 16);
        }

        // Start counter animations when hero section is visible
        const heroObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    document.querySelectorAll('.counter').forEach(counter => {
                        const target = parseInt(counter.getAttribute('data-target'));
                        animateCounter(counter, target);
                    });
                    heroObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        const heroSection = document.querySelector('.hero-bg');
        if (heroSection) {
            heroObserver.observe(heroSection);
        }

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add parallax effect to hero particles
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const particles = document.querySelectorAll('.particle');

            particles.forEach((particle, index) => {
                const speed = 0.5 + (index * 0.1);
                particle.style.transform = `translateY(${scrolled * speed}px)`;
            });
        });
    </script>
</body>

</html>