<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center - GTvote</title>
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
    <section class="bg-gradient-to-br from-blue-600 to-indigo-700 py-20 text-white text-center">
        <div class="container mx-auto px-4">
            <div class="w-20 h-20 bg-white/20 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-life-ring text-4xl"></i>
            </div>
            <h1 class="text-4xl md:text-6xl font-black mb-4">Help Center</h1>
            <p class="text-xl text-blue-100 max-w-2xl mx-auto">Find answers to common questions about using GTvote.</p>
        </div>
    </section>

    <!-- FAQ -->
    <section class="py-20">
        <div class="container mx-auto px-4 max-w-4xl">

            <h2 class="text-2xl font-black text-gray-900 mb-8">Frequently Asked Questions</h2>

            <div class="space-y-4">
                <?php
                $faqs = [
                    ["How do I register to vote?", "Click the Register button on the homepage and fill in your details. Once registered, you can log in and cast your vote during an active election."],
                    ["Can I change my vote after submitting?", "No. Once a vote is submitted it is final. Please review your selection carefully before confirming."],
                    ["How do I know my vote was counted?", "After voting you will see a confirmation screen. Your vote is recorded immediately in our secure database."],
                    ["What if I forget my password?", "Contact your election administrator to have your password reset. A self-service reset feature is coming soon."],
                    ["When are results available?", "Results are available on the Results page. Live results update in real-time as votes are cast."],
                    ["Is my vote anonymous?", "Yes. Your identity is never linked to your specific vote choice. The system only records that you have voted."],
                    ["What browsers are supported?", "GTvote works on all modern browsers including Chrome, Firefox, Safari, and Edge."],
                    ["Who do I contact if I have a problem?", "Visit our Contact Us page and submit a message. Our team typically responds within 24 hours."],
                ];
                foreach ($faqs as $i => $faq): ?>
                <div class="premium-card rounded-2xl overflow-hidden">
                    <button onclick="toggleFaq(<?php echo $i; ?>)" class="w-full flex items-center justify-between p-6 text-left">
                        <span class="font-bold text-gray-900 text-lg"><?php echo $faq[0]; ?></span>
                        <i id="icon-<?php echo $i; ?>" class="fas fa-chevron-down text-blue-600 transition-transform duration-300"></i>
                    </button>
                    <div id="faq-<?php echo $i; ?>" class="hidden px-6 pb-6">
                        <p class="text-gray-600 leading-relaxed"><?php echo $faq[1]; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Still need help -->
            <div class="mt-16 bg-blue-50 border border-blue-100 rounded-2xl p-10 text-center">
                <i class="fas fa-headset text-4xl text-blue-600 mb-4"></i>
                <h3 class="text-2xl font-black text-gray-900 mb-2">Still need help?</h3>
                <p class="text-gray-600 mb-6">Our support team is ready to assist you.</p>
                <a href="contact.php" class="btn-premium text-white font-bold py-3 px-8 rounded-xl">
                    <i class="fas fa-envelope mr-2"></i>Contact Us
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'footer.php'; ?>

    <script>
        function toggleFaq(id) {
            const content = document.getElementById('faq-' + id);
            const icon = document.getElementById('icon-' + id);
            content.classList.toggle('hidden');
            icon.style.transform = content.classList.contains('hidden') ? 'rotate(0deg)' : 'rotate(180deg)';
        }
    </script>
</body>
</html>
