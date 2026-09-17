<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'notification_helper.php';

// Check admin authentication
checkAdminAuth();

// --- Data Fetching ---

// Check if columns exist in users table
$check_role = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
$has_role_column = ($check_role && $check_role->num_rows > 0);

// Total Voters (excluding admins if possible)
if ($has_role_column) {
    $voters_query = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'voter'");
} else {
    $voters_query = $conn->query("SELECT COUNT(*) AS total FROM users");
}
$total_voters = $voters_query ? $voters_query->fetch_assoc()['total'] : 0;

// Total Votes cast
$votes_query = $conn->query("SELECT COUNT(*) AS total FROM votes");
$total_votes = $votes_query ? $votes_query->fetch_assoc()['total'] : 0;

// Poll Statistics
$active_polls_query = $conn->query("SELECT COUNT(*) AS total FROM elections WHERE is_active = 1 AND end_date > NOW() AND start_date <= NOW()");
$total_active_polls = $active_polls_query ? $active_polls_query->fetch_assoc()['total'] : 0;

$completed_polls_query = $conn->query("SELECT COUNT(*) AS total FROM elections WHERE end_date <= NOW()");
$total_completed_polls = $completed_polls_query ? $completed_polls_query->fetch_assoc()['total'] : 0;

// Check if created_at exists in votes table
$check_created_votes = $conn->query("SHOW COLUMNS FROM votes LIKE 'created_at'");
$has_created_votes = ($check_created_votes && $check_created_votes->num_rows > 0);

// Fetch last 7 days of voting activity for the chart
$activity_data = [];
$labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('D', strtotime($date));

    if ($has_created_votes) {
        $day_votes_query = $conn->prepare("SELECT COUNT(*) as count FROM votes WHERE DATE(created_at) = ?");
        $day_votes_query->bind_param('s', $date);
        $day_votes_query->execute();
        $count = $day_votes_query->get_result()->fetch_assoc()['count'];
    } else {
        $count = 0; // Fallback if no timestamp data
    }

    $activity_data[] = $count;
    $labels[] = $label;
}

// Check if created_at exists in elections table
$check_created_elections = $conn->query("SHOW COLUMNS FROM elections LIKE 'created_at'");
$has_created_elections = ($check_created_elections && $check_created_elections->num_rows > 0);
$election_order = $has_created_elections ? 'created_at' : 'id';

