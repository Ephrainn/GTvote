<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'notification_helper.php';

// Check admin authentication
checkAdminAuth();

// Fetch all elections for the selector
$all_elections = [];
$elections_result = $conn->query("SELECT id, title, start_date, end_date, is_active FROM elections ORDER BY start_date DESC");
if ($elections_result) {
    while ($row = $elections_result->fetch_assoc()) {
        $all_elections[] = $row;
    }
}

// Determine which election to show — prefer GET param, else default to the first active, else first overall
$selected_election_id = null;
$selected_election = null;

if (isset($_GET['election_id']) && intval($_GET['election_id']) > 0) {
    $req_id = intval($_GET['election_id']);
    foreach ($all_elections as $e) {
        if ((int)$e['id'] === $req_id) {
            $selected_election = $e;
            $selected_election_id = (int)$e['id'];
            break;
        }
    }
}

// Fallback: first active election
if (!$selected_election) {
    foreach ($all_elections as $e) {
        if ($e['is_active']) {
            $selected_election = $e;
            $selected_election_id = (int)$e['id'];
            break;
        }
    }
}

// Fallback: first election overall
if (!$selected_election && !empty($all_elections)) {
    $selected_election = $all_elections[0];
    $selected_election_id = (int)$all_elections[0]['id'];
}

// Fetch results grouped by position for the selected election
$results_by_position = [];
$total_votes = 0;
$db_error = null;

if ($selected_election_id) {
    // Check that positions table has election_id column (same guard used elsewhere in the codebase)
    $check_col = $conn->query("SHOW COLUMNS FROM positions LIKE 'election_id'");
    $has_election_col = ($check_col && $check_col->num_rows > 0);

    if (!$has_election_col) {
        $db_error = "The positions table is missing the election_id column. Please run the database migration first.";
    } else {
        $positions_query = "SELECT p.* FROM positions p 
                           WHERE p.election_id = ? AND p.is_active = 1
                           ORDER BY p.display_order, p.title";
        $positions_stmt = $conn->prepare($positions_query);
        $positions_stmt->bind_param('i', $selected_election_id);
        $positions_stmt->execute();
        $positions_result = $positions_stmt->get_result();

        if ($positions_result) {
            while ($position = $positions_result->fetch_assoc()) {
                $position_id = $position['id'];

                $candidates_query = "
                    SELECT 
                        c.id,
                        c.name,
                        c.description,
                        c.image,
                        COUNT(v.id) as vote_count
                    FROM candidates c
                    LEFT JOIN votes v ON c.id = v.candidate_id AND v.position_id = ?
                    WHERE c.position_id = ?
                    GROUP BY c.id, c.name, c.description, c.image
                    ORDER BY vote_count DESC, c.name
                ";

                $stmt = $conn->prepare($candidates_query);
                $stmt->bind_param('ii', $position_id, $position_id);
                $stmt->execute();
                $candidates_result = $stmt->get_result();

                $candidates = [];
                $position_total_votes = 0;

                while ($candidate = $candidates_result->fetch_assoc()) {
                    $candidates[] = $candidate;
                    $position_total_votes += $candidate['vote_count'];
                    $total_votes += $candidate['vote_count'];
                }

                foreach ($candidates as &$candidate) {
                    $candidate['percentage'] = $position_total_votes > 0 ? round(($candidate['vote_count'] / $position_total_votes) * 100, 2) : 0;
                }
                unset($candidate);

                $position['candidates'] = $candidates;
                $position['total_votes'] = $position_total_votes;
                $results_by_position[] = $position;

                $stmt->close();
            }
        } else {
            $db_error = "Database query error: " . $conn->error;
        }
        $positions_stmt->close();
    }
}

// Determine election status label
function getElectionStatus($election) {
    $now = time();
    $start = strtotime($election['start_date']);
    $end   = strtotime($election['end_date']);
    if (!$election['is_active'])           return ['Deactivated', 'bg-orange-100 text-orange-600'];
    if ($now < $start)                     return ['Upcoming',    'bg-slate-100 text-slate-600'];
    if ($now >= $start && $now <= $end)    return ['Live',        'bg-green-100 text-green-600'];
    return                                        ['Completed',   'bg-blue-100 text-blue-600'];
}

