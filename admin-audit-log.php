<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'notification_helper.php';
checkAdminAuth();

// Auto-create audit_log table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_username VARCHAR(100) NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Filters
$filter_action = $_GET['action'] ?? '';
$filter_date   = $_GET['date'] ?? '';
$page          = max(1, intval($_GET['page'] ?? 1));
$per_page      = 25;
$offset        = ($page - 1) * $per_page;

$where = [];
$params = [];
$types  = '';

if ($filter_action) {
    $where[]  = 'action = ?';
    $params[] = $filter_action;
    $types   .= 's';
}
if ($filter_date) {
    $where[]  = 'DATE(created_at) = ?';
    $params[] = $filter_date;
    $types   .= 's';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total count
$count_sql = "SELECT COUNT(*) as total FROM audit_log $where_sql";
$count_stmt = $conn->prepare($count_sql);
if ($params) $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total_rows = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $per_page);
$count_stmt->close();

// Fetch logs
$logs_sql = "SELECT * FROM audit_log $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$logs_stmt = $conn->prepare($logs_sql);
$all_params = array_merge($params, [$per_page, $offset]);
$all_types  = $types . 'ii';
$logs_stmt->bind_param($all_types, ...$all_params);
$logs_stmt->execute();
$logs = $logs_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$logs_stmt->close();

// Distinct actions for filter dropdown
$actions_result = $conn->query("SELECT DISTINCT action FROM audit_log ORDER BY action");
$distinct_actions = $actions_result ? $actions_result->fetch_all(MYSQLI_ASSOC) : [];

$action_colors = [
    'election_created'  => 'bg-blue-100 text-blue-700',
    'election_updated'  => 'bg-indigo-100 text-indigo-700',
    'election_deleted'  => 'bg-red-100 text-red-700',
    'election_cloned'   => 'bg-purple-100 text-purple-700',
    'candidate_added'   => 'bg-green-100 text-green-700',
    'candidate_updated' => 'bg-teal-100 text-teal-700',
    'candidate_deleted' => 'bg-orange-100 text-orange-700',
    'user_deleted'      => 'bg-red-100 text-red-700',
    'results_toggled'   => 'bg-yellow-100 text-yellow-700',
    'admin_login'       => 'bg-gray-100 text-gray-700',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); }
        @media (min-width: 768px) { #notif-fixed { top: 1rem; } }
    </style>
</head>
<body class="bg-slate-50 h-screen overflow-hidden">
<div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
    <?php require_once 'admin_sidebar.php'; ?>

    <main class="flex-1 md:ml-72 p-6 md:p-10 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden">
        <!-- Notification Bell — fixed top-right -->
        <div id="notif-fixed" class="fixed right-4 z-[400]">
            <?php require_once 'admin_notifications_bell.php'; ?>
        </div>

        <header class="flex items-center justify-between mb-8 pr-14">
            <div>
                <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Audit Log</h2>
                <p class="text-sm text-gray-500 font-medium">All admin actions recorded with timestamps.</p>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-xs font-bold text-gray-400 uppercase tracking-widest"><?php echo number_format($total_rows); ?> entries</span>
            </div>
        </header>

        <!-- Filters -->
        <form method="GET" class="premium-card rounded-2xl p-5 mb-6 flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1">Action</label>
                <select name="action" class="form-input py-2 text-sm w-48">
                    <option value="">All Actions</option>
                    <?php foreach ($distinct_actions as $a): ?>
                        <option value="<?php echo htmlspecialchars($a['action']); ?>" <?php echo $filter_action === $a['action'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($a['action']))); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-1">Date</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" class="form-input py-2 text-sm">
            </div>
            <button type="submit" class="btn-premium text-white font-bold py-2 px-6 rounded-xl text-sm">
                <i class="fas fa-filter mr-2"></i>Filter
            </button>
            <?php if ($filter_action || $filter_date): ?>
                <a href="admin-audit-log.php" class="text-sm font-bold text-gray-500 hover:text-gray-900 py-2 px-4 rounded-xl border border-gray-200 hover:border-gray-400 transition-all">
                    Clear
                </a>
            <?php endif; ?>
        </form>

        <!-- Log Table -->
        <div class="premium-card rounded-2xl overflow-hidden">
            <?php if (empty($logs)): ?>
                <div class="text-center py-20 text-gray-400">
                    <i class="fas fa-clipboard-list text-4xl mb-3"></i>
                    <p class="font-medium">No log entries found.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100">
                                <th class="text-left px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Time</th>
                                <th class="text-left px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Admin</th>
                                <th class="text-left px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Action</th>
                                <th class="text-left px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Description</th>
                                <th class="text-left px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($logs as $log): ?>
                                <?php $color = $action_colors[$log['action']] ?? 'bg-gray-100 text-gray-600'; ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 text-gray-500 whitespace-nowrap">
                                        <?php echo date('M j, Y', strtotime($log['created_at'])); ?><br>
                                        <span class="text-xs text-gray-400"><?php echo date('g:i A', strtotime($log['created_at'])); ?></span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-gray-900"><?php echo htmlspecialchars($log['admin_username']); ?></td>
                                    <td class="audit-action-cell px-6 py-4">
                                        <span class="audit-action-badge px-3 py-1 rounded-full text-xs font-bold <?php echo $color; ?>">
                                            <?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($log['action']))); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 max-w-xs truncate"><?php echo htmlspecialchars($log['description'] ?? ''); ?></td>
                                    <td class="px-6 py-4 text-gray-400 text-xs font-mono"><?php echo htmlspecialchars($log['ip_address'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                        <p class="text-sm text-gray-500">Page <?php echo $page; ?> of <?php echo $total_pages; ?></p>
                        <div class="flex gap-2">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&action=<?php echo urlencode($filter_action); ?>&date=<?php echo urlencode($filter_date); ?>"
                                   class="px-4 py-2 text-sm font-bold bg-gray-100 hover:bg-gray-200 rounded-xl transition-all">
                                    <i class="fas fa-chevron-left mr-1"></i> Prev
                                </a>
                            <?php endif; ?>
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&action=<?php echo urlencode($filter_action); ?>&date=<?php echo urlencode($filter_date); ?>"
                                   class="px-4 py-2 text-sm font-bold bg-blue-600 text-white hover:bg-blue-700 rounded-xl transition-all">
                                    Next <i class="fas fa-chevron-right ml-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
