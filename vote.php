<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user is admin (user_id = 0) - admins cannot vote
if ($_SESSION['user_id'] == 0 || (isset($_SESSION['role']) && $_SESSION['role'] === 'admin')) {
    header('Location: admin-dashboard.php?error=admin_cannot_vote');
    exit();
}

// Verify that the user_id exists in the users table
$user_id = $_SESSION['user_id'];
$check_user = $conn->prepare("SELECT id, role, is_approved FROM users WHERE id = ?");
$check_user->bind_param('i', $user_id);
$check_user->execute();
$user_record = $check_user->get_result()->fetch_assoc();
$user_exists = $user_record !== null;
$check_user->close();

if (!$user_exists) {
    // User ID in session doesn't exist in database - force logout
    session_destroy();
    header('Location: login.php?error=invalid_session');
    exit();
}

$approval_status = isset($user_record['is_approved']) ? (int) $user_record['is_approved'] : 1;
if ($approval_status !== 1) {
    session_destroy();
    header('Location: login.php?error=account_pending_approval');
    exit();
}

$message = '';
$message_type = '';
$user_id = $_SESSION['user_id'];

// Check if elections table has is_active column
$check_election_active = $conn->query("SHOW COLUMNS FROM elections LIKE 'is_active'");
$has_election_active_column = ($check_election_active && $check_election_active->num_rows > 0);

// Check if positions table has election_id column
$check_position_election = $conn->query("SHOW COLUMNS FROM positions LIKE 'election_id'");
$has_position_election_column = ($check_position_election && $check_position_election->num_rows > 0);

// Read public result visibility setting
$show_results = true;
$settings_check = $conn->query("SHOW TABLES LIKE 'system_settings'");
if ($settings_check && $settings_check->num_rows > 0) {
    $setting_row = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'show_results' LIMIT 1")->fetch_assoc();
    if ($setting_row) {
        $raw_value = trim((string) $setting_row['setting_value']);
        $show_results = in_array($raw_value, ['1', 'true', 'on', 'yes'], true);
    }
}

// Check which positions the user has already voted for
$voted_positions = [];
$check_votes = $conn->prepare("SELECT position_id FROM votes WHERE user_id = ?");
$check_votes->bind_param('i', $user_id);
$check_votes->execute();
$vote_result = $check_votes->get_result();
while ($row = $vote_result->fetch_assoc()) {
    $voted_positions[] = $row['position_id'];
}
$check_votes->close();

// Live tally has been removed from vote page. Results are not loaded here.

// Check if user has voted for all positions (considering election active status)
if ($has_position_election_column && $has_election_active_column) {
    $total_positions_query = "
            SELECT COUNT(*) as count 
            FROM positions p 
            LEFT JOIN elections e ON p.election_id = e.id
            WHERE p.is_active = 1 
            AND (e.is_active = 1 OR e.is_active IS NULL)
            AND (e.start_date <= NOW() OR e.start_date IS NULL)
            AND (e.end_date >= NOW() OR e.end_date IS NULL)
        ";
}
else {
    $total_positions_query = "SELECT COUNT(*) as count FROM positions WHERE is_active = 1";
}

$total_positions = $conn->query($total_positions_query)->fetch_assoc()['count'];
$has_voted_all = count($voted_positions) >= $total_positions;

