<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == 0) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $user_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!password_verify($current, $user_row['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->bind_param('si', $hash, $user_id);
        $upd->execute();
        $upd->close();
        $success = 'Password updated successfully.';
    }
}

// Fetch user info
$stmt = $conn->prepare("SELECT username, phone, faculty, year, created_at FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch voting history (positions voted for, not which candidate)
$history_query = "
    SELECT v.created_at as voted_at, p.title as position_title, e.title as election_title
    FROM votes v
    JOIN positions p ON v.position_id = p.id
    JOIN elections e ON p.election_id = e.id
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
";
$stmt = $conn->prepare($history_query);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Count total votes cast
$total_cast = count($history);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-50 min-h-screen">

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
                <div class="flex items-center gap-4">
                    <a href="vote.php" class="text-gray-600 hover:text-blue-600 font-semibold transition-colors">
                        <i class="fas fa-ballot mr-1"></i> Vote
                    </a>
                    <a href="logout.php" class="text-gray-500 hover:text-red-600 font-semibold transition-colors text-sm">
                        <i class="fas fa-sign-out-alt mr-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-12 max-w-4xl">

        <!-- Header -->
        <div class="flex items-center gap-6 mb-10">
            <div class="w-20 h-20 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl flex items-center justify-center shadow-xl text-white text-3xl font-black">
                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
            </div>
            <div>
                <h1 class="text-3xl font-black text-gray-900"><?php echo htmlspecialchars($user['username']); ?></h1>
                <p class="text-gray-500 font-medium">
                    <?php echo htmlspecialchars($user['faculty'] ?? 'No programme set'); ?>
                    <?php if ($user['year']): ?> &middot; <?php echo htmlspecialchars($user['year']); ?><?php endif; ?>
                </p>
                <p class="text-sm text-gray-600 font-medium mt-1">
                    <i class="fas fa-mobile-alt mr-2 text-blue-500"></i>
                    <?php echo htmlspecialchars($user['phone'] ?? 'No phone provided'); ?>
                </p>
                <p class="text-xs text-gray-400 mt-1">Member since <?php echo date('M j, Y', strtotime($user['created_at'])); ?></p>
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-6 mb-8">
            <div class="premium-card rounded-2xl p-6 text-center">
                <p class="text-4xl font-black text-blue-600"><?php echo $total_cast; ?></p>
                <p class="text-sm text-gray-500 font-bold uppercase tracking-widest mt-1">Votes Cast</p>
            </div>
            <div class="premium-card rounded-2xl p-6 text-center">
                <p class="text-4xl font-black text-indigo-600">
                    <?php echo count(array_unique(array_column($history, 'election_title'))); ?>
                </p>
                <p class="text-sm text-gray-500 font-bold uppercase tracking-widest mt-1">Elections Participated</p>
            </div>
            <div class="premium-card rounded-2xl p-6 text-center">
                <p class="text-4xl font-black text-green-600">
                    <i class="fas fa-check-circle text-3xl"></i>
                </p>
                <p class="text-sm text-gray-500 font-bold uppercase tracking-widest mt-1">Verified Voter</p>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6">

            <!-- Voting History -->
            <div class="premium-card rounded-2xl p-6">
                <h2 class="text-lg font-black text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-history text-blue-600"></i> Voting History
                </h2>
                <?php if (empty($history)): ?>
                    <div class="text-center py-8 text-gray-400">
                        <i class="fas fa-inbox text-3xl mb-2"></i>
                        <p class="text-sm font-medium">No votes cast yet.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3 max-h-72 overflow-y-auto custom-scrollbar pr-1">
                        <?php foreach ($history as $h): ?>
                            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-xl">
                                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center shrink-0">
                                    <i class="fas fa-check text-blue-600 text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($h['position_title']); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($h['election_title']); ?></p>
                                    <p class="text-xs text-gray-400 mt-0.5"><?php echo $h['voted_at'] ? date('M j, Y g:i A', strtotime($h['voted_at'])) : 'N/A'; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Change Password -->
            <div class="premium-card rounded-2xl p-6">
                <h2 class="text-lg font-black text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-lock text-indigo-600"></i> Change Password
                </h2>

                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-700 rounded-xl p-3 mb-4 text-sm font-medium flex items-center gap-2">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-3 mb-4 text-sm font-medium flex items-center gap-2">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-widest mb-1">Current Password</label>
                        <input type="password" name="current_password" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-widest mb-1">New Password</label>
                        <input type="password" name="new_password" class="form-input" required minlength="6">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase tracking-widest mb-1">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-input" required>
                    </div>
                    <button type="submit" class="w-full btn-premium text-white font-bold py-3 rounded-xl">
                        <i class="fas fa-save mr-2"></i> Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
