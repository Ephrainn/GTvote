<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - GTvote</title>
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
    <section class="bg-gradient-to-br from-green-600 to-teal-700 py-20 text-white text-center">
        <div class="container mx-auto px-4">
            <div class="w-20 h-20 bg-white/20 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-envelope-open-text text-4xl"></i>
            </div>
            <h1 class="text-4xl md:text-6xl font-black mb-4">Contact Us</h1>
            <p class="text-xl text-green-100 max-w-2xl mx-auto">Have a question or need support? We're here to help.</p>
        </div>
    </section>

    <section class="py-20">
        <div class="container mx-auto px-4 max-w-5xl">
            <div class="grid md:grid-cols-2 gap-12">

                <!-- Contact Info -->
                <div class="space-y-6">
                    <h2 class="text-2xl font-black text-gray-900">Get in Touch</h2>
                    <p class="text-gray-600 leading-relaxed">Fill out the form and our team will get back to you within 24 hours. For urgent issues please include as much detail as possible.</p>

                    <div class="space-y-4">
                        <div class="flex items-center p-5 premium-card rounded-2xl">
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mr-4 shrink-0">
                                <i class="fas fa-envelope text-blue-600 text-lg"></i>
                            </div>
                            <div>
                                <p class="font-bold text-gray-900">SMS Support</p>
                                <p class="text-gray-600 text-sm">Contact the election administrator by phone.</p>
                            </div>
                        </div>

                        <div class="flex items-center p-5 premium-card rounded-2xl">
                            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center mr-4 shrink-0">
                                <i class="fas fa-clock text-green-600 text-lg"></i>
                            </div>
                            <div>
                                <p class="font-bold text-gray-900">Response Time</p>
                                <p class="text-gray-600 text-sm">Within 24 hours on business days</p>
                            </div>
                        </div>

                        <div class="flex items-center p-5 premium-card rounded-2xl">
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center mr-4 shrink-0">
                                <i class="fas fa-life-ring text-purple-600 text-lg"></i>
                            </div>
                            <div>
                                <p class="font-bold text-gray-900">Help Center</p>
                                <a href="help-center.php" class="text-blue-600 text-sm hover:underline">Browse common questions</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="premium-card rounded-2xl p-8">
                    <?php
                    $success = false;
                    $error = '';
                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        $name    = trim($_POST['name'] ?? '');
                        $phone   = trim($_POST['phone'] ?? '');
                        $subject = trim($_POST['subject'] ?? '');
                        $message = trim($_POST['message'] ?? '');

                        if (!$name || !$phone || !$subject || !$message) {
                            $error = 'Please fill in all fields.';
                        } else {
                            $success = true;
                        }
                    }
                    ?>

                    <?php if ($success): ?>
                        <div class="text-center py-8">
                            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-check text-3xl text-green-600"></i>
                            </div>
                            <h3 class="text-2xl font-black text-gray-900 mb-2">Message Sent</h3>
                            <p class="text-gray-600 mb-6">Thanks for reaching out. We'll get back to you within 24 hours.</p>
                            <a href="contact.php" class="btn-premium text-white font-bold py-3 px-8 rounded-xl">Send Another</a>
                        </div>
                    <?php else: ?>
                        <?php if ($error): ?>
                            <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 mb-6 text-sm font-medium">
                                <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="space-y-5">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Full Name</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                    class="form-input" placeholder="Your name" required>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Phone Number</label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                    class="form-input" placeholder="233XXXXXXXXX" required>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Subject</label>
                                <select name="subject" class="form-input" required>
                                    <option value="">Select a topic</option>
                                    <option value="Technical Issue" <?php echo (($_POST['subject'] ?? '') === 'Technical Issue') ? 'selected' : ''; ?>>Technical Issue</option>
                                    <option value="Account Help" <?php echo (($_POST['subject'] ?? '') === 'Account Help') ? 'selected' : ''; ?>>Account Help</option>
                                    <option value="Election Setup" <?php echo (($_POST['subject'] ?? '') === 'Election Setup') ? 'selected' : ''; ?>>Election Setup</option>
                                    <option value="General Inquiry" <?php echo (($_POST['subject'] ?? '') === 'General Inquiry') ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="Other" <?php echo (($_POST['subject'] ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Message</label>
                                <textarea name="message" rows="5" class="form-input resize-none"
                                    placeholder="Describe your issue or question in detail..." required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            </div>
                            <button type="submit" class="w-full btn-premium text-white font-bold py-4 rounded-xl text-lg">
                                <i class="fas fa-paper-plane mr-2"></i>Send Message
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
</body>
</html>