// Check if ALL elections the user voted in have ended (no active elections remaining)
$any_election_ended = false;
$active_check = $conn->query("
    SELECT COUNT(*) as cnt 
    FROM elections e
    JOIN positions p ON p.election_id = e.id
    WHERE p.is_active = 1
    AND e.is_active = 1
    AND e.end_date > NOW()
    AND e.start_date <= NOW()
");
if ($active_check) {
    $active_count = $active_check->fetch_assoc()['cnt'];
    $any_election_ended = ($active_count == 0);
}

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $votes_submitted = 0;
    $votes_updated = 0;
    $errors = [];
    $processed_positions = [];

    // Get all active positions (considering election active status)
    if ($has_position_election_column && $has_election_active_column) {
        $active_positions_query = "
            SELECT p.id 
            FROM positions p 
            LEFT JOIN elections e ON p.election_id = e.id
            WHERE p.is_active = 1 
            AND (e.is_active = 1 OR e.is_active IS NULL)
            AND (e.start_date <= NOW() OR e.start_date IS NULL)
            AND (e.end_date >= NOW() OR e.end_date IS NULL)
        ";
    }
    else {
        $active_positions_query = "SELECT id FROM positions WHERE is_active = 1";
    }
    $positions_result = $conn->query($active_positions_query);

    while ($position = $positions_result->fetch_assoc()) {
        $position_id = $position['id'];
        $candidate_key = 'candidate_' . $position_id;

        if (isset($_POST[$candidate_key]) && !empty($_POST[$candidate_key])) {
            $candidate_id = intval($_POST[$candidate_key]);
            $processed_positions[] = $position_id;

            // Verify candidate exists and belongs to this position
            $verify_candidate = $conn->prepare("SELECT id FROM candidates WHERE id = ? AND position_id = ?");
            $verify_candidate->bind_param('ii', $candidate_id, $position_id);
            $verify_candidate->execute();
            $candidate_exists = $verify_candidate->get_result()->num_rows > 0;

            if ($candidate_exists) {
                // Check if user already voted for this position
                $existing_vote = $conn->prepare("SELECT id FROM votes WHERE user_id = ? AND position_id = ?");
                $existing_vote->bind_param('ii', $user_id, $position_id);
                $existing_vote->execute();
                $has_existing_vote = $existing_vote->get_result()->num_rows > 0;
                $existing_vote->close();

                if ($has_existing_vote) {
                    // Update existinGTvote
                    $update_stmt = $conn->prepare("UPDATE votes SET candidate_id = ? WHERE user_id = ? AND position_id = ?");
                    $update_stmt->bind_param('iii', $candidate_id, $user_id, $position_id);
                    if ($update_stmt->execute()) {
                        $votes_updated++;
                        // Update voted_positions array
                        if (!in_array($position_id, $voted_positions)) {
                            $voted_positions[] = $position_id;
                        }
                    }
                    else {
                        $errors[] = "Error updating vote for position ID $position_id";
                    }
                    $update_stmt->close();
                }
                else {
                    // Insert new vote
                    $vote_stmt = $conn->prepare("INSERT INTO votes (user_id, candidate_id, position_id) VALUES (?, ?, ?)");
                    $vote_stmt->bind_param('iii', $user_id, $candidate_id, $position_id);
                    if ($vote_stmt->execute()) {
                        $votes_submitted++;
                        $voted_positions[] = $position_id; // Add to voted positions
                    }
                    else {
                        $errors[] = "Error recording vote for position ID $position_id";
                    }
                    $vote_stmt->close();
                }
            }
            else {
                $errors[] = "Invalid candidate selection for position ID $position_id";
            }
            $verify_candidate->close();
        }
    }

    // Build success message
    $total_processed = $votes_submitted + $votes_updated;
    if ($total_processed > 0) {
        $message_parts = [];
        if ($votes_submitted > 0) {
            $message_parts[] = "recorded $votes_submitted new vote(s)";
        }
        if ($votes_updated > 0) {
            $message_parts[] = "updated $votes_updated existinGTvote(s)";
        }
        $message = "Successfully " . implode(" and ", $message_parts) . "!";
        $message_type = 'success';
        $has_voted_all = count($voted_positions) >= $total_positions;
    }

    if (!empty($errors)) {
        $message .= (!empty($message) ? ' ' : '') . 'Errors: ' . implode(', ', $errors);
        $message_type = 'error';
    }

    if ($total_processed == 0 && empty($errors)) {
        $message = 'Please select candidates for the positions you want to vote for.';
        $message_type = 'error';
    }
}

// Fetch all positions with their candidates and current votes
$positions_with_candidates = [];

// Build query based on available columns
if ($has_position_election_column && $has_election_active_column) {
    // Full query with election active status check
    $positions_query = "
        SELECT p.id, p.title, p.description, p.display_order,
               e.id as election_id, e.title as election_title, e.description as election_description, e.end_date as election_end
        FROM positions p 
        LEFT JOIN elections e ON p.election_id = e.id
        WHERE p.is_active = 1 
        AND (e.is_active = 1 OR e.is_active IS NULL)
        AND (e.start_date <= NOW() OR e.start_date IS NULL)
        AND (e.end_date >= NOW() OR e.end_date IS NULL)
        ORDER BY e.id, p.display_order, p.title
    ";
}
elseif ($has_position_election_column) {
    // Query with election relationship but no active status check
    $positions_query = "
        SELECT p.id, p.title, p.description, p.display_order,
               e.id as election_id, e.title as election_title, e.description as election_description, e.end_date as election_end
        FROM positions p 
        LEFT JOIN elections e ON p.election_id = e.id
        WHERE p.is_active = 1 
        AND (e.start_date <= NOW() OR e.start_date IS NULL)
        AND (e.end_date >= NOW() OR e.end_date IS NULL)
        ORDER BY e.id, p.display_order, p.title
    ";
}
else {
    // Fallback query for simple position structure
    $positions_query = "
        SELECT p.id, p.title, p.description, p.display_order,
               NULL as election_id, NULL as election_title, NULL as election_description, NULL as election_end
        FROM positions p 
        WHERE p.is_active = 1 
        ORDER BY p.display_order, p.title
    ";
}

