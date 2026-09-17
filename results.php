<?php
require_once 'db.php';

$conn->query("CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES ('show_results', '1')");

// Read results visibility from system_settings table
$show_results = true; // default
$settings_check = $conn->query("SHOW TABLES LIKE 'system_settings'");
if ($settings_check && $settings_check->num_rows > 0) {
    $setting_row = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'show_results' LIMIT 1")->fetch_assoc();
    if ($setting_row) {
        $raw_value = trim((string) $setting_row['setting_value']);
        $show_results = in_array($raw_value, ['1', 'true', 'on', 'yes'], true);
    }
}

// Fetch results grouped by position
$results_by_position = [];
$total_votes = 0;
$db_error = null;

$positions_query = "SELECT p.*, e.title as election_title, e.end_date as election_end 
                   FROM positions p 
                   LEFT JOIN elections e ON p.election_id = e.id 
                   WHERE p.is_active = 1
                   ORDER BY p.display_order, p.title";
$positions_result = $conn->query($positions_query);

if ($positions_result) {
    while ($position = $positions_result->fetch_assoc()) {
        $position_id = $position['id'];

        // Get candidates and vote counts for this position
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

        // Calculate percentages for this position
        foreach ($candidates as &$candidate) {
            $candidate['percentage'] = $position_total_votes > 0 ? round(($candidate['vote_count'] / $position_total_votes) * 100, 2) : 0;
            $candidate['is_winner'] = ($candidate['vote_count'] > 0 && $candidate['vote_count'] == max(array_column($candidates, 'vote_count')));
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

// Get total registered voters for context
$voters_result = $conn->query("SELECT COUNT(*) as total FROM users");
$total_voters = $voters_result ? $voters_result->fetch_assoc()['total'] : 0;

// Calculate overall turnout
$turnout_percentage = $total_voters > 0 ? round(($total_votes / $total_voters) * 100, 2) : 0;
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
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --background: #f8fafc;
            --foreground: #0f172a;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--background);
            min-height: 100vh;
            color: var(--foreground);
        }

        /* Mobile white background */
        @media (max-width: 768px) {
            body {
                background: white !important;
            }
        }

        .progress-bar-fill {
            transition: width 1.5s ease-in-out;
            animation: slideIn 1.5s ease-out;
        }

        @keyframes slideIn {
            from {
                width: 0%;
            }
        }

        .candidate-card {
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
        }

        .candidate-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .winner-card {
            background: #ffffff;
            border: 2px solid #fbbf24;
            box-shadow: 0 20px 25px -5px rgba(251, 191, 36, 0.1);
        }

        .winner-badge {
            background: #fbbf24;
            color: #78350f;
            animation: pulse 2s infinite;
        }

        .stats-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        .gradient-text {
            background: linear-gradient(135deg, var(--primary), #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Mobile-specific improvements */
        @media (max-width: 768px) {
            body {
                background: white !important;
                padding: 1rem !important;
            }

            .candidate-card {
                margin-bottom: 1.5rem;
                min-height: fit-content;
                background: white !important;
                backdrop-filter: none;
            }

            .candidate-info-mobile {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .candidate-stats-mobile {
                width: 100%;
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: 0.75rem;
            }

            .position-section {
                margin-bottom: 2rem;
                page-break-after: always;
                background: white !important;
                backdrop-filter: none;
            }

            .mobile-candidate-spacing {
                padding-bottom: 1rem;
                border-bottom: 1px solid #e5e7eb;
            }

            .mobile-candidate-spacing:last-child {
                border-bottom: none;
                padding-bottom: 0;
            }

            .stats-card {
                background: white !important;
            }

            /* Header improvements for mobile */
            .max-w-7xl {
                padding: 0 !important;
            }
        }

        /* Ensure proper mobile viewport */
        @media (max-width: 640px) {
            .candidate-card {
                padding: 1rem;
            }

            .candidate-avatar {
                width: 3rem;
                height: 3rem;
            }

            .candidate-name {
                font-size: 1.125rem;
            }

            .vote-count {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body class="p-4 md:p-8 min-h-screen">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-6 md:mb-12 px-4">
            <h1 class="text-2xl md:text-4xl lg:text-6xl font-black text-gray-900 mb-3 md:mb-4 leading-tight">
                Election Results
            </h1>

            <!-- Overall Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-6 max-w-4xl mx-auto mb-6 md:mb-8">
                <div class="stats-card p-4 md:p-6 rounded-2xl shadow-sm text-gray-900 border-2 border-white">
                    <div class="flex items-center justify-between">
                        <div class="text-left">
                            <p class="text-gray-500 text-xs md:text-sm font-bold uppercase tracking-widest mb-1">Total Votes</p>
                            <p class="text-2xl md:text-4xl font-black text-blue-600"><?php echo number_format($total_votes); ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center">
                            <i class="fas fa-vote-yea text-xl text-blue-500"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card p-4 md:p-6 rounded-2xl shadow-sm text-gray-900 border-2 border-white">
                    <div class="flex items-center justify-between">
                        <div class="text-left">
                            <p class="text-gray-500 text-xs md:text-sm font-bold uppercase tracking-widest mb-1">Registered</p>
                            <p class="text-2xl md:text-4xl font-black text-indigo-600"><?php echo number_format($total_voters); ?></p>
                        </div>
                        <div class="w-12 h-12 bg-indigo-50 rounded-xl flex items-center justify-center">
                            <i class="fas fa-users text-xl text-indigo-500"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card p-4 md:p-6 rounded-2xl shadow-sm text-gray-900 border-2 border-white">
                    <div class="flex items-center justify-between">
                        <div class="text-left">
                            <p class="text-gray-500 text-xs md:text-sm font-bold uppercase tracking-widest mb-1">Turnout</p>
                            <p class="text-2xl md:text-4xl font-black text-rose-600"><?php echo $turnout_percentage; ?>%</p>
                        </div>
                        <div class="w-12 h-12 bg-rose-50 rounded-xl flex items-center justify-center">
                            <i class="fas fa-chart-pie text-xl text-rose-500"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$show_results): ?>
            <!-- Results Not Available -->
            <div class="bg-white/95 backdrop-blur-lg rounded-2xl shadow-xl p-12 text-center">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-clock text-4xl text-gray-400"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Results Coming Soon</h2>
                <p class="text-gray-600 mb-8 max-w-md mx-auto">
                    Election results will be published here once the voting period ends.
                    Please check back later to see the final results.
                </p>
                <a href="index.php"
                    class="bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-bold py-4 px-8 rounded-xl shadow-lg hover:from-blue-700 hover:to-indigo-800 transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-home mr-3"></i>Return Home
                </a>
            </div>

        <?php elseif ($db_error): ?>
            <!-- Database Error -->
            <div class="bg-red-50 border border-red-200 rounded-2xl p-8 text-center">
                <i class="fas fa-exclamation-triangle text-4xl text-red-500 mb-4"></i>
                <h2 class="text-2xl font-bold text-red-800 mb-2">Unable to Load Results</h2>
                <p class="text-red-600"><?php echo htmlspecialchars($db_error); ?></p>
            </div>

        <?php elseif (empty($results_by_position)): ?>
            <!-- No Results -->
            <div class="bg-white/95 backdrop-blur-lg rounded-2xl shadow-xl p-12 text-center">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-inbox text-4xl text-gray-400"></i>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-4">No Results Available</h2>
                <p class="text-gray-600 mb-8">There are currently no active elections or results to display.</p>
                <a href="index.php"
                    class="bg-gradient-to-r from-yellow-400 to-yellow-500 text-white font-bold py-4 px-8 rounded-xl shadow-lg">
                    <i class="fas fa-home mr-3"></i>Return Home
                </a>
            </div>

        <?php else: ?>
            <!-- Results Display -->
            <?php foreach ($results_by_position as $position): ?>
                <div class="position-section bg-white/95 backdrop-blur-lg rounded-2xl shadow-xl mb-8 overflow-hidden">
                    <!-- Position Header -->
                    <div class="bg-gradient-to-br from-blue-600 to-indigo-700 text-white p-6 md:p-8">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-blue-200 text-xs font-bold uppercase tracking-widest mb-1"><?php echo htmlspecialchars($position['election_title'] ?? ''); ?></p>
                                <h2 class="text-2xl md:text-3xl font-black mb-2 tracking-tight"><?php echo htmlspecialchars($position['title']); ?></h2>
                                <?php if (!empty($position['description'])): ?>
                                    <p class="text-blue-100 opacity-90"><?php echo htmlspecialchars($position['description']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="text-right shrink-0 ml-4">
                                <?php
                                $is_ended = !empty($position['election_end']) && strtotime($position['election_end']) < time();
                                ?>
                                <?php if ($is_ended): ?>
                                    <span class="inline-block mb-2 px-3 py-1 bg-yellow-400 text-yellow-900 rounded-full text-[10px] font-black uppercase tracking-widest">Final Results</span><br>
                                <?php endif; ?>
                                <p class="text-blue-100 text-xs font-bold uppercase tracking-widest mb-1">Total Votes</p>
                                <p class="text-3xl md:text-4xl font-black"><?php echo number_format($position['total_votes']); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Candidates Results -->
                    <div class="p-6">
                        <?php if (empty($position['candidates'])): ?>
                            <div class="text-center py-8">
                                <i class="fas fa-users-slash text-4xl text-gray-300 mb-4"></i>
                                <p class="text-gray-600">No candidates for this position.</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4 md:space-y-4">
                                <?php foreach ($position['candidates'] as $index => $candidate): ?>
                                    <div
                                        class="candidate-card mobile-candidate-spacing p-4 md:p-6 rounded-xl border-2 <?php echo $candidate['is_winner'] ? 'winner-card' : 'border-gray-200'; ?>">
                                        <div class="flex items-center justify-between candidate-info-mobile md:flex-row">
                                            <div class="flex items-center w-full md:w-auto">
                                                <!-- Candidate Image/Avatar -->
                                                <div class="mr-3 md:mr-4">
                                                    <?php if (!empty($candidate['image']) && file_exists($candidate['image'])): ?>
                                                        <img src="<?php echo htmlspecialchars($candidate['image']); ?>"
                                                            alt="<?php echo htmlspecialchars($candidate['name']); ?>"
                                                            class="candidate-avatar w-12 h-12 md:w-16 md:h-16 rounded-full object-cover ring-4 ring-yellow-400">
                                                    <?php else: ?>
                                                        <div
                                                            class="candidate-avatar w-12 h-12 md:w-16 md:h-16 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white text-lg md:text-xl font-black shadow-lg">
                                                            <?php echo strtoupper(substr($candidate['name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Candidate Info -->
                                                <div class="flex-1 md:flex-none">
                                                    <div class="flex flex-col md:flex-row md:items-center">
                                                        <h3 class="candidate-name text-lg md:text-xl font-bold text-gray-900 md:mr-3">
                                                            <?php echo htmlspecialchars($candidate['name']); ?></h3>
                                                        <?php if ($candidate['is_winner'] && $position['total_votes'] > 0): ?>
                                                            <span
                                                                class="winner-badge bg-yellow-500 text-white px-2 md:px-3 py-1 rounded-full text-xs md:text-sm font-bold mt-1 md:mt-0 self-start">
                                                                <i class="fas fa-crown mr-1"></i>Winner
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (!empty($candidate['description'])): ?>
                                                        <p class="text-gray-600 text-xs md:text-sm mt-1">
                                                            <?php echo htmlspecialchars($candidate['description']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Vote Stats -->
                                            <div class="candidate-stats-mobile md:text-right md:w-auto">
                                                <div class="flex items-center justify-between md:flex-col md:items-end">
                                                    <div>
                                                        <p class="vote-count text-xl md:text-3xl font-bold text-gray-900">
                                                            <?php echo number_format($candidate['vote_count']); ?></p>
                                                        <p class="text-xs md:text-sm text-gray-600">votes</p>
                                                    </div>
                                                    <p class="text-lg md:text-xl font-black text-blue-600">
                                                        <?php echo $candidate['percentage']; ?>%</p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Progress Bar -->
                                        <div class="mt-3 md:mt-4">
                                            <div class="w-full bg-gray-100 rounded-full h-2 md:h-3 overflow-hidden shadow-inner">
                                                <div class="progress-bar-fill bg-gradient-to-r from-blue-500 to-indigo-600 h-2 md:h-3 rounded-full shadow-lg"
                                                    style="width: <?php echo $candidate['percentage']; ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Footer Actions -->
        <div class="text-center mt-12">
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="index.php"
                    class="bg-white border-2 border-gray-300 text-gray-700 font-bold py-4 px-8 rounded-xl hover:bg-gray-50 transition-all duration-300 shadow-lg">
                    <i class="fas fa-home mr-3"></i>Return Home
                </a>
                <?php if ($show_results): ?>
                    <button onclick="location.reload()"
                        class="bg-gradient-to-r from-blue-600 to-indigo-700 text-white font-bold py-4 px-8 rounded-xl hover:from-blue-700 hover:to-indigo-800 transition-all duration-300 shadow-xl transform hover:scale-105">
                        <i class="fas fa-sync-alt mr-3"></i>Refresh Results
                    </button>
                <?php endif; ?>
            </div>

            <div class="mt-8 text-sm text-gray-500">
                <p>GTvote Election Results • Last updated: <?php echo date('M j, Y g:i A'); ?></p>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh results every 30 seconds if results are shown
        <?php if ($show_results): ?>
            setInterval(function() {
                location.reload();
            }, 30000); // 30 seconds
        <?php endif; ?>

        // Animate progress bars on load
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-bar-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                setTimeout(() => {
                    bar.style.width = width;
                }, 100);
            });
        });
    </script>
</body>

</html>
