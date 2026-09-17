<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentation - GTvote</title>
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
    <section class="bg-gradient-to-br from-indigo-600 to-purple-700 py-20 text-white text-center">
        <div class="container mx-auto px-4">
            <div class="w-20 h-20 bg-white/20 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-book-open text-4xl"></i>
            </div>
            <h1 class="text-4xl md:text-6xl font-black mb-4">Documentation</h1>
            <p class="text-xl text-indigo-100 max-w-2xl mx-auto">Everything you need to know about setting up and running elections on GTvote.</p>
        </div>
    </section>

    <div class="container mx-auto px-4 max-w-6xl py-20">
        <div class="flex flex-col md:flex-row gap-10">

            <!-- Sidebar -->
            <aside class="md:w-64 shrink-0">
                <div class="premium-card rounded-2xl p-6 sticky top-28">
                    <h3 class="font-black text-gray-900 mb-4 text-sm uppercase tracking-widest">Contents</h3>
                    <nav class="space-y-2 text-sm">
                        <a href="#getting-started" class="block text-blue-600 font-semibold hover:underline">Getting Started</a>
                        <a href="#voter-guide" class="block text-gray-600 hover:text-blue-600 font-medium">Voter Guide</a>
                        <a href="#admin-guide" class="block text-gray-600 hover:text-blue-600 font-medium">Admin Guide</a>
                        <a href="#elections" class="block text-gray-600 hover:text-blue-600 font-medium">Managing Elections</a>
                        <a href="#candidates" class="block text-gray-600 hover:text-blue-600 font-medium">Managing Candidates</a>
                        <a href="#results" class="block text-gray-600 hover:text-blue-600 font-medium">Viewing Results</a>
                    </nav>
                </div>
            </aside>

            <!-- Content -->
            <main class="flex-1 space-y-12">

                <div id="getting-started" class="premium-card rounded-2xl p-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-rocket text-blue-600"></i>
                        </div>
                        <h2 class="text-2xl font-black text-gray-900">Getting Started</h2>
                    </div>
                    <p class="text-gray-600 leading-relaxed mb-4">GTvote is a web-based voting platform. To get started you need a web server running PHP and MySQL. Import the database schema from <code class="bg-gray-100 px-2 py-0.5 rounded text-sm font-mono">Database/complete_voting_system.sql</code> and configure your database connection in <code class="bg-gray-100 px-2 py-0.5 rounded text-sm font-mono">db.php</code>.</p>
                    <ol class="list-decimal list-inside space-y-2 text-gray-600">
                        <li>Import the SQL schema into your MySQL database.</li>
                        <li>Update <code class="bg-gray-100 px-1 rounded text-sm font-mono">db.php</code> with your database credentials.</li>
                        <li>Open the site in your browser and log in as admin.</li>
                        <li>Create an election, add positions, then add candidates.</li>
                        <li>Share the registration link with voters.</li>
                    </ol>
                </div>

                <div id="voter-guide" class="premium-card rounded-2xl p-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-user text-green-600"></i>
                        </div>
                        <h2 class="text-2xl font-black text-gray-900">Voter Guide</h2>
                    </div>
                    <ul class="space-y-3 text-gray-600">
                        <li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i><span>Register at <strong>register.php</strong> with your username, phone number, and password.</span></li>
                        <li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i><span>Log in at <strong>login.php</strong> during an active election period.</span></li>
                        <li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i><span>Select one candidate per position and submit your ballot.</span></li>
                        <li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i><span>You can only vote once. Your vote cannot be changed after submission.</span></li>
                    </ul>
                </div>

                <div id="admin-guide" class="premium-card rounded-2xl p-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-user-shield text-purple-600"></i>
                        </div>
                        <h2 class="text-2xl font-black text-gray-900">Admin Guide</h2>
                    </div>
                    <p class="text-gray-600 leading-relaxed mb-4">Access the admin panel by logging in at <code class="bg-gray-100 px-2 py-0.5 rounded text-sm font-mono">login.php</code>. From the dashboard you can manage elections, candidates, users, and view results.</p>
                    <ul class="space-y-3 text-gray-600">
                        <li class="flex items-start"><i class="fas fa-cog text-purple-500 mt-1 mr-3"></i><span><strong>Dashboard</strong> — Overview of votes, voters, and election status.</span></li>
                        <li class="flex items-start"><i class="fas fa-cog text-purple-500 mt-1 mr-3"></i><span><strong>Election Management</strong> — Create, edit, and delete elections with start/end dates.</span></li>
                        <li class="flex items-start"><i class="fas fa-cog text-purple-500 mt-1 mr-3"></i><span><strong>Candidate Management</strong> — Add candidates with photos and descriptions per position.</span></li>
                        <li class="flex items-start"><i class="fas fa-cog text-purple-500 mt-1 mr-3"></i><span><strong>User Management</strong> — View registered voters and manage accounts.</span></li>
                        <li class="flex items-start"><i class="fas fa-cog text-purple-500 mt-1 mr-3"></i><span><strong>Results</strong> — View live and final results with vote counts and percentages.</span></li>
                    </ul>
                </div>

                <div id="elections" class="premium-card rounded-2xl p-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-yellow-100 rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-calendar-alt text-yellow-600"></i>
                        </div>
                        <h2 class="text-2xl font-black text-gray-900">Managing Elections</h2>
                    </div>
                    <p class="text-gray-600 leading-relaxed">Go to <strong>Election Management</strong> in the admin panel. Set a title, description, start date, and end date. An election is active when the current time falls between the start and end dates. You can have multiple elections but only one active at a time is recommended.</p>
                </div>

                <div id="candidates" class="premium-card rounded-2xl p-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-users text-orange-600"></i>
                        </div>
                        <h2 class="text-2xl font-black text-gray-900">Managing Candidates</h2>
                    </div>
                    <p class="text-gray-600 leading-relaxed">In <strong>Candidate Management</strong>, select a position and add candidates with their name, a short bio, and an optional photo. Photos are stored in the <code class="bg-gray-100 px-1 rounded text-sm font-mono">uploads/</code> folder. Supported formats: JPG, PNG.</p>
                </div>

                <div id="results" class="premium-card rounded-2xl p-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-rose-100 rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-chart-bar text-rose-600"></i>
                        </div>
                        <h2 class="text-2xl font-black text-gray-900">Viewing Results</h2>
                    </div>
                    <p class="text-gray-600 leading-relaxed">Results are available at <code class="bg-gray-100 px-1 rounded text-sm font-mono">results.php</code> and update in real-time every 30 seconds. The admin panel also has a dedicated results view with export options.</p>
                </div>

            </main>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
