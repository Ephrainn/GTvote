<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - Voting System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-xl shadow-2xl overflow-hidden">
        <!-- Header -->
        <div class="bg-red-600 p-6 text-white text-center">
            <i class="fas fa-ban text-4xl mb-3"></i>
            <h1 class="text-2xl font-bold">Access Denied</h1>
        </div>
        
        <!-- Content -->
        <div class="p-8 text-center">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Restricted Area</h2>
            <p class="text-gray-600 mb-6">
                You don't have permission to access this page. This area is restricted to administrators only.
            </p>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <p class="text-blue-800 text-sm">
                    <i class="fas fa-info-circle mr-2"></i>
                    If you're a voter looking for election results, please note that results will be announced by the administrators after the voting period ends.
                </p>
            </div>
            
            <div class="space-y-3">
                <a href="index.php" class="block w-full bg-green-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-green-700 transition duration-300">
                    <i class="fas fa-home mr-2"></i> Return to Home
                </a>
                <a href="login.php" class="block w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition duration-300">
                    <i class="fas fa-sign-in-alt mr-2"></i> Login as Different User
                </a>
            </div>
        </div>
    </div>
</body>
</html>