// Fetch Elections categorized
$elections_query = $conn->query("SELECT *, 
    CASE 
        WHEN is_active = 0 THEN 'Deactivated'
        WHEN end_date <= NOW() THEN 'Completed'
        WHEN start_date > NOW() THEN 'Upcoming'
        ELSE 'Live'
    END as status_label
    FROM elections ORDER BY $election_order DESC LIMIT 10");

$all_elections = [];
if ($elections_query) {
    while ($row = $elections_query->fetch_assoc()) {
        // Get vote count for each election
        $election_id = $row['id'];
        $count_query = $conn->prepare("SELECT COUNT(v.id) as vote_count FROM votes v 
                                     JOIN positions p ON v.position_id = p.id 
                                     WHERE p.election_id = ?");
        $count_query->bind_param('i', $election_id);
        $count_query->execute();
        $row['vote_count'] = $count_query->get_result()->fetch_assoc()['vote_count'];

        // Get some participant avatars
        $avatars_query = $conn->prepare("SELECT u.username FROM users u 
                                       JOIN votes v ON u.id = v.user_id 
                                       JOIN positions p ON v.position_id = p.id 
                                       WHERE p.election_id = ? GROUP BY u.id LIMIT 3");
        $avatars_query->bind_param('i', $election_id);
        $avatars_query->execute();
        $res = $avatars_query->get_result();
        $row['voters'] = [];
        while ($v = $res->fetch_assoc())
            $row['voters'][] = $v['username'];

        $all_elections[] = $row;
    }
}

// Welcome Message
$admin_name = isset($_SESSION['admin_username']) ? ucfirst($_SESSION['admin_username']) : 'Admin';

// Faculty breakdown
$faculty_query = $conn->query("SELECT faculty, COUNT(*) as count FROM users WHERE role = 'voter' AND faculty IS NOT NULL AND faculty != '' GROUP BY faculty ORDER BY count DESC");
$faculty_data = [];
if ($faculty_query) {
    while ($row = $faculty_query->fetch_assoc()) {
        $faculty_data[] = $row;
    }
}

// Year breakdown
$year_query = $conn->query("SELECT year, COUNT(*) as count FROM users WHERE role = 'voter' AND year IS NOT NULL AND year != '' GROUP BY year ORDER BY FIELD(year,'Year 1','Year 2','Year 3','Year 4')");
$year_data = [];
if ($year_query) {
    while ($row = $year_query->fetch_assoc()) {
        $year_data[] = $row;
    }
}

// Recent live activity - one entry per user, most recent voters first
$live_activity_query = $conn->query("SELECT MAX(v.id) as last_id, MAX(v.created_at) as created_at, u.username, u.faculty, u.year, COUNT(v.id) as vote_count
    FROM votes v
    JOIN users u ON v.user_id = u.id
    GROUP BY v.user_id
    ORDER BY last_id DESC LIMIT 10");
$live_activities = [];
if ($live_activity_query) {
    while ($row = $live_activity_query->fetch_assoc()) {
        $live_activities[] = $row;
    }
}

// Voter turnout %
$turnout_pct = ($total_voters > 0 && $total_votes > 0)
    ? min(100, round(($total_votes / $total_voters) * 100, 1))
    : 0;

// Election status counts for donut
$status_counts = ['Live' => 0, 'Upcoming' => 0, 'Completed' => 0, 'Deactivated' => 0];
foreach ($all_elections as $e) {
    $s = $e['status_label'];
    if (isset($status_counts[$s])) $status_counts[$s]++;
}

// Audit log for recent activity panel
$audit_query = $conn->query("SELECT action, description, created_at, admin_username FROM audit_log ORDER BY created_at DESC LIMIT 8");
$audit_logs = [];
if ($audit_query) {
    while ($row = $audit_query->fetch_assoc()) $audit_logs[] = $row;
}

// Time ago helper
function timeAgo($datetime) {
    if (!$datetime) return '';
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }

        .status-badge {
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            display: inline-flex;
            align-items: center;
        }
        .status-live    { background: rgba(16,185,129,0.12); color: #10b981; }
        .status-upcoming { background: rgba(37,99,235,0.10); color: #2563eb; }
        .status-completed { background: rgba(100,116,139,0.12); color: #64748b; }
        .status-urgent  { background: rgba(239,68,68,0.12); color: #ef4444; }
        .status-deactivated { background: rgba(245,158,11,0.12); color: #f59e0b; }

        .turnout-bar { height: 5px; border-radius: 99px; background: #e2e8f0; overflow: hidden; }
        .turnout-bar-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg,#2563eb,#60a5fa); transition: width 0.6s ease; }

        .quick-card { transition: transform 0.18s ease, box-shadow 0.18s ease; }
        .quick-card:hover { transform: translateY(-3px); }

        .audit-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }

        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); } /* below mobile topbar */
        @media (min-width: 768px) {
            #notif-fixed { top: 1rem; } /* desktop: normal top-right */
        }

        /* ── Mobile improvements ── */
        @media (max-width: 767px) {

            /* Main: full width, sits below the sticky mobile header (~68px) */
            main {
                padding: 1rem !important;
                padding-top: calc(68px + 1rem) !important;
                margin-left: 0 !important;
                width: 100% !important;
                min-height: 100dvh;
            }

            /* Fixed bell: sit just below the mobile topbar */
            #notif-wrapper {
                top: 0.75rem !important;
            }

            /* Header: stack title above button, leave room for bell */
            main > header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
                margin-bottom: 1.25rem;
                padding-right: 3rem;
            }
            main > header h2 { font-size: 1.35rem; }
            main > header .btn-premium {
                width: 100%;
                justify-content: center;
                padding-top: 0.6rem;
                padding-bottom: 0.6rem;
                min-height: unset !important;
            }

            /* Stat cards: 4 in one row, icon top, label, number — no scroll */
            .stat-cards-grid {
                display: grid !important;
                grid-template-columns: repeat(4, 1fr) !important;
                gap: 0.4rem !important;
                overflow: visible !important;
                padding-bottom: 0 !important;
            }
            .stat-card {
                flex: unset !important;
                min-width: 0 !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: flex-start !important;
                text-align: center !important;
                padding: 0.65rem 0.2rem 0.6rem !important;
                border-radius: 0.875rem !important;
                gap: 0 !important;
            }
            /* icon on top */
            .stat-card .stat-icon {
                order: 1;
                width: 2.1rem !important;
                height: 2.1rem !important;
                border-radius: 0.55rem !important;
                flex-shrink: 0 !important;
                margin-bottom: 0.4rem;
            }
            .stat-card .stat-icon i { font-size: 0.8rem !important; }
            /* text block below icon */
            .stat-card > div:first-child {
                order: 2;
                display: flex;
                flex-direction: column;
                align-items: center;
                min-width: 0;
                width: 100%;
            }
            .stat-card .stat-label {
                font-size: 0.45rem !important;
                letter-spacing: 0.06em !important;
                line-height: 1.25 !important;
                margin-bottom: 0.15rem !important;
                white-space: normal !important;
                word-break: break-word !important;
                text-transform: uppercase;
            }
            .stat-card .stat-num {
                font-size: 1.2rem !important;
                font-weight: 800 !important;
                line-height: 1.1 !important;
                color: #0f172a !important;
                -webkit-text-fill-color: #0f172a !important;
                background: none !important;
                white-space: nowrap;
            }
            .stat-card .stat-sub { display: none !important; }

            /* Charts stack, reduced height */
            .chart-card-line { margin-bottom: 0; }
            .chart-canvas-line { height: 9rem !important; }
            .chart-canvas-donut { height: 8rem !important; }
            .donut-card { flex-direction: row; align-items: center; gap: 1rem; }
            .donut-card .donut-chart-wrap {
                flex: 0 0 8rem;
                height: 8rem;
            }
            .donut-card .donut-legend {
                flex: 1;
                grid-template-columns: 1fr;
                gap: 0.4rem;
                border-top: none !important;
                padding-top: 0 !important;
                margin-top: 0 !important;
            }

            /* Quick access: 3-col, icon only slightly smaller */
            .quick-grid { gap: 0.5rem !important; }
            .quick-card { padding: 0.6rem 0.4rem !important; border-radius: 0.875rem !important; }
            .quick-card .quick-icon {
                width: 2.25rem !important;
                height: 2.25rem !important;
                border-radius: 0.625rem !important;
            }
            .quick-card .quick-icon i { font-size: 0.75rem !important; }
            .quick-card span { font-size: 0.6rem !important; }

            /* Bottom panels */
            .elections-card, .activity-card { padding: 1rem !important; }
            .elections-card h3, .activity-card h3, .activity-card h4 {
                font-size: 0.85rem !important;
            }

            /* Election rows: badge + title inline, no wrap */
            .election-row { padding: 0.5rem 0.4rem !important; gap: 0.5rem !important; }
            .election-row .status-badge { font-size: 0.55rem !important; padding: 2px 6px !important; }
            .election-row .election-title { font-size: 0.7rem !important; }
            .election-row .election-date { font-size: 0.6rem !important; }
            .election-row .arrow-btn {
                width: 1.75rem !important;
                height: 1.75rem !important;
                border-radius: 0.4rem !important;
            }

            /* Activity feed items */
            .activity-item { padding: 0.5rem 0.4rem !important; gap: 0.5rem !important; }
            .activity-item .activity-avatar {
                width: 1.75rem !important;
                height: 1.75rem !important;
                font-size: 0.6rem !important;
                border-radius: 0.4rem !important;
            }
            .activity-item p { font-size: 0.65rem !important; }

            /* Audit items */
            .audit-item { padding: 0.4rem 0.3rem !important; gap: 0.5rem !important; }
            .audit-item .audit-icon {
                width: 1.6rem !important;
                height: 1.6rem !important;
            }
            .audit-item .audit-desc { font-size: 0.65rem !important; }
            .audit-item .audit-time { font-size: 0.6rem !important; }

            /* Live activity max height less aggressive */
            .live-feed { max-height: 10rem !important; }
            .audit-feed { max-height: 9rem !important; }

            /* section spacing */
            .section-gap { margin-bottom: 1.25rem !important; }
        }
    </style>
</head>

<body class="bg-[#f4f7fb]">
    
    <div class="flex min-h-screen overflow-x-hidden">
        <?php require_once 'admin_sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 ml-0 md:ml-72 p-5 md:p-8 overflow-y-auto custom-scrollbar overflow-x-hidden min-h-screen w-full">

            <!-- ── Notification Bell — fixed top-right ── -->
            <div id="notif-fixed" class="fixed right-4 z-[400]">
                <?php require_once 'admin_notifications_bell.php'; ?>
            </div>

            <!-- ── Header Row ── -->
            <header class="flex flex-wrap items-center justify-between gap-3 mb-7 animate-fade-in pr-16">
                <div>
                    <h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">System Overview</h2>
                    <p class="text-sm text-gray-500 mt-0.5">Welcome back, <span class="font-bold text-blue-600"><?= htmlspecialchars($admin_name) ?></span></p>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    <!-- Date pill -->
                    <span class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-gray-100 shadow-sm text-xs font-bold text-gray-600">
                        <i class="fas fa-calendar-day text-blue-500"></i>
                        <?= date('l, M j Y') ?>
                    </span>
                    <!-- Create Election -->
                    <a href="admin-election-management.php"
                       class="hidden md:inline-flex btn-premium items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold shadow-md hover:shadow-lg transition-all">
                        <i class="fas fa-plus text-xs"></i> Create Election
                    </a>
                </div>
            </header>

            <!-- ── 4 Stat Cards — DESKTOP ── -->
            <div class="hidden md:grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5 animate-fade-in" style="animation-delay:.05s">
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Total Voters</p>
                        <p class="text-3xl font-extrabold text-gray-900"><?= number_format($total_voters) ?></p>
                        <p class="text-xs text-blue-600 font-semibold mt-1"><i class="fas fa-users mr-1"></i>Registered</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center shrink-0">
                        <i class="fas fa-users text-blue-600 text-lg"></i>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Votes Cast</p>
                        <p class="text-3xl font-extrabold text-gray-900"><?= number_format($total_votes) ?></p>
                        <p class="text-xs text-green-600 font-semibold mt-1"><i class="fas fa-check-circle mr-1"></i>Recorded</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center shrink-0">
                        <i class="fas fa-check-circle text-green-500 text-lg"></i>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Active Elections</p>
                        <p class="text-3xl font-extrabold text-gray-900"><?= number_format($total_active_polls) ?></p>
                        <p class="text-xs text-yellow-600 font-semibold mt-1"><i class="fas fa-bolt mr-1"></i>Running Now</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-yellow-50 flex items-center justify-center shrink-0">
                        <i class="fas fa-bolt text-yellow-500 text-lg"></i>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Voter Turnout</p>
                        <p class="text-3xl font-extrabold text-gray-900"><?= $turnout_pct ?>%</p>
                        <p class="text-xs text-purple-600 font-semibold mt-1"><i class="fas fa-chart-pie mr-1"></i>Participation</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-purple-50 flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-pie text-purple-500 text-lg"></i>
                    </div>
                </div>
            </div>

            <!-- ── 4 Stat Cards — MOBILE ONLY ── -->
            <div class="md:hidden grid grid-cols-4 gap-2 mb-4 animate-fade-in" style="animation-delay:.05s">

                <!-- Total Voters -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm flex flex-col items-center justify-start pt-3 pb-2 px-1" style="min-height:90px">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 flex items-center justify-center mb-2 shrink-0">
                        <i class="fas fa-users text-blue-600" style="font-size:0.85rem"></i>
                    </div>
                    <p class="text-gray-400 font-bold uppercase text-center leading-tight mb-1" style="font-size:0.42rem;letter-spacing:0.05em">Total Voters</p>
                    <p class="font-extrabold text-gray-900 leading-none" style="font-size:1.15rem"><?= number_format($total_voters) ?></p>
                </div>

                <!-- Votes Cast -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm flex flex-col items-center justify-start pt-3 pb-2 px-1" style="min-height:90px">
                    <div class="w-9 h-9 rounded-xl bg-green-50 flex items-center justify-center mb-2 shrink-0">
                        <i class="fas fa-check-circle text-green-500" style="font-size:0.85rem"></i>
                    </div>
                    <p class="text-gray-400 font-bold uppercase text-center leading-tight mb-1" style="font-size:0.42rem;letter-spacing:0.05em">Votes Cast</p>
                    <p class="font-extrabold text-gray-900 leading-none" style="font-size:1.15rem"><?= number_format($total_votes) ?></p>
                </div>

                <!-- Active Elections -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm flex flex-col items-center justify-start pt-3 pb-2 px-1" style="min-height:90px">
                    <div class="w-9 h-9 rounded-xl bg-yellow-50 flex items-center justify-center mb-2 shrink-0">
                        <i class="fas fa-bolt text-yellow-500" style="font-size:0.85rem"></i>
                    </div>
                    <p class="text-gray-400 font-bold uppercase text-center leading-tight mb-1" style="font-size:0.42rem;letter-spacing:0.05em">Active Elections</p>
                    <p class="font-extrabold text-gray-900 leading-none" style="font-size:1.15rem"><?= number_format($total_active_polls) ?></p>
                </div>

                <!-- Voter Turnout -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm flex flex-col items-center justify-start pt-3 pb-2 px-1" style="min-height:90px">
                    <div class="w-9 h-9 rounded-xl bg-purple-50 flex items-center justify-center mb-2 shrink-0">
                        <i class="fas fa-chart-pie text-purple-500" style="font-size:0.85rem"></i>
                    </div>
                    <p class="text-gray-400 font-bold uppercase text-center leading-tight mb-1" style="font-size:0.42rem;letter-spacing:0.05em">Voter Turnout</p>
                    <p class="font-extrabold text-gray-900 leading-none" style="font-size:1.15rem"><?= $turnout_pct ?>%</p>
                </div>

            </div>

            <!-- ── Charts Row (60/40) ── -->
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 mb-5 section-gap animate-fade-in" style="animation-delay:.1s">

                <!-- Voting Activity line chart -->
                <div class="chart-card-line lg:col-span-3 bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Voting Activity</h3>
                            <p class="text-xs text-gray-400 font-medium mt-0.5">Last 7 days</p>
                        </div>
                        <span class="px-3 py-1.5 bg-gray-50 rounded-lg text-xs font-bold text-gray-600 border border-gray-100">
                            Total: <?= array_sum($activity_data) ?>
                        </span>
                    </div>
                    <div class="chart-canvas-line h-48 w-full">
                        <canvas id="votingChart"></canvas>
                    </div>
                </div>

                <!-- Election Status donut -->
                <div class="donut-card lg:col-span-2 bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col">
                    <div class="mb-3">
                        <h3 class="text-base font-bold text-gray-900">Election Status</h3>
                        <p class="text-xs text-gray-400 font-medium mt-0.5">All elections</p>
                    </div>
                    <div class="flex-1 flex items-center justify-center donut-chart-wrap">
                        <div class="chart-canvas-donut h-48 w-full max-w-[200px]">
                            <canvas id="electionDonut"></canvas>
                        </div>
                    </div>
                    <div class="donut-legend grid grid-cols-2 gap-x-4 gap-y-2 mt-3 pt-3 border-t border-gray-50">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#10b981] shrink-0"></span>
                            <span class="text-xs text-gray-600 font-medium">Live</span>
                            <span class="ml-auto text-xs font-bold text-gray-900"><?= $status_counts['Live'] ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#2563eb] shrink-0"></span>
                            <span class="text-xs text-gray-600 font-medium">Upcoming</span>
                            <span class="ml-auto text-xs font-bold text-gray-900"><?= $status_counts['Upcoming'] ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#94a3b8] shrink-0"></span>
                            <span class="text-xs text-gray-600 font-medium">Completed</span>
                            <span class="ml-auto text-xs font-bold text-gray-900"><?= $status_counts['Completed'] ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#f59e0b] shrink-0"></span>
                            <span class="text-xs text-gray-600 font-medium">Deactivated</span>
                            <span class="ml-auto text-xs font-bold text-gray-900"><?= $status_counts['Deactivated'] ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Quick Access ── -->
            <div class="quick-grid grid grid-cols-3 md:grid-cols-6 gap-3 mb-5 section-gap animate-fade-in" style="animation-delay:.15s">
                <a href="admin-election-management.php" class="quick-card bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col items-center gap-2 text-center">
                    <div class="quick-icon w-11 h-11 rounded-xl flex items-center justify-center" style="background:#2563eb">
                        <i class="fas fa-vote-yea text-white text-base"></i>
                    </div>
                    <span class="text-xs font-bold text-gray-700">Elections</span>
                </a>
                <a href="admin-candidate-management.php" class="quick-card bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col items-center gap-2 text-center">
                    <div class="quick-icon w-11 h-11 rounded-xl flex items-center justify-center" style="background:#7c3aed">
                        <i class="fas fa-users-cog text-white text-base"></i>
                    </div>
                    <span class="text-xs font-bold text-gray-700">Candidates</span>
                </a>
                <a href="admin-users.php" class="quick-card bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col items-center gap-2 text-center">
                    <div class="quick-icon w-11 h-11 rounded-xl flex items-center justify-center" style="background:#0891b2">
                        <i class="fas fa-user-friends text-white text-base"></i>
                    </div>
                    <span class="text-xs font-bold text-gray-700">Users</span>
                </a>
                <a href="admin-results.php" class="quick-card bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col items-center gap-2 text-center">
                    <div class="quick-icon w-11 h-11 rounded-xl flex items-center justify-center" style="background:#f59e0b">
                        <i class="fas fa-poll-h text-white text-base"></i>
                    </div>
                    <span class="text-xs font-bold text-gray-700">Results</span>
                </a>
                <a href="winners.php" class="quick-card bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col items-center gap-2 text-center">
                    <div class="quick-icon w-11 h-11 rounded-xl flex items-center justify-center" style="background:#10b981">
                        <i class="fas fa-trophy text-white text-base"></i>
                    </div>
                    <span class="text-xs font-bold text-gray-700">Winners</span>
                </a>
                <a href="admin-voter-turnout.php" class="quick-card bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col items-center gap-2 text-center">
                    <div class="quick-icon w-11 h-11 rounded-xl flex items-center justify-center" style="background:#ef4444">
                        <i class="fas fa-chart-bar text-white text-base"></i>
                    </div>
                    <span class="text-xs font-bold text-gray-700">Turnout</span>
                </a>
            </div>

            <!-- ── Bottom Two-Column Row ── -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6 animate-fade-in" style="animation-delay:.2s">

                <!-- Active Elections List -->
                <div class="elections-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-gray-900">Active Elections</h3>
                        <a href="admin-election-management.php" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">View All →</a>
                    </div>

                    <?php if (empty($all_elections)): ?>
                        <p class="text-sm text-gray-400 text-center py-8">No elections found.</p>
                    <?php else: ?>
                        <div class="space-y-1">
                            <?php foreach (array_slice($all_elections, 0, 5) as $election):
                                $status = $election['status_label'];
                                $hours_left = (strtotime($election['end_date']) - time()) / 3600;
                                if ($status === 'Live' && $hours_left < 12) $status = 'Urgent';
                                $badge_map = ['Live'=>'status-live','Upcoming'=>'status-upcoming','Completed'=>'status-completed','Deactivated'=>'status-deactivated','Urgent'=>'status-urgent'];
                                $badge_cls = $badge_map[$status] ?? 'status-completed';
                                $t_pct = ($total_voters > 0) ? min(100, round(($election['vote_count'] / $total_voters) * 100, 1)) : 0;
                            ?>
                            <div class="election-row flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 transition-colors">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap mb-1">
                                        <span class="status-badge <?= $badge_cls ?>"><?= $status ?></span>
                                        <span class="election-title text-xs font-semibold text-gray-800 truncate">
                                            <?= htmlspecialchars($election['title']) ?>
                                        </span>
                                    </div>
                                    <p class="election-date text-[10px] text-gray-400 font-medium mb-1.5">
                                        Ends <?= date('M j, Y', strtotime($election['end_date'])) ?>
                                    </p>
                                    <div class="flex items-center gap-2">
                                        <div class="turnout-bar flex-1">
                                            <div class="turnout-bar-fill" style="width:<?= $t_pct ?>%"></div>
                                        </div>
                                        <span class="text-[10px] font-bold text-gray-600 shrink-0"><?= $t_pct ?>%</span>
                                    </div>
                                </div>
                                <a href="admin-results.php?election_id=<?= $election['id'] ?>"
                                   class="arrow-btn w-8 h-8 rounded-lg bg-gray-50 hover:bg-blue-50 flex items-center justify-center text-gray-400 hover:text-blue-600 transition-all shrink-0">
                                    <i class="fas fa-chevron-right text-xs"></i>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Live Activity + Audit Feed -->
                <div class="activity-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-base font-bold text-gray-900">Live Activity</h3>
                        <span class="flex items-center text-[10px] font-bold text-green-500 uppercase gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span> Live
                        </span>
                    </div>

                    <?php if (empty($live_activities)): ?>
                        <p class="text-sm text-gray-400 text-center py-3">No recent activity.</p>
                    <?php else: ?>
                        <div class="live-feed space-y-1 max-h-48 overflow-y-auto custom-scrollbar pr-1 mb-4">
                            <?php foreach ($live_activities as $act): ?>
                            <div class="activity-item flex items-start gap-3 p-2.5 rounded-xl hover:bg-gray-50 transition-colors">
                                <div class="activity-avatar w-8 h-8 rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0"
                                     style="background:#<?= substr(md5($act['username']), 0, 6) ?>">
                                    <?= strtoupper(substr($act['username'], 0, 1)) ?>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-gray-900 truncate"><?= htmlspecialchars($act['username']) ?></p>
                                    <p class="text-[10px] text-gray-500">cast a vote<?= $act['faculty'] ? ' · ' . htmlspecialchars($act['faculty']) : '' ?><?= $act['year'] ? ', ' . htmlspecialchars($act['year']) : '' ?></p>
                                </div>
                                <span class="text-[10px] text-gray-400 font-medium shrink-0 mt-0.5"><?= timeAgo($act['created_at']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Recent Audit removed --></div>
                </div>
            </div>

        </main>
    </div>

    <!-- ── Help Modal ── -->
    <div id="helpModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[250] hidden items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden animate-fade-in">
            <div class="p-8 border-b border-gray-50 flex items-center justify-between bg-[#2563eb] text-white">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                        <i class="fas fa-info-circle text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Voting Guide</h3>
                        <p class="text-xs text-blue-100 font-medium">System Help &amp; Instructions</p>
                    </div>
                </div>
                <button onclick="hideHelpModal()" class="text-white/60 hover:text-white transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-8 space-y-6 max-h-[60vh] overflow-y-auto custom-scrollbar">
                <div>
                    <h4 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 bg-[#2563eb] rounded-full"></span> Voting Process
                    </h4>
                    <p class="text-sm text-gray-600 leading-relaxed font-medium">
                        Voters can cast their ballots for active elections by visiting the <span class="text-blue-600">vote.php</span> page. Each voter is limited to one vote per position to ensure fairness.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-50 rounded-2xl">
                        <i class="fas fa-clock text-blue-600 mb-2"></i>
                        <h5 class="text-xs font-bold text-gray-900 mb-1">Timing</h5>
                        <p class="text-[10px] text-gray-500 leading-tight font-medium">Votes can only be cast between the defined start and end dates.</p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-2xl">
                        <i class="fas fa-fingerprint text-blue-600 mb-2"></i>
                        <h5 class="text-xs font-bold text-gray-900 mb-1">Security</h5>
                        <p class="text-[10px] text-gray-500 leading-tight font-medium">All votes are encrypted and linked to verified user accounts.</p>
                    </div>
                </div>
                <div>
                    <h4 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 bg-[#2563eb] rounded-full"></span> Admin Responsibilities
                    </h4>
                    <ul class="space-y-2">
                        <li class="flex items-start gap-3 text-xs text-gray-600 font-medium">
                            <i class="fas fa-check text-blue-500 mt-0.5"></i>
                            Ensure all candidates have clear descriptions and photos.
                        </li>
                        <li class="flex items-start gap-3 text-xs text-gray-600 font-medium">
                            <i class="fas fa-check text-blue-500 mt-0.5"></i>
                            Monitor live results to detect any system anomalies.
                        </li>
                        <li class="flex items-start gap-3 text-xs text-gray-600 font-medium">
                            <i class="fas fa-check text-blue-500 mt-0.5"></i>
                            Publish winners only after the election has officially ended.
                        </li>
                    </ul>
                </div>
            </div>
            <div class="p-6 bg-gray-50 border-t border-gray-100 text-center">
                <button onclick="hideHelpModal()" class="px-8 py-3 bg-gray-900 text-white rounded-xl font-bold text-xs hover:bg-black transition-all">
                    Got it, thanks!
                </button>
            </div>
        </div>
    </div>

    <script>
        /* ── Help modal ── */
        function showHelpModal() {
            const m = document.getElementById('helpModal');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
        function hideHelpModal() {
            const m = document.getElementById('helpModal');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        function showNotifications() { /* replaced by admin_notifications_bell.php */ }

        /* ── Voting Activity line chart ── */
        (function () {
            const ctx = document.getElementById('votingChart').getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, 190);
            gradient.addColorStop(0, 'rgba(37,99,235,0.08)');
            gradient.addColorStop(1, 'rgba(37,99,235,0)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($labels) ?>,
                    datasets: [{
                        data: <?= json_encode($activity_data) ?>,
                        borderColor: '#2563eb',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#2563eb',
                        pointBorderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        backgroundColor: gradient
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10 }, color: '#94a3b8' }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.04)' },
                            ticks: { font: { size: 10 }, color: '#94a3b8' }
                        }
                    }
                }
            });
        })();

        /* ── Election Status donut chart ── */
        (function () {
            new Chart(document.getElementById('electionDonut').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Live', 'Upcoming', 'Completed', 'Deactivated'],
                    datasets: [{
                        data: [
                            <?= (int)$status_counts['Live'] ?>,
                            <?= (int)$status_counts['Upcoming'] ?>,
                            <?= (int)$status_counts['Completed'] ?>,
                            <?= (int)$status_counts['Deactivated'] ?>
                        ],
                        backgroundColor: ['#10b981', '#2563eb', '#94a3b8', '#f59e0b'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        })();
    </script>
</body>

</html>
