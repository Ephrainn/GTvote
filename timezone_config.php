<?php
require_once 'admin_auth.php';
checkAdminAuth();

$message = '';
$current_timezone = 'UTC'; // Default

// Read current timezone from db.php
$db_content = file_get_contents('db.php');
if (preg_match('/\$local_timezone = \'([^\']+)\';/', $db_content, $matches)) {
    $current_timezone = $matches[1];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['timezone'])) {
    $new_timezone = $_POST['timezone'];
    
    // Validate timezone
    if (in_array($new_timezone, timezone_identifiers_list())) {
        // Update db.php with new timezone
        $updated_content = preg_replace(
            '/\$local_timezone = \'[^\']+\';/',
            "\$local_timezone = '$new_timezone';",
            $db_content
        );
        
        if (file_put_contents('db.php', $updated_content)) {
            $message = "Timezone updated successfully to $new_timezone";
            $current_timezone = $new_timezone;
        } else {
            $message = "Error: Could not update timezone configuration";
        }
    } else {
        $message = "Error: Invalid timezone selected";
    }
}

// Common timezones
$common_timezones = [
    'UTC' => 'UTC (Coordinated Universal Time)',
    'America/New_York' => 'Eastern Time (US & Canada)',
    'America/Chicago' => 'Central Time (US & Canada)',
    'America/Denver' => 'Mountain Time (US & Canada)',
    'America/Los_Angeles' => 'Pacific Time (US & Canada)',
    'Europe/London' => 'London (GMT/BST)',
    'Europe/Paris' => 'Paris (CET/CEST)',
    'Europe/Berlin' => 'Berlin (CET/CEST)',
    'Asia/Tokyo' => 'Tokyo (JST)',
    'Asia/Shanghai' => 'Shanghai (CST)',
    'Asia/Kolkata' => 'India (IST)',
    'Africa/Lagos' => 'Lagos (WAT)',
    'Africa/Cairo' => 'Cairo (EET)',
    'Australia/Sydney' => 'Sydney (AEST/AEDT)',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timezone Configuration - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-text {
            background: linear-gradient(135deg, #059669, #16a34a);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body class="bg-gray-50 p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center mr-4">
                    <i class="fas fa-clock text-white text-xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black gradient-text">Timezone Configuration</h1>
                    <p class="text-gray-600">Set the correct timezone for your voting system</p>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="<?php echo strpos($message, 'Error') === 0 ? 'bg-red-100 border-red-400 text-red-700' : 'bg-green-100 border-green-400 text-green-700'; ?> border px-6 py-4 rounded-xl mb-6">
            <i class="fas <?php echo strpos($message, 'Error') === 0 ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?> mr-2"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <!-- Current Time Display -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Current System Time</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-blue-50 p-4 rounded-xl">
                    <h3 class="font-semibold text-blue-900 mb-2">Current Timezone</h3>
                    <p class="text-2xl font-bold text-blue-700"><?php echo $current_timezone; ?></p>
                </div>
                <div class="bg-green-50 p-4 rounded-xl">
                    <h3 class="font-semibold text-green-900 mb-2">Current Time</h3>
                    <p class="text-2xl font-bold text-green-700" id="current-time">
                        <?php 
                        date_default_timezone_set($current_timezone);
                        echo date('M j, Y g:i:s A'); 
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Timezone Selection -->
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-6">Change Timezone</h2>
            
            <form method="POST" class="space-y-6">
                <div>
                    <label for="timezone" class="block text-sm font-medium text-gray-700 mb-2">
                        Select Timezone
                    </label>
                    <select name="timezone" id="timezone" class="w-full p-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <?php foreach ($common_timezones as $tz => $label): ?>
                            <option value="<?php echo $tz; ?>" <?php echo $tz === $current_timezone ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-yellow-600 mr-3 mt-1"></i>
                        <div>
                            <h3 class="font-semibold text-yellow-800">Important Notes:</h3>
                            <ul class="text-sm text-yellow-700 mt-2 space-y-1">
                                <li>• This will affect all time displays in the system</li>
                                <li>• Existing registration times will be converted to the new timezone</li>
                                <li>• Changes take effect immediately</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="flex space-x-4">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-xl hover:bg-blue-700 transition-colors font-semibold">
                        <i class="fas fa-save mr-2"></i>
                        Update Timezone
                    </button>
                    <a href="admin-dashboard.php" class="bg-gray-600 text-white px-6 py-3 rounded-xl hover:bg-gray-700 transition-colors font-semibold">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Update current time every second
        function updateTime() {
            const now = new Date();
            const options = {
                timeZone: '<?php echo $current_timezone; ?>',
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            };
            document.getElementById('current-time').textContent = now.toLocaleString('en-US', options);
        }

        // Update time immediately and then every second
        updateTime();
        setInterval(updateTime, 1000);
    </script>
</body>
</html>