// Get total registered voters for context
$voters_result = $conn->query("SELECT COUNT(*) as total FROM users");
$total_voters = $voters_result ? $voters_result->fetch_assoc()['total'] : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .progress-bar-fill {
            transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .pulse-dot {
            animation: pulse 2s infinite;
        }

        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 50;
        }

        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background: white !important; }
            .premium-card { box-shadow: none !important; border: 1px solid #eee !important; break-inside: avoid; }
            aside { display: none; }
            main { padding: 0; width: 100%; }
        }
        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); }
        @media (min-width: 768px) { #notif-fixed { top: 1rem; } }
    </style>
</head>

<body class="bg-slate-50 h-[100dvh] overflow-hidden">
    <div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
        <?php require_once 'admin_sidebar.php'; ?>

        <main class="flex-1 md:ml-72 p-6 md:p-10 lg:p-12 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden">
            <!-- Notification Bell — fixed top-right -->
            <div id="notif-fixed" class="fixed right-4 z-[400]">
                <?php require_once 'admin_notifications_bell.php'; ?>
            </div>
            <header class="flex items-center justify-between mb-6 animate-fade-in no-print">
                <div class="flex items-center gap-3">
                    <div>
                        <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Live Election Results</h2>
                        <p class="text-sm text-gray-500 font-medium flex items-center">
                            <span class="w-2 h-2 bg-blue-500 rounded-full mr-2 pulse-dot"></span>
                            Real-time vote tracking and candidate standings
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3 mt-4 sm:mt-0 pr-14">
                    <button onclick="location.reload()" 
                        class="p-3 bg-white border border-gray-100 rounded-xl text-gray-400 hover:text-blue-600 transition-all shadow-sm">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button onclick="window.print()" class="btn-premium px-6 py-3 shadow-lg">
                        <i class="fas fa-print text-sm mr-2"></i> Export Results
                    </button>
                </div>
            </header>

            <!-- Election Selector -->
            <?php if (!empty($all_elections)): ?>
            <div class="premium-card p-5 mb-10 animate-fade-in no-print" style="animation-delay: 0.05s">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="flex items-center gap-3 flex-shrink-0">
                        <div class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center text-white shadow-md">
                            <i class="fas fa-calendar-alt text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-black uppercase tracking-widest">Viewing Election</span>
                    </div>
                    <form method="GET" class="flex flex-1 items-center gap-3">
                        <div class="relative flex-1">
                        <select name="election_id" onchange="this.form.submit()"
                            class="w-full px-4 py-2.5 pr-10 bg-gray-50 border border-gray-100 rounded-xl text-sm font-bold text-gray-900 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none appearance-none cursor-pointer">
                        
                            <?php foreach ($all_elections as $e):
                                [$elabel, $ebadge] = getElectionStatus($e);
                            ?>
                                <option value="<?php echo $e['id']; ?>"
                                    <?php echo ((int)$e['id'] === $selected_election_id) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($e['title']); ?> — <?php echo $elabel; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-3 flex items-center">
                            <div class="flex flex-col gap-[2px]">
                                <i class="fas fa-chevron-up text-gray-400" style="font-size:9px"></i>
                                <i class="fas fa-chevron-down text-gray-400" style="font-size:9px"></i>
                            </div>
                        </div>
                        </div>
                    </form>
                    <?php if ($selected_election):
                        [$status_label, $status_cls] = getElectionStatus($selected_election);
                    ?>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        <span class="px-3 py-1.5 <?php echo $status_cls; ?> rounded-lg text-[10px] font-black uppercase tracking-widest">
                            <?php echo $status_label; ?>
                        </span>
                        <div class="text-right hidden sm:block">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Period</p>
                            <p class="text-xs font-bold text-gray-700">
                                <?php echo date('M j, Y g:i A', strtotime($selected_election['start_date'])); ?>
                                &rarr;
                                <?php echo date('M j, Y g:i A', strtotime($selected_election['end_date'])); ?>
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($db_error): ?>
                <div class="animate-fade-in mb-8 p-4 bg-red-50 border border-red-100 text-red-700 rounded-2xl">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-3"></i>
                        <span class="text-sm font-bold"><?php echo htmlspecialchars($db_error); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Global Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-12 animate-fade-in" style="animation-delay: 0.1s">
                <div class="premium-card p-8 bg-blue-600 border-none relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 w-32 h-32 bg-white/10 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-700"></div>
                    <div class="relative z-10">
                        <p class="text-[10px] font-bold text-blue-100 uppercase tracking-widest mb-1">Total Votes Cast</p>
                        <h3 class="text-4xl font-black text-white"><?php echo number_format($total_votes); ?></h3>
                        <div class="mt-4 flex items-center text-blue-100 text-xs font-medium">
                            <i class="fas fa-check-circle mr-1.5 opacity-50"></i> Verified ballots recorded
                        </div>
                    </div>
                </div>

                <div class="premium-card p-8">
                    <p class="text-[10px] font-bold text-black uppercase tracking-widest mb-1">Registered Voters</p>
                    <h3 class="text-4xl font-black text-gray-900"><?php echo number_format($total_voters); ?></h3>
                    <div class="mt-4 flex items-center text-gray-500 text-xs font-medium">
                        <i class="fas fa-users mr-1.5 opacity-50"></i> Total eligible participants
                    </div>
                </div>

                <div class="premium-card p-8 flex items-center justify-between">
                    <div class="flex-1">
                        <p class="text-[10px] font-bold text-black uppercase tracking-widest mb-1">Voter Turnout</p>
                        <h3 class="text-4xl font-black text-gray-900">
                            <?php echo $total_voters > 0 ? round(($total_votes / $total_voters) * 100, 1) : 0; ?>%
                        </h3>
                        <div class="mt-4 w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-blue-600 h-full rounded-full" style="width: <?php echo $total_voters > 0 ? ($total_votes / $total_voters) * 100 : 0; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results by Position -->
            <div class="space-y-12 no-print">
                <?php if (!$selected_election_id): ?>
                    <div class="premium-card p-16 text-center animate-fade-in">
                        <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-calendar-times text-2xl text-gray-300"></i>
                        </div>
                        <h4 class="text-lg font-bold text-gray-900 mb-2">No Elections Found</h4>
                        <p class="text-xs text-gray-500 max-w-xs mx-auto font-medium leading-relaxed">Create an election first to start tracking results.</p>
                    </div>
                <?php elseif (empty($results_by_position)): ?>
                    <div class="premium-card p-16 text-center animate-fade-in" style="animation-delay: 0.3s">
                        <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-poll text-2xl text-gray-300"></i>
                        </div>
                        <h4 class="text-lg font-bold text-gray-900 mb-2">No Results Yet</h4>
                        <p class="text-xs text-gray-500 max-w-xs mx-auto mb-8 font-medium leading-relaxed">No active positions found for this election, or no votes have been cast yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($results_by_position as $pos_index => $position): ?>
                        <div class="animate-fade-in" style="animation-delay: <?php echo 0.2 + ($pos_index * 0.1); ?>s">
                            <div class="flex items-center gap-3 mb-6">
                                <div class="w-1.5 h-8 bg-blue-600 rounded-full"></div>
                                <h3 class="text-2xl font-black text-gray-900 tracking-tight"><?php echo htmlspecialchars($position['title']); ?></h3>
                                <div class="px-3 py-1 bg-blue-50 text-blue-600 text-[10px] font-bold rounded-lg uppercase tracking-widest ml-auto">
                                    <?php echo number_format($position['total_votes']); ?> Total Votes
                                </div>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <?php if (empty($position['candidates'])): ?>
                                    <div class="lg:col-span-2 premium-card p-8 text-center bg-gray-50/50 border-dashed">
                                        <p class="text-sm font-medium text-gray-400">No candidates registered for this position.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($position['candidates'] as $can_index => $candidate): ?>
                                        <?php 
                                            $isWinner = ($can_index === 0 && $candidate['vote_count'] > 0);
                                            $rank = $can_index + 1;
                                        ?>
                                        <div class="premium-card p-6 <?php echo $isWinner ? 'border-blue-200 bg-blue-50/10' : ''; ?>">
                                            <div class="flex items-center gap-4 mb-6">
                                                <div class="relative flex-shrink-0">
                                                    <?php if (!empty($candidate['image']) && file_exists($candidate['image'])): ?>
                                                        <img src="<?php echo htmlspecialchars($candidate['image']); ?>"
                                                             alt="<?php echo htmlspecialchars($candidate['name']); ?>"
                                                             class="w-14 h-14 rounded-2xl object-cover border border-gray-100 shadow-sm">
                                                    <?php else: ?>
                                                        <div class="w-14 h-14 rounded-2xl bg-white flex items-center justify-center text-slate-400 border border-slate-100 shadow-sm">
                                                            <i class="fas fa-user text-xl"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <!-- Rank badge -->
                                                    <div class="absolute -bottom-2 -left-2 w-6 h-6 bg-white border border-gray-100 rounded-lg flex items-center justify-center shadow-sm">
                                                        <span class="text-[10px] font-black text-gray-600"><?php echo $rank; ?></span>
                                                    </div>
                                                    <?php if ($isWinner): ?>
                                                        <div class="absolute -top-2 -right-2 w-6 h-6 bg-yellow-400 border-2 border-white rounded-full flex items-center justify-center text-white shadow-sm">
                                                            <i class="fas fa-crown text-[10px]"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <h4 class="text-lg font-bold text-gray-900 truncate">
                                                        <?php echo htmlspecialchars($candidate['name']); ?>
                                                    </h4>
                                                    <?php if ($isWinner): ?>
                                                        <p class="text-[10px] font-bold text-blue-600 uppercase tracking-widest">Current Leader</p>
                                                    <?php else: ?>
                                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Runner Up</p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-2xl font-black text-gray-900"><?php echo number_format($candidate['vote_count']); ?></div>
                                                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Votes</div>
                                                </div>
                                            </div>

                                            <div class="space-y-2">
                                                <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-widest">
                                                    <span class="text-slate-400">Share Percentage</span>
                                                    <span class="text-blue-600"><?php echo $candidate['percentage']; ?>%</span>
                                                </div>
                                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                                    <div class="progress-bar-fill h-full rounded-full <?php echo $isWinner ? 'bg-blue-600 shadow-[0_0_12px_rgba(37,99,235,0.4)]' : 'bg-slate-300'; ?>" 
                                                        style="width: <?php echo $candidate['percentage']; ?>%"></div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Print Summary (Only visible on print) -->
            <div class="hidden print-only mt-12 p-8 border-2 border-gray-100 rounded-3xl">
                <div class="text-center mb-12">
                    <h1 class="text-4xl font-black text-gray-900 tracking-tighter">GTvote Official Election Report</h1>
                    <?php if ($selected_election): ?>
                    <p class="text-xl font-bold text-blue-600 mt-2"><?php echo htmlspecialchars($selected_election['title']); ?></p>
                    <?php endif; ?>
                    <p class="text-sm font-bold text-gray-400 uppercase tracking-widest mt-2">Certified Results Summary</p>
                    <div class="mt-4 text-xs text-gray-500">Generated on: <span id="print-date"></span></div>
                </div>

                <div class="grid grid-cols-3 gap-8 mb-12">
                    <div class="text-center">
                        <div class="text-xs font-bold text-gray-400 uppercase mb-1">Total Ballots</div>
                        <div class="text-3xl font-black text-gray-900"><?php echo number_format($total_votes); ?></div>
                    </div>
                    <div class="text-center">
                        <div class="text-xs font-bold text-gray-400 uppercase mb-1">Total Turnout</div>
                        <div class="text-3xl font-black text-gray-900"><?php echo $total_voters > 0 ? round(($total_votes / $total_voters) * 100, 1) : 0; ?>%</div>
                    </div>
                    <div class="text-center">
                        <div class="text-xs font-bold text-gray-400 uppercase mb-1">Status</div>
                        <div class="text-xl font-bold text-green-600 uppercase">Certified</div>
                    </div>
                </div>

                <div class="space-y-8">
                    <?php foreach ($results_by_position as $position): ?>
                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="text-xl font-black text-gray-900 mb-4"><?php echo htmlspecialchars($position['title']); ?></h3>
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="text-[10px] font-bold text-black uppercase tracking-widest border-b border-gray-50">
                                        <th class="py-3 px-4">Rank</th>
                                        <th class="py-3 px-4">Candidate</th>
                                        <th class="py-3 px-4 text-right">Votes</th>
                                        <th class="py-3 px-4 text-right">Share (%)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($position['candidates'] as $index => $candidate): ?>
                                        <tr class="border-b border-gray-50/50">
                                            <td class="py-4 px-4 font-bold text-gray-500"><?php echo $index + 1; ?></td>
                                            <td class="py-4 px-4 font-bold text-gray-900"><?php echo htmlspecialchars($candidate['name']); ?></td>
                                            <td class="py-4 px-4 font-bold text-gray-900 text-right"><?php echo number_format($candidate['vote_count']); ?></td>
                                            <td class="py-4 px-4 font-bold text-blue-600 text-right"><?php echo $candidate['percentage']; ?>%</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-24 border-t-2 border-gray-100 pt-12 flex justify-between">
                    <div class="w-48 text-center pt-2 border-t border-gray-200">
                        <p class="text-[10px] font-bold text-black uppercase">Admin Signature</p>
                    </div>
                    <div class="w-48 text-center pt-2 border-t border-gray-200">
                        <p class="text-[10px] font-bold text-black uppercase">System Verification</p>
                    </div>
                </div>
            </div>
            
            <footer class="mt-20 text-center no-print">
                <p class="text-[10px] font-bold text-black uppercase tracking-widest">GTvote Live Election Results Tracking System</p>
                <p class="text-[10px] text-gray-300 mt-1">Refreshed: <span id="last-updated-text"></span></p>
            </footer>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const timeString = now.toLocaleString();
            
            if (document.getElementById('last-updated-text')) {
                document.getElementById('last-updated-text').textContent = timeString;
            }
            if (document.getElementById('print-date')) {
                document.getElementById('print-date').textContent = timeString;
            }
        });
    </script>
    <!-- Help Modal -->
    <div id="helpModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[250] hidden items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden animate-fade-in">
            <div class="p-8 border-b border-gray-50 flex items-center justify-between bg-[#1e54cc] text-white">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                        <i class="fas fa-info-circle text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Voting Guide</h3>
                        <p class="text-xs text-blue-100 font-medium">System Help & Instructions</p>
                    </div>
                </div>
                <button onclick="hideHelpModal()" class="text-white/60 hover:text-[#5e6165] transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-8 space-y-6 max-h-[60vh] overflow-y-auto custom-scrollbar">
                <div>
                    <h4 class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 bg-[#1e54cc] rounded-full"></span> Voting Process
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
                        <span class="w-1.5 h-1.5 bg-[#1e54cc] rounded-full"></span> Admin Responsibilities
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
        function showHelpModal() {
            document.getElementById('helpModal').classList.remove('hidden');
            document.getElementById('helpModal').classList.add('flex');
        }

        function hideHelpModal() {
            document.getElementById('helpModal').classList.add('hidden');
            document.getElementById('helpModal').classList.remove('flex');
        }

        function showNotifications() { /* replaced by admin_notifications_bell.php */ }
    </script>
</body>

</html>