$positions_result = $conn->query($positions_query);

if ($positions_result) {
    while ($position = $positions_result->fetch_assoc()) {
        $position_id = $position['id'];

        // Get candidates for this position
        $candidates_query = $conn->prepare("SELECT * FROM candidates WHERE position_id = ? ORDER BY name");
        $candidates_query->bind_param('i', $position_id);
        $candidates_query->execute();
        $candidates_result = $candidates_query->get_result();

        $candidates = [];
        while ($candidate = $candidates_result->fetch_assoc()) {
            $candidates[] = $candidate;
        }

        // Attach live or ended result data for this position
        // Get user's current vote for this position
        $current_vote_query = $conn->prepare("SELECT candidate_id FROM votes WHERE user_id = ? AND position_id = ?");
        $current_vote_query->bind_param('ii', $user_id, $position_id);
        $current_vote_query->execute();
        $current_vote_result = $current_vote_query->get_result();
        $current_vote = $current_vote_result->num_rows > 0 ? $current_vote_result->fetch_assoc()['candidate_id'] : null;
        $current_vote_query->close();

        $position['candidates'] = $candidates;
        $position['has_voted'] = in_array($position_id, $voted_positions);
        $position['current_vote'] = $current_vote;
        $positions_with_candidates[] = $position;

        $candidates_query->close();
    }
}

