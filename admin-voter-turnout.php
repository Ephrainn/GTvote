<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'notification_helper.php';
checkAdminAuth();

// ── Filter: selected election ──────────────────────────────────────────────
$selected_election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

// All elections for the filter dropdown
$all_elections = [];
$eq = $conn->query("SELECT id, title, start_date, end_date, is_active FROM elections ORDER BY id DESC");
if ($eq) while ($r = $eq->fetch_assoc()) $all_elections[] = $r;

// Default to the most recent election
if (!$selected_election_id && !empty($all_elections)) {
    $selected_election_id = $all_elections[0]['id'];
}

// Current election meta
$election_meta = null;
foreach ($all_elections as $e) {
    if ($e['id'] == $selected_election_id) { $election_meta = $e; break; }
}

// ── Core Turnout Numbers ───────────────────────────────────────────────────
// Total registered voters (role = voter)
$total_voters_q = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'voter'");
$total_registered = $total_voters_q ? (int)$total_voters_q->fetch_assoc()['c'] : 0;

// Voters who cast at least one vote in this election
$participated_q = $conn->prepare("
    SELECT COUNT(DISTINCT v.user_id) AS c
    FROM votes v
    JOIN positions p ON v.position_id = p.id
    WHERE p.election_id = ?
");
$participated_q->bind_param('i', $selected_election_id);
$participated_q->execute();
$total_participated = (int)$participated_q->get_result()->fetch_assoc()['c'];

$turnout_pct = $total_registered > 0 ? round(($total_participated / $total_registered) * 100, 1) : 0;
$non_voters   = $total_registered - $total_participated;

// ── Faculty Breakdown ──────────────────────────────────────────────────────
$faculty_turnout = [];
$fq = $conn->prepare("
    SELECT
        u.faculty,
        COUNT(DISTINCT u.id)                                      AS registered,
        COUNT(DISTINCT v.user_id)                                 AS voted
    FROM users u
    LEFT JOIN votes v ON v.user_id = u.id
        AND v.position_id IN (SELECT id FROM positions WHERE election_id = ?)
    WHERE u.role = 'voter' AND u.faculty IS NOT NULL AND u.faculty != ''
    GROUP BY u.faculty
    ORDER BY voted DESC
");
$fq->bind_param('i', $selected_election_id);
$fq->execute();
$fres = $fq->get_result();
while ($r = $fres->fetch_assoc()) {
    $r['pct'] = $r['registered'] > 0 ? round(($r['voted'] / $r['registered']) * 100, 1) : 0;
    $faculty_turnout[] = $r;
}

// ── Year of Study Breakdown ────────────────────────────────────────────────
$year_turnout = [];
$yq = $conn->prepare("
    SELECT
        u.year,
        COUNT(DISTINCT u.id)                                      AS registered,
        COUNT(DISTINCT v.user_id)                                 AS voted
    FROM users u
    LEFT JOIN votes v ON v.user_id = u.id
        AND v.position_id IN (SELECT id FROM positions WHERE election_id = ?)
    WHERE u.role = 'voter' AND u.year IS NOT NULL AND u.year != ''
    GROUP BY u.year
    ORDER BY FIELD(u.year,'Year 1','Year 2','Year 3','Year 4'), u.year
");
$yq->bind_param('i', $selected_election_id);
$yq->execute();
$yres = $yq->get_result();
while ($r = $yres->fetch_assoc()) {
    $r['pct'] = $r['registered'] > 0 ? round(($r['voted'] / $r['registered']) * 100, 1) : 0;
    $year_turnout[] = $r;
}

// ── Position Completion Breakdown ─────────────────────────────────────────
$position_turnout = [];
$pq = $conn->prepare("
    SELECT
        p.title,
        COUNT(DISTINCT v.user_id) AS votes_cast
    FROM positions p
    LEFT JOIN votes v ON v.position_id = p.id
    WHERE p.election_id = ? AND p.is_active = 1
    GROUP BY p.id
    ORDER BY p.display_order
");
$pq->bind_param('i', $selected_election_id);
$pq->execute();
$pres = $pq->get_result();
while ($r = $pres->fetch_assoc()) {
    $r['pct'] = $total_registered > 0 ? round(($r['votes_cast'] / $total_registered) * 100, 1) : 0;
    $position_turnout[] = $r;
}

// ── Hourly Voting Timeline ─────────────────────────────────────────────────
$timeline = [];
$tq = $conn->prepare("
    SELECT DATE_FORMAT(v.created_at, '%Y-%m-%d %H:00:00') AS hr, COUNT(DISTINCT v.user_id) AS cnt
    FROM votes v
    JOIN positions p ON v.position_id = p.id
    WHERE p.election_id = ?
    GROUP BY hr
    ORDER BY hr
");
$tq->bind_param('i', $selected_election_id);
$tq->execute();
$tres = $tq->get_result();
while ($r = $tres->fetch_assoc()) $timeline[] = $r;

// ── Non-Voter List ─────────────────────────────────────────────────────────
$non_voter_list = [];
$nvq = $conn->prepare("
    SELECT u.id, u.username, u.faculty, u.year, u.created_at
    FROM users u
    WHERE u.role = 'voter'
      AND u.id NOT IN (
          SELECT DISTINCT v.user_id FROM votes v
          JOIN positions p ON v.position_id = p.id
          WHERE p.election_id = ?
      )
    ORDER BY u.username
    LIMIT 100
");
$nvq->bind_param('i', $selected_election_id);
$nvq->execute();
$nvres = $nvq->get_result();
while ($r = $nvres->fetch_assoc()) $non_voter_list[] = $r;

$admin_name = isset($_SESSION['admin_username']) ? ucfirst($_SESSION['admin_username']) : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Turnout - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stats-val {
            font-size: 2rem; font-weight: 800; line-height: 1.2;
            background: linear-gradient(135deg, var(--primary), #60a5fa);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .turnout-ring { transform: rotate(-90deg); transform-origin: 50% 50%; }
        .segment-voted   { stroke: #2563eb; }
        .segment-missing { stroke: #e2e8f0; }
        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); }
        @media (min-width: 768px) { #notif-fixed { top: 1rem; } }
    </style>
</head>
<body class="bg-slate-50 h-screen overflow-hidden">
<div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
    <?php require_once 'admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 md:ml-72 p-6 md:p-10 lg:p-12 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden">
        <!-- Notification Bell — fixed top-right -->
        <div id="notif-fixed" class="fixed right-4 z-[400]">
            <?php require_once 'admin_notifications_bell.php'; ?>
        </div>

        <!-- Header -->
        <header class="hidden md:flex items-center justify-between mb-10 animate-fade-in pr-14">
            <div class="flex items-center gap-3">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Voter Turnout</h2>
                    <p class="text-sm text-gray-500 font-medium">Participation analytics by election, faculty &amp; year.</p>
                </div>
            </div>
            <!-- Election Filter -->
            <div class="flex items-center gap-3">
                <form method="GET">
                    <select name="election_id" onchange="this.form.submit()"
                        class="text-sm font-bold text-gray-700 bg-white border border-gray-200 rounded-xl px-4 py-2.5 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <?php foreach ($all_elections as $e): ?>
                            <option value="<?php echo $e['id']; ?>" <?php echo $e['id'] == $selected_election_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($e['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </header>

        <!-- Mobile header + filter -->
        <div class="md:hidden mb-6">
            <h2 class="text-2xl font-extrabold text-gray-900 mb-3">Voter Turnout</h2>
            <form method="GET">
                <select name="election_id" onchange="this.form.submit()"
                    class="w-full text-sm font-bold text-gray-700 bg-white border border-gray-200 rounded-xl px-4 py-2.5 shadow-sm">
                    <?php foreach ($all_elections as $e): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $e['id'] == $selected_election_id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <!-- ── Top Stats ──────────────────────────────────────────────── -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-10 animate-fade-in" style="animation-delay:.1s">
            <!-- Turnout % ring card -->
            <div class="col-span-2 lg:col-span-1 premium-card p-6 flex flex-col items-center justify-center text-center">
                <?php
                $r = 40; $c = 2 * M_PI * $r;
                $dash = round(($turnout_pct / 100) * $c, 2);
                $gap  = round($c - $dash, 2);
                ?>
                <svg width="110" height="110" viewBox="0 0 110 110" class="mb-3">
                    <circle cx="55" cy="55" r="<?php echo $r; ?>" fill="none" stroke="#e2e8f0" stroke-width="10"/>
                    <circle cx="55" cy="55" r="<?php echo $r; ?>" fill="none" stroke="#2563eb" stroke-width="10"
                        stroke-dasharray="<?php echo $dash.' '.$gap; ?>"
                        class="turnout-ring" style="transition:stroke-dasharray 1s ease"/>
                    <text x="55" y="55" text-anchor="middle" dominant-baseline="middle"
                        font-size="16" font-weight="800" fill="#1e293b"><?php echo $turnout_pct; ?>%</text>
                </svg>
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Overall Turnout</p>
            </div>

            <div class="premium-card p-6 border-l-4 border-blue-600">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Registered</span>
                    <i class="fas fa-users text-blue-600 text-xs"></i>
                </div>
                <div class="stats-val"><?php echo number_format($total_registered); ?></div>
                <p class="text-xs text-gray-400 font-medium mt-1">total voters</p>
            </div>

            <div class="premium-card p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Participated</span>
                    <i class="fas fa-check-circle text-green-500 text-xs"></i>
                </div>
                <div class="stats-val" style="background:linear-gradient(135deg,#10b981,#34d399);-webkit-background-clip:text;">
                    <?php echo number_format($total_participated); ?>
                </div>
                <p class="text-xs text-gray-400 font-medium mt-1">cast a vote</p>
            </div>

            <div class="premium-card p-6 border-l-4 border-rose-400">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Abstained</span>
                    <i class="fas fa-user-slash text-rose-400 text-xs"></i>
                </div>
                <div class="stats-val" style="background:linear-gradient(135deg,#f43f5e,#fb7185);-webkit-background-clip:text;">
                    <?php echo number_format($non_voters); ?>
                </div>
                <p class="text-xs text-gray-400 font-medium mt-1">did not vote</p>
            </div>
        </div>

        <!-- ── Voting Timeline Chart ───────────────────────────────────── -->
        <?php if (!empty($timeline)): ?>
        <div class="premium-card p-8 mb-10 animate-fade-in" style="animation-delay:.15s">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-gray-900">Voting Timeline</h3>
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Unique voters per hour</span>
            </div>
            <div class="h-56">
                <canvas id="timelineChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Faculty + Year Breakdown ──────────────────────────────────── -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-8 mb-10 animate-fade-in" style="animation-delay:.2s">

            <!-- Faculty -->
            <div class="premium-card p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-gray-900">Faculty Turnout</h3>
                    <i class="fas fa-university text-blue-600 text-sm"></i>
                </div>
                <?php if (empty($faculty_turnout)): ?>
                    <p class="text-sm text-gray-400 text-center py-8">No faculty data available.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php
                        $palette = ['#2563eb','#7c3aed','#0891b2','#059669','#d97706','#dc2626','#db2777','#65a30d'];
                        foreach ($faculty_turnout as $i => $f):
                            $color = $palette[$i % count($palette)];
                            $label = str_replace('Faculty of ', '', $f['faculty']);
                        ?>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-bold text-gray-700 truncate max-w-[55%]"><?php echo htmlspecialchars($label); ?></span>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="text-[10px] text-gray-400 font-medium"><?php echo $f['voted']; ?>/<?php echo $f['registered']; ?></span>
                                    <span class="text-xs font-black" style="color:<?php echo $color; ?>"><?php echo $f['pct']; ?>%</span>
                                </div>
                            </div>
                            <div class="h-2.5 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-700"
                                    style="width:<?php echo $f['pct']; ?>%; background:<?php echo $color; ?>"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Year -->
            <div class="premium-card p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-gray-900">Year of Study Turnout</h3>
                    <i class="fas fa-graduation-cap text-purple-600 text-sm"></i>
                </div>
                <?php if (empty($year_turnout)): ?>
                    <p class="text-sm text-gray-400 text-center py-8">No year data available.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php
                        $year_colors = ['#7c3aed','#2563eb','#0891b2','#059669'];
                        foreach ($year_turnout as $i => $y):
                            $color = $year_colors[$i % count($year_colors)];
                        ?>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-bold text-gray-700"><?php echo htmlspecialchars($y['year']); ?></span>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="text-[10px] text-gray-400 font-medium"><?php echo $y['voted']; ?>/<?php echo $y['registered']; ?></span>
                                    <span class="text-xs font-black" style="color:<?php echo $color; ?>"><?php echo $y['pct']; ?>%</span>
                                </div>
                            </div>
                            <div class="h-2.5 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-700"
                                    style="width:<?php echo $y['pct']; ?>%; background:<?php echo $color; ?>"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Position Completion ────────────────────────────────────── -->
        <?php if (!empty($position_turnout)): ?>
        <div class="premium-card p-6 mb-10 animate-fade-in" style="animation-delay:.25s">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-gray-900">Position Participation</h3>
                <i class="fas fa-list-check text-green-600 text-sm"></i>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($position_turnout as $pos): ?>
                <div class="bg-gray-50 rounded-2xl p-5">
                    <p class="text-xs font-black text-gray-900 mb-1 truncate"><?php echo htmlspecialchars($pos['title']); ?></p>
                    <p class="text-2xl font-extrabold text-blue-600 mb-3"><?php echo $pos['pct']; ?>%</p>
                    <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                        <div class="h-full rounded-full bg-blue-600" style="width:<?php echo $pos['pct']; ?>%"></div>
                    </div>
                    <p class="text-[10px] text-gray-400 font-medium mt-2"><?php echo number_format($pos['votes_cast']); ?> of <?php echo number_format($total_registered); ?> voters</p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Non-Voter Table ────────────────────────────────────────── -->
        <div class="premium-card p-6 mb-10 animate-fade-in" style="animation-delay:.3s">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Did Not Vote</h3>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Registered voters who have not participated in this election<?php echo $non_voters > 100 ? ' (showing first 100)' : ''; ?>.</p>
                </div>
                <span class="bg-rose-50 text-rose-600 text-xs font-black px-3 py-1.5 rounded-xl">
                    <?php echo number_format($non_voters); ?> users
                </span>
            </div>

            <?php if (empty($non_voter_list)): ?>
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-green-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-check-double text-green-500 text-2xl"></i>
                    </div>
                    <p class="text-sm font-bold text-gray-900">Everyone has voted!</p>
                    <p class="text-xs text-gray-400 font-medium mt-1">100% participation for this election.</p>
                </div>
            <?php else: ?>
                <!-- Search -->
                <div class="mb-4">
                    <input type="text" id="nvSearch" placeholder="Search by name, faculty or year..."
                        class="w-full text-sm font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        oninput="filterNonVoters()">
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm" id="nvTable">
                        <thead>
                            <tr class="text-left border-b border-gray-100">
                                <th class="text-[10px] font-black text-gray-400 uppercase tracking-wider pb-3 pr-4">Voter</th>
                                <th class="text-[10px] font-black text-gray-400 uppercase tracking-wider pb-3 pr-4">Faculty</th>
                                <th class="text-[10px] font-black text-gray-400 uppercase tracking-wider pb-3 pr-4">Year</th>
                                <th class="text-[10px] font-black text-gray-400 uppercase tracking-wider pb-3">Registered</th>
                            </tr>
                        </thead>
                        <tbody id="nvBody">
                        <?php foreach ($non_voter_list as $nv): ?>
                            <tr class="border-b border-gray-50 hover:bg-gray-50/50 transition-colors nv-row"
                                data-search="<?php echo strtolower(htmlspecialchars($nv['username'].' '.$nv['faculty'].' '.$nv['year'])); ?>">
                                <td class="py-3 pr-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0"
                                            style="background:#<?php echo substr(md5($nv['username']), 0, 6); ?>">
                                            <?php echo strtoupper(substr($nv['username'], 0, 1)); ?>
                                        </div>
                                        <span class="font-bold text-gray-900"><?php echo htmlspecialchars($nv['username']); ?></span>
                                    </div>
                                </td>
                                <td class="py-3 pr-4 text-gray-500 font-medium text-xs"><?php echo htmlspecialchars($nv['faculty'] ?: '—'); ?></td>
                                <td class="py-3 pr-4 text-gray-500 font-medium text-xs"><?php echo htmlspecialchars($nv['year'] ?: '—'); ?></td>
                                <td class="py-3 text-gray-400 font-medium text-xs"><?php echo $nv['created_at'] ? date('M j, Y', strtotime($nv['created_at'])) : '—'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
// ── Timeline Chart ─────────────────────────────────────────────────────────
<?php if (!empty($timeline)): ?>
const tlLabels = <?php echo json_encode(array_map(fn($t) => date('D j, ga', strtotime($t['hr'])), $timeline)); ?>;
const tlData   = <?php echo json_encode(array_map(fn($t) => (int)$t['cnt'], $timeline)); ?>;
new Chart(document.getElementById('timelineChart'), {
    type: 'bar',
    data: {
        labels: tlLabels,
        datasets: [{
            label: 'Voters',
            data: tlData,
            backgroundColor: 'rgba(37,99,235,0.15)',
            borderColor: '#2563eb',
            borderWidth: 2,
            borderRadius: 6,
            hoverBackgroundColor: 'rgba(37,99,235,0.3)',
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: {
            callbacks: { label: ctx => ` ${ctx.raw} voter${ctx.raw !== 1 ? 's' : ''}` }
        }},
        datasets: {
            bar: {
                maxBarThickness: 28,
                borderRadius: 6,
                borderSkipped: false
            }
        },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size: 10, weight: 'bold' }, color: '#94a3b8', maxRotation: 45 } },
            y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 10, weight: 'bold' }, color: '#94a3b8', stepSize: 1 }, beginAtZero: true }
        }
    }
});
<?php endif; ?>

// ── Non-voter search ────────────────────────────────────────────────────────
function filterNonVoters() {
    const q = document.getElementById('nvSearch').value.toLowerCase();
    document.querySelectorAll('.nv-row').forEach(row => {
        row.style.display = row.dataset.search.includes(q) ? '' : 'none';
    });
}
</script>
</body>
</html>