// ── Active elections preview (for the "Election Info" banner/modal) ──────────
$active_elections_preview = [];
if ($has_election_active_column) {
    $el_query = $conn->query("
        SELECT id, title, description, start_date, end_date
        FROM elections
        WHERE is_active = 1
          AND start_date <= NOW()
          AND end_date   >= NOW()
        ORDER BY start_date ASC
    ");
    if ($el_query) {
        while ($el = $el_query->fetch_assoc()) {
            // Fetch positions + candidates for this election
            $pos_stmt = $conn->prepare("
                SELECT p.id, p.title, p.description, p.display_order
                FROM positions p
                WHERE p.election_id = ? AND p.is_active = 1
                ORDER BY p.display_order, p.title
            ");
            $pos_stmt->bind_param('i', $el['id']);
            $pos_stmt->execute();
            $pos_result = $pos_stmt->get_result();
            $el_positions = [];
            while ($ep = $pos_result->fetch_assoc()) {
                // Candidates for this position
                $cand_stmt = $conn->prepare("SELECT id, name, description, image FROM candidates WHERE position_id = ? ORDER BY name");
                $cand_stmt->bind_param('i', $ep['id']);
                $cand_stmt->execute();
                $cands = $cand_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $cand_stmt->close();
                $ep['candidates'] = $cands;
                $el_positions[] = $ep;
            }
            $pos_stmt->close();
            $el['positions'] = $el_positions;
            $active_elections_preview[] = $el;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Confetti Canvas */
        #confetti-canvas {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            pointer-events: none;
            z-index: 9999;
        }

        /* ── Compact Candidate Grid ── */
        .candidate-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 0.75rem;
        }
        @media (min-width: 640px) {
            .candidate-grid { grid-template-columns: repeat(auto-fill, minmax(155px, 1fr)); gap: 0.875rem; }
        }
        @media (min-width: 1024px) {
            .candidate-grid { grid-template-columns: repeat(auto-fill, minmax(168px, 1fr)); gap: 1rem; }
        }

        /* Compact voter card */
        .voter-card {
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 0.875rem 0.625rem 0.75rem;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 0.5rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .voter-card:hover {
            border-color: #93c5fd;
            box-shadow: 0 6px 18px -4px rgba(37, 99, 235, 0.14);
            transform: translateY(-2px);
        }
        .voter-card.selected {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 6px 18px -4px rgba(37, 99, 235, 0.22);
        }
        .voter-card .vc-avatar {
            width: 64px; height: 64px;
            border-radius: 50%;
            overflow: hidden;
            background: #f1f5f9;
            border: 2px solid #e2e8f0;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .voter-card.selected .vc-avatar {
            border-color: #93c5fd;
        }
        .voter-card .vc-avatar img {
            width: 100%; height: 100%; object-fit: cover;
        }
        .voter-card .vc-name {
            font-size: 0.8rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
            overflow-wrap: break-word;
        }
        .voter-card .vc-desc {
            font-size: 0.7rem;
            color: #64748b;
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .voter-card .vc-check {
            position: absolute;
            top: 6px; right: 6px;
            width: 20px; height: 20px;
            background: #2563eb;
            border-radius: 50%;
            display: none;
            align-items: center; justify-content: center;
            color: white;
            font-size: 0.6rem;
        }
        .voter-card.selected .vc-check { display: flex; }

        /* ── Election info panel ── */
        .election-banner-card {
            /* kept for potential future use, not rendered currently */
        }
        /* Preview candidate mini-card inside the inline panel */
        .preview-cand {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            padding: 0.5rem 0.625rem;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
        }
        .preview-cand-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            overflow: hidden;
            background: #e2e8f0;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .preview-cand-avatar img { width: 100%; height: 100%; object-fit: cover; }
    </style>
</head>

<body class="bg-gray-50 min-h-screen text-slate-800 font-sans">
    <!-- Confetti Canvas -->
    <canvas id="confetti-canvas"></canvas>

    <!-- Professional App Bar -->
    <nav class="pro-nav w-full py-4 px-4 sm:px-6 md:px-12 flex items-center justify-between overflow-hidden">
        <!-- Logo -->
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center shadow-md flex-shrink-0">
                <i class="fas fa-vote-yea text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-900 leading-tight tracking-tight">GTvote</h1>
                <p class="text-xs text-slate-500 font-semibold tracking-wide uppercase">Official Ballot System</p>
            </div>
        </div>

        <!-- Right side: desktop extras + always-visible action buttons -->
        <div class="flex items-center gap-2 sm:gap-4">
            <!-- Desktop only: user & progress -->
            <div class="hidden md:flex flex-col items-end">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none mb-1">Authenticated As</p>
                <span class="text-sm font-bold text-slate-800">
                    <?php echo htmlspecialchars($_SESSION['username']); ?>
                </span>
            </div>
            <div class="hidden md:block h-8 w-px bg-slate-200"></div>
            <div class="hidden md:block text-right">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none mb-1">Ballot Progress</p>
                <div class="flex items-center gap-2">
                    <span class="text-sm font-bold text-slate-900 vote-progress-text">
                        <?php echo count($voted_positions); ?> / <?php echo $total_positions; ?>
                    </span>
                    <i class="fas fa-check-circle text-emerald-500 text-sm"></i>
                </div>
            </div>
            <div class="hidden md:block h-8 w-px bg-slate-200"></div>

            <!-- Always visible: profile & logout buttons -->
            <a href="profile.php" class="text-slate-400 hover:text-blue-600 transition-colors bg-slate-100 hover:bg-blue-50 p-2 rounded-lg border border-transparent hover:border-blue-100">
                <i class="fas fa-user-circle text-lg"></i>
            </a>
            <a href="logout.php" class="text-slate-400 hover:text-red-600 transition-colors bg-slate-100 hover:bg-red-50 p-2 rounded-lg border border-transparent hover:border-red-100">
                <i class="fas fa-sign-out-alt text-lg"></i>
            </a>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto py-10 px-4 md:px-8">

        <!-- Welcome Section -->
        <div class="mb-12">
            <h2 class="text-3xl font-bold text-slate-900 mb-2 tracking-tight">Official Election Ballot</h2>
            <p class="text-base text-slate-600 max-w-2xl mb-6 leading-relaxed">
                <?php if ($has_voted_all): ?>
                    You have successfully voted for all available positions. You may review or alter your selections below and resubmit if necessary.
                <?php else: ?>
                    Please review the candidates below carefully. Make your selection for each open position to complete your ballot.
                <?php endif; ?>
            </p>

            <?php if (!$has_voted_all): ?>
                <!-- Clean Progress Bar -->
                <div class="max-w-xl bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-widest">Completion</span>
                        <span class="text-xs font-bold text-emerald-600" id="top-progress-text">
                            <?php echo count($voted_positions); ?> of <?php echo $total_positions; ?> Positions
                        </span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full transition-all duration-500 ease-out" id="top-progress-bar"
                            style="width: <?php echo $total_positions > 0 ? (count($voted_positions) / $total_positions) * 100 : 0; ?>%">
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php
        // Countdown: get the earliest end_date from active elections
        $countdown_end = null;
        foreach ($positions_with_candidates as $p) {
            if (!empty($p['election_end'])) {
                if (!$countdown_end || strtotime($p['election_end']) < strtotime($countdown_end)) {
                    $countdown_end = $p['election_end'];
                }
            }
        }
        if ($countdown_end && strtotime($countdown_end) > time()):
        ?>
        <div class="mb-8 bg-white border border-slate-200 rounded-xl p-5 shadow-sm flex flex-wrap items-center gap-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-clock text-orange-600"></i>
                </div>
                <div>
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Voting closes in</p>
                    <p class="text-sm font-bold text-slate-600"><?php echo date('M j, Y g:i A', strtotime($countdown_end)); ?></p>
                </div>
            </div>
            <div class="flex gap-3" id="countdown-timer">
                <?php foreach (['days','hours','mins','secs'] as $unit): ?>
                <div class="text-center">
                    <div class="text-2xl font-black text-slate-900 w-14 h-14 bg-slate-100 rounded-xl flex items-center justify-center" id="cd-<?php echo $unit; ?>">--</div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1"><?php echo $unit; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <script>
        (function() {
            const end = new Date("<?php echo date('Y-m-d\TH:i:s', strtotime($countdown_end)); ?>").getTime();
            function tick() {
                const now = Date.now();
                const diff = end - now;
                if (diff <= 0) {
                    document.getElementById('countdown-timer').innerHTML = '<span class="text-red-600 font-black text-sm">Voting has closed.</span>';
                    return;
                }
                const d = Math.floor(diff / 86400000);
                const h = Math.floor((diff % 86400000) / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                document.getElementById('cd-days').textContent  = String(d).padStart(2,'0');
                document.getElementById('cd-hours').textContent = String(h).padStart(2,'0');
                document.getElementById('cd-mins').textContent  = String(m).padStart(2,'0');
                document.getElementById('cd-secs').textContent  = String(s).padStart(2,'0');
            }
            tick();
            setInterval(tick, 1000);
        })();
        </script>
        <?php endif; ?>

        <?php if (!empty($message)): ?>
            <div
                class="mb-8 p-6 rounded-2xl shadow-xl border-l-8 <?php echo $message_type === 'success' ? 'bg-white border-blue-500' : 'bg-white border-red-500'; ?>">
                <div class="flex items-center">
                    <i
                        class="<?php echo $message_type === 'success' ? 'fas fa-check-circle text-blue-500' : 'fas fa-exclamation-triangle text-red-500'; ?> text-3xl mr-4"></i>
                    <p class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($message); ?></p>
                </div>
            </div>
        <?php
endif; ?>


        <?php if (!$has_voted_all && !empty($positions_with_candidates)): ?>
            <form action="vote.php" method="POST" id="voting-form" class="space-y-8">
                <?php $last_election_id = null; ?>
                <?php foreach ($positions_with_candidates as $position): ?>
                    <?php if ($position['election_id'] !== $last_election_id && !empty($position['election_title'])): ?>
                    <!-- Election Header Bar — shown once per election group -->
                    <div class="rounded-xl overflow-hidden shadow-sm -mb-4">
                        <div class="bg-gradient-to-r from-slate-900 to-blue-900 px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold text-blue-300 uppercase tracking-widest mb-0.5">Active Election</p>
                                <h3 class="text-base font-bold text-white leading-tight"><?php echo htmlspecialchars($position['election_title']); ?></h3>
                                <?php if (!empty($position['election_description'])): ?>
                                <p class="text-xs text-blue-200 mt-0.5"><?php echo htmlspecialchars($position['election_description']); ?></p>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($position['election_end'])): ?>
                            <div class="text-right shrink-0">
                                <p class="text-[10px] font-bold text-blue-300 uppercase tracking-widest">Closes</p>
                                <p class="text-sm font-bold text-white"><?php echo date('M j, Y', strtotime($position['election_end'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php $last_election_id = $position['election_id']; ?>
                    <?php endif; ?>
                    <div id="position-<?php echo $position['id']; ?>"
                        class="bg-white rounded-xl p-6 md:p-8 mb-8 border border-slate-200 shadow-sm <?php echo $position['has_voted'] ? 'opacity-80' : ''; ?> scroll-mt-24">
                        <div class="flex flex-col md:flex-row md:items-center justify-between border-b border-slate-100 pb-4 mb-6">
                            <div class="mb-4 md:mb-0">
                                <h2 class="text-2xl font-bold text-slate-900 mb-1 flex items-center tracking-tight">
                                    <div class="mr-3 w-8 h-8 rounded bg-slate-100 flex items-center justify-center">
                                        <i class="fas fa-user-tie text-slate-500 text-sm"></i>
                                    </div>
                                    <?php echo htmlspecialchars($position['title']); ?>
                                </h2>
                                <?php if (!empty($position['description'])): ?>
                                    <p class="text-slate-500 text-sm ml-11"><?php echo htmlspecialchars($position['description']); ?>
                                    </p>
                                <?php endif; ?>
                                                    </div>
                            <div class="text-center md:text-right">
                                <?php if ($position['has_voted']): ?>
                                    <div class="inline-flex items-center px-6 py-3 bg-blue-100 rounded-full">
                                        <i class="fas fa-check-circle text-blue-600 mr-2"></i>
                                        <span class="text-sm font-bold text-blue-700">Vote Cast</span>
                                    </div>
                                <?php
        else: ?>
                                    <div class="inline-flex items-center px-6 py-3 bg-orange-100 rounded-full">
                                        <i class="fas fa-clock text-orange-600 mr-2"></i>
                                        <span class="text-sm font-bold text-orange-700">Pending</span>
                                    </div>
                                <?php
        endif; ?>
                            </div>
                        </div>

                        <?php if (!$position['has_voted'] && !empty($position['candidates'])): ?>
                            <div class="mb-6">
                                <p class="text-gray-500 text-sm font-bold uppercase tracking-widest flex items-center ml-1">
                                    Choose your candidate
                                </p>
                            </div>
                            <!-- Compact Candidate Grid -->
                            <div class="candidate-grid">
                                <?php foreach ($position['candidates'] as $candidate): ?>
                                    <label class="voter-card <?php echo ($position['current_vote'] == $candidate['id']) ? 'selected' : ''; ?>">
                                        <input type="radio"
                                            name="candidate_<?php echo $position['id']; ?>"
                                            value="<?php echo $candidate['id']; ?>"
                                            class="hidden candidate-radio"
                                            onclick="selectCard(this)"
                                            <?php echo ($position['current_vote'] == $candidate['id']) ? 'checked' : ''; ?>>

                                        <!-- Checkmark badge -->
                                        <div class="vc-check">
                                            <i class="fas fa-check"></i>
                                        </div>

                                        <!-- Avatar -->
                                        <div class="vc-avatar">
                                            <?php if (!empty($candidate['image']) && file_exists($candidate['image'])): ?>
                                                <img src="<?php echo htmlspecialchars($candidate['image']); ?>"
                                                     alt="<?php echo htmlspecialchars($candidate['name']); ?>">
                                            <?php else: ?>
                                                <span class="text-slate-400 font-bold text-xl"><?php echo strtoupper(substr($candidate['name'], 0, 1)); ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Name & Bio -->
                                        <p class="vc-name"><?php echo htmlspecialchars($candidate['name']); ?></p>
                                        <?php if (!empty($candidate['description'])): ?>
                                            <p class="vc-desc"><?php echo htmlspecialchars($candidate['description']); ?></p>
                                        <?php endif; ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php
        elseif ($position['has_voted']): ?>
                            <div class="text-center py-8">
                                <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                                <p class="text-gray-600">You have already voted for this position.</p>
                            </div>
                        <?php
        else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-users-slash text-4xl text-gray-300 mb-4"></i>
                                <p class="text-gray-600">No candidates available for this position.</p>
                            </div>
                        <?php
        endif; ?>
                    </div>
                <?php
    endforeach; ?>

                <div class="mt-12 bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
                     <div id="mobile-selections" class="md:hidden grid grid-cols-2 gap-3 mb-6 pb-6 border-b border-slate-100">
                         <?php foreach ($positions_with_candidates as $position):
                             if (!empty($position['current_vote'])):
                                 $selected = null;
                                 foreach ($position['candidates'] as $candidate) {
                                     if ($candidate['id'] == $position['current_vote']) {
                                         $selected = $candidate;
                                         break;
                                     }
                                 }
                                 if ($selected): ?>
                             <div class="pro-card p-2 flex flex-col items-center text-center">
                                 <div class="w-12 h-12 rounded-full overflow-hidden bg-slate-100 flex items-center justify-center mb-1">
                                     <?php if (!empty($selected['image']) && file_exists($selected['image'])): ?>
                                         <img src="<?=htmlspecialchars($selected['image'])?>" alt="<?=htmlspecialchars($selected['name'])?>" class="w-full h-full object-cover">
                                     <?php else: ?>
                                         <span class="text-slate-400 font-bold text-lg"><?= strtoupper(substr($selected['name'],0,1)) ?></span>
                                     <?php endif; ?>
                                 </div>
                                 <span class="text-xs font-medium text-slate-800 truncate"><?= htmlspecialchars($selected['name']) ?></span>
                             </div>
                         <?php endif; ?>
                         <?php endif; endforeach; ?>
                     </div>
                    <div class="flex flex-col md:flex-row items-center justify-between">
                        <div class="mb-6 md:mb-0">
                            <h3 class="text-base font-bold text-slate-800 mb-1">Ready to complete your ballot?</h3>
                            <p class="text-sm text-slate-500 vote-progress-text">
                                You have selected <span class="font-bold text-slate-700"><?php echo count($voted_positions); ?></span> out of <?php echo $total_positions; ?> positions.
                            </p>
                        </div>
                        <button type="submit" class="pro-btn w-full md:w-auto">
                            <i class="fas fa-paper-plane mr-2"></i> Confirm & Submit Ballot
                        </button>
                    </div>
                </div>
            </form>
        <?php
elseif (empty($positions_with_candidates) && $any_election_ended && $show_results): ?>
            <div class="position-card p-12 rounded-2xl shadow-xl text-center">
                <div class="w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-chart-bar text-4xl text-blue-600"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Election Results Are Available</h2>
                <p class="text-gray-600 mb-8 max-w-md mx-auto">The election has ended and public results are enabled. You can view the official results now.</p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="results.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-all">
                        <i class="fas fa-chart-bar mr-3"></i>View Results
                    </a>
                    <a href="index.php" class="bg-red-600 hover:bg-red-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-all">
                        <i class="fas fa-home mr-3"></i>Return Home
                    </a>
                </div>
            </div>
        <?php
elseif (empty($positions_with_candidates) && $any_election_ended && !$show_results): ?>
            <div class="position-card p-12 rounded-2xl shadow-xl text-center">
                <div class="w-24 h-24 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-eye-slash text-4xl text-yellow-600"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Results Hidden</h2>
                <p class="text-gray-600 mb-8 max-w-md mx-auto">The election is complete, but public results are currently hidden. Please check back later or contact an administrator.</p>
                <a href="index.php" class="bg-red-600 hover:bg-red-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-all">
                    <i class="fas fa-home mr-3"></i>Return Home
                </a>
            </div>
        <?php
elseif (empty($positions_with_candidates)): ?>
            <div class="position-card p-12 rounded-2xl shadow-xl text-center">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-users-slash text-4xl text-gray-400"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-4">No Elections Available</h2>
                <p class="text-gray-600 mb-8 max-w-md mx-auto">There are currently no active positions or candidates in the system. Please contact an administrator to set up elections.</p>
                <a href="index.php" class="bg-red-600 hover:bg-red-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-all">
                    <i class="fas fa-home mr-3"></i>Return Home
                </a>
            </div>
        <?php
elseif ($has_voted_all): ?>
            <div class="position-card p-12 rounded-2xl shadow-xl text-center">
                <div
                    class="w-24 h-24 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-full flex items-center justify-center mx-auto mb-8 shadow-2xl border-4 border-white">
                    <i class="fas fa-check-circle text-4xl text-white"></i>
                </div>
                <h2 class="text-4xl font-bold text-gray-900 mb-6">Voting Complete!</h2>
                <p class="text-xl text-gray-600 mb-8 max-w-md mx-auto">Thank you for participating in the elections. All
                    your votes have been securely recorded.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-2xl mx-auto mb-8">
                    <div class="bg-green-50/80 backdrop-blur-lg border border-green-200 rounded-xl p-6">
                        <div class="flex items-center justify-center mb-3">
                            <i class="fas fa-chart-pie text-green-600 text-2xl"></i>
                        </div>
                        <h3 class="text-green-800 font-bold mb-2">Voting Summary</h3>
                        <p class="text-green-700 text-sm">
                            Successfully voted for <?php echo count($voted_positions); ?> out of
                            <?php echo $total_positions; ?> positions
                        </p>
                    </div>

                    <div class="bg-blue-50/80 backdrop-blur-lg border border-blue-200 rounded-xl p-6">
                        <div class="flex items-center justify-center mb-3">
                            <i class="fas fa-clock text-blue-600 text-2xl"></i>
                        </div>
                        <h3 class="text-blue-800 font-bold mb-2">What's Next</h3>
                        <p class="text-blue-700 text-sm">
                            Results will be announced after the voting period ends
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="index.php" class="bg-red-600 hover:bg-red-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg transition-all">
                        <i class="fas fa-home mr-3"></i>Return Home
                    </a>
                    <?php if ($any_election_ended && $show_results): ?>
                    <a href="results.php" class="bg-blue-600 text-white font-bold py-4 px-8 rounded-xl shadow-lg hover:bg-blue-700 transition-all">
                        <i class="fas fa-chart-bar mr-3"></i>View Results
                    </a>
                    <?php endif; ?>
                    <?php if ($any_election_ended && !$show_results): ?>
                    <div class="px-4 py-4 rounded-xl bg-yellow-50 border border-yellow-200 text-yellow-700 text-sm font-semibold">
                        Results are not publicly visible yet.
                    </div>
                    <?php endif; ?>
                    <button onclick="window.print()"
                        class="bg-white border-2 border-gray-300 text-gray-700 font-bold py-4 px-8 rounded-xl hover:bg-gray-50 transition-all duration-300 shadow-lg">
                        <i class="fas fa-print mr-3"></i>Print Receipt
                    </button>
                </div>
            </div>
        <?php
endif; ?>

    </div>

    <script>
        function selectCard(radio) {
            const radioName = radio.name;
            const positionCards = document.querySelectorAll(`input[name="${radioName}"]`);

            positionCards.forEach(r => {
                const card = r.closest('.voter-card');
                if (card) card.classList.remove('selected');
            });

            const selectedCard = radio.closest('.voter-card');
            if (selectedCard) selectedCard.classList.add('selected');

            updateVoteCounter();
        }

        // Update vote counter
        function updateVoteCounter() {
            const selectedVotes = document.querySelectorAll('input[type="radio"]:checked').length;
            const totalPositions = <?php echo $total_positions; ?>;
            const progress = totalPositions > 0 ? (selectedVotes / totalPositions) * 100 : 0;

            const progressBar = document.getElementById('top-progress-bar');
            if (progressBar) progressBar.style.width = `${progress}%`;

            const progressTexts = document.querySelectorAll('.vote-progress-text');
            progressTexts.forEach(el => {
                if(el.tagName.toLowerCase() === 'span') {
                    el.innerText = `${selectedVotes} / ${totalPositions}`;
                } else {
                    el.innerHTML = `You have selected <span class="font-bold text-slate-700">${selectedVotes}</span> out of ${totalPositions} positions.`;
                }
            });
        }

        // ── Election Preview Modal ──
        // (No modal — election info is displayed inline above the ballot)

        // Simple Confetti Implementation
        function triggerConfetti() {
            const canvas = document.getElementById('confetti-canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;

            let particles = [];
            const colors = ['#2563eb', '#4f46e5', '#10b981', '#f59e0b', '#ef4444'];

            for (let i = 0; i < 150; i++) {
                particles.push({
                    x: Math.random() * canvas.width,
                    y: Math.random() * canvas.height - canvas.height,
                    size: Math.random() * 8 + 4,
                    color: colors[Math.floor(Math.random() * colors.length)],
                    speed: Math.random() * 3 + 2,
                    angle: Math.random() * 6.28,
                    spin: Math.random() * 0.2 - 0.1
                });
            }

            function animate() {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                let alive = false;
                particles.forEach(p => {
                    p.y += p.speed;
                    p.x += Math.sin(p.angle) * 2;
                    p.angle += p.spin;
                    
                    ctx.fillStyle = p.color;
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle);
                    ctx.fillRect(-p.size/2, -p.size/2, p.size, p.size);
                    ctx.restore();

                    if (p.y < canvas.height) alive = true;
                });

                if (alive) requestAnimationFrame(animate);
                else ctx.clearRect(0, 0, canvas.width, canvas.height);
            }
            animate();
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function () {
            // Pre-select existing votes
            document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
                const card = radio.closest('.voter-card');
                if (card) card.classList.add('selected');
            });

            updateVoteCounter();

            <?php if ($message_type === 'success'): ?>
                triggerConfetti();
            <?php endif; ?>
        });
    </script>
</body>

</html>
