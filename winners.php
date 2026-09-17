<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'notification_helper.php';

// Check admin authentication
checkAdminAuth();

// Fetch winners for each position
$winners_by_position = [];
$db_error = null;

$positions_query = "SELECT p.*, e.title as election_title FROM positions p 
                   JOIN elections e ON p.election_id = e.id 
                   WHERE p.is_active = 1
                   ORDER BY p.display_order, p.title";
$positions_result = $conn->query($positions_query);

if ($positions_result) {
    while ($position = $positions_result->fetch_assoc()) {
        $position_id = $position['id'];

        // Get the candidate with the highest votes for this position
        $winner_query = "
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
            HAVING COUNT(v.id) > 0
            ORDER BY vote_count DESC
            LIMIT 1
        ";

        $stmt = $conn->prepare($winner_query);
        $stmt->bind_param('ii', $position_id, $position_id);
        $stmt->execute();
        $winner_result = $stmt->get_result();

        if ($winner = $winner_result->fetch_assoc()) {
            // Get total votes for this position to calculate percentage
            $total_votes_query = "SELECT COUNT(*) as total FROM votes WHERE position_id = ?";
            $total_stmt = $conn->prepare($total_votes_query);
            $total_stmt->bind_param('i', $position_id);
            $total_stmt->execute();
            $total_result = $total_stmt->get_result();
            $total_votes = $total_result->fetch_assoc()['total'];

            $winner['percentage'] = $total_votes > 0 ? round(($winner['vote_count'] / $total_votes) * 100, 2) : 0;
            $winner['total_position_votes'] = $total_votes;

            $position['winner'] = $winner;
            $winners_by_position[] = $position;

            $total_stmt->close();
        }

        $stmt->close();
    }
} else {
    $db_error = "Database query error: " . $conn->error;
}

// Get overall election statistics
$total_votes_result = $conn->query("SELECT COUNT(*) as total FROM votes");
$total_votes = $total_votes_result ? $total_votes_result->fetch_assoc()['total'] : 0;

$voters_result = $conn->query("SELECT COUNT(*) as total FROM users");
$total_voters = $voters_result ? $voters_result->fetch_assoc()['total'] : 0;

// Check if uploads directory exists
$uploads_dir_exists = is_dir('uploads/');
$uploads_writable = is_writable('uploads/');


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Winners - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .winners-grid {
            perspective: 1000px;
        }

        .winner-card-v2 {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .winner-card-v2:hover {
            transform: translateY(-10px) rotateX(2deg);
        }
        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); }
        @media (min-width: 768px) { #notif-fixed { top: 1rem; } }
    </style>
</head>

<body class="bg-slate-50 h-[100dvh] overflow-hidden">
    <div class="max-w-[1440px] mx-auto h-[100dvh] overflow-hidden flex flex-col md:flex-row">
        <?php require_once 'admin_sidebar.php'; ?>

        <main class="flex-1 md:ml-72 p-6 md:p-10 lg:p-12 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden relative">
            <!-- Notification Bell — fixed top-right -->
            <div id="notif-fixed" class="fixed right-4 z-[400]">
                <?php require_once 'admin_notifications_bell.php'; ?>
            </div>
            <!-- Mobile Header -->
            <header class="md:hidden flex items-center justify-between mb-8 no-print">
                <h1 class="text-xl font-bold text-gray-900 tracking-tight">Winners</h1>
            </header>
            <!-- Background Decoration -->
            <div
                class="absolute top-0 right-0 w-[500px] h-[500px] bg-yellow-100/30 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 -z-10">
            </div>

            <!-- Header -->
            <header class="flex flex-col sm:flex-row sm:items-center justify-between mb-12 animate-fade-in no-print">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Election Winners</h2>
                    <p class="text-sm text-gray-500 font-medium">Official declaration of successful candidates</p>
                </div>
                <div class="flex items-center gap-3 mt-4 sm:mt-0 pr-14">
                    <button onclick="window.print()"
                        class="px-6 py-3 bg-gray-900 text-white rounded-xl font-bold shadow-lg shadow-gray-200 hover:bg-black transition-all transform hover:scale-[1.02] active:scale-[0.98] flex items-center gap-2">
                        <i class="fas fa-print text-sm"></i> Print Report
                    </button>
                    <div class="text-right mr-4 hidden sm:block">
                        <p class="text-sm font-bold text-gray-900">Election Winners</p>
                        <span class="text-[10px] font-bold text-yellow-600 uppercase">Archive</span>
                    </div>
                </div>
            </header>

            <!-- Celebration Banner -->
            <div class="mb-12 p-8 md:p-12 bg-gradient-to-br from-yellow-400 to-amber-600 rounded-[32px] text-white shadow-2xl shadow-amber-200/50 relative overflow-hidden animate-fade-in"
                style="animation-delay: 0.1s">
                <div
                    class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-10">
                </div>
                <div class="relative z-10 text-center md:text-left">
                    <div
                        class="inline-flex items-center px-4 py-2 bg-white/20 backdrop-blur-md rounded-full text-xs font-bold uppercase tracking-widest mb-6">
                        <i class="fas fa-award mr-2"></i> Official Results Finalized
                    </div>
                    <h3 class="text-4xl md:text-5xl font-black mb-4 tracking-tight">Congratulations to the Elected
                        Leaders!</h3>
                    <p class="text-lg text-white/90 font-medium max-w-2xl leading-relaxed">The democratic process has
                        concluded. We are proud to present the candidates who have secured their positions through the
                        voice of the voters.</p>
                </div>
                <div class="absolute right-12 top-1/2 -translate-y-1/2 hidden lg:block animate-float">
                    <i class="fas fa-crown text-[120px] text-white/20"></i>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-12 animate-fade-in" style="animation-delay: 0.2s">
                <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-bold text-black uppercase tracking-widest mb-1">Total Ballots</p>
                    <h4 class="text-3xl font-black text-gray-900"><?php echo number_format($total_votes); ?></h4>
                </div>
                <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-bold text-black uppercase tracking-widest mb-1">Elected Positions</p>
                    <h4 class="text-3xl font-black text-gray-900"><?php echo count($winners_by_position); ?></h4>
                </div>
                <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-bold text-black uppercase tracking-widest mb-1">Turnout Rate</p>
                    <h4 class="text-3xl font-black text-gray-900">
                        <?php echo $total_voters > 0 ? round(($total_votes / $total_voters) * 100, 1) : 0; ?>%
                    </h4>
                </div>
            </div>

            <!-- Winners Content -->
            <div class="space-y-8">
                <?php if (empty($winners_by_position)): ?>
                    <div class="bg-white p-20 rounded-[32px] text-center border border-dashed border-gray-200 animate-fade-in"
                        style="animation-delay: 0.3s">
                        <div
                            class="w-20 h-20 bg-gray-50 rounded-3xl flex items-center justify-center mx-auto mb-6 text-gray-300">
                            <i class="fas fa-poll-h text-3xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 mb-2">No Winners Announced</h4>
                        <p class="text-gray-500 font-medium max-w-sm mx-auto">Winners will appear here once the election
                            concludes and votes are verified.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <?php foreach ($winners_by_position as $index => $position): ?>
                            <div class="premium-card p-8 animate-fade-in winner-card-v2"
                                style="animation-delay: <?php echo 0.3 + ($index * 0.1); ?>s">
                                <div class="flex items-start justify-between mb-8">
                                    <div class="flex flex-col gap-1">
                                        <div
                                            class="px-4 py-2 bg-amber-50 text-amber-600 rounded-xl text-[10px] font-bold uppercase tracking-widest border border-amber-100 self-start">
                                            <?php echo htmlspecialchars($position['title']); ?>
                                        </div>
                                        <span class="text-[10px] text-gray-400 font-medium pl-1"><?php echo htmlspecialchars($position['election_title']); ?></span>
                                    </div>
                                    <div
                                        class="w-10 h-10 bg-gradient-to-br from-yellow-400 to-amber-500 rounded-full flex items-center justify-center text-white shadow-lg shrink-0">
                                        <i class="fas fa-crown text-sm"></i>
                                    </div>
                                </div>

                                <div class="flex items-center gap-6">
                                    <div class="relative">
                                        <?php if (!empty($position['winner']['image']) && file_exists($position['winner']['image'])): ?>
                                            <img src="<?php echo htmlspecialchars($position['winner']['image']); ?>"
                                                class="w-24 h-24 rounded-3xl object-cover border-4 border-white shadow-xl bg-gray-50"
                                                alt="Winner">
                                        <?php else: ?>
                                            <div
                                                class="w-24 h-24 rounded-3xl bg-gradient-to-br from-gray-50 to-gray-100 flex items-center justify-center text-gray-300 border-4 border-white shadow-xl">
                                                <i class="fas fa-user text-3xl"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div
                                            class="absolute -bottom-2 -right-2 w-8 h-8 bg-green-500 rounded-full border-4 border-white flex items-center justify-center text-white text-[10px]">
                                            <i class="fas fa-check"></i>
                                        </div>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-2xl font-black text-[#5e6165] truncate mb-1">
                                            <?php echo htmlspecialchars($position['winner']['name']); ?>
                                        </h4>
                                        <p class="text-xs text-gray-500 font-bold uppercase tracking-widest line-clamp-1">
                                            <?php echo htmlspecialchars($position['winner']['description'] ?: 'Position winner'); ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-8 pt-8 border-t border-blue-500/50 grid grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-[10px] font-bold text-black uppercase tracking-widest mb-1">Votes
                                            Received</p>
                                        <div class="flex items-baseline gap-2">
                                            <span
                                                class="text-2xl font-black text-[#5e6165]"><?php echo number_format($position['winner']['vote_count']); ?></span>
                                            <span class="text-xs text-gray-400 font-bold">Total</span>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-bold text-black uppercase tracking-widest mb-1">Win Margin
                                        </p>
                                        <div class="flex items-baseline gap-2">
                                            <span
                                                class="text-2xl font-black text-blue-600"><?php echo $position['winner']['percentage']; ?>%</span>
                                            <span class="text-xs text-gray-400 font-bold">Sector</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <footer class="mt-20 text-center no-print">
                <p class="text-[10px] font-bold text-black uppercase tracking-widest">GTvote Certification Systems
                    &copy; <?php echo date('Y'); ?></p>
                <div class="mt-2 flex justify-center gap-4 text-xs font-medium text-gray-400">
                    <a href="#" class="hover:text-gray-900 transition-colors">Digital Verification</a>
                    <span class="opacity-20">|</span>
                    <a href="#" class="hover:text-gray-900 transition-colors">Voter Rights</a>
                </div>
            </footer>
        </main>
    </div>

    <script>
        // Confetti effect
        function createConfetti() {
            const colors = ['#f59e0b', '#fbbf24', '#fcd34d', '#ffffff', '#3b82f6'];
            const container = document.body;

            for (let i = 0; i < 50; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.width = Math.random() * 8 + 4 + 'px';
                confetti.style.height = confetti.style.width;
                confetti.style.animationDelay = Math.random() * 3 + 's';
                confetti.style.animationDuration = Math.random() * 2 + 3 + 's';
                container.appendChild(confetti);

                setTimeout(() => confetti.remove(), 5000);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            <?php if (!empty($winners_by_position)): ?>
                createConfetti();
                setInterval(createConfetti, 4000);
            <?php endif; ?>
        });
    </script>
    <!-- Help Modal -->
    <div id="helpModal"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[250] hidden items-center justify-center p-4">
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
                        Voters can cast their ballots for active elections by visiting the <span
                            class="text-blue-600">vote.php</span> page. Each voter is limited to one vote per position
                        to ensure fairness.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-50 rounded-2xl">
                        <i class="fas fa-clock text-blue-600 mb-2"></i>
                        <h5 class="text-xs font-bold text-gray-900 mb-1">Timing</h5>
                        <p class="text-[10px] text-gray-500 leading-tight font-medium">Votes can only be cast between
                            the defined start and end dates.</p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-2xl">
                        <i class="fas fa-fingerprint text-blue-600 mb-2"></i>
                        <h5 class="text-xs font-bold text-gray-900 mb-1">Security</h5>
                        <p class="text-[10px] text-gray-500 leading-tight font-medium">All votes are encrypted and
                            linked to verified user accounts.</p>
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
                <button onclick="hideHelpModal()"
                    class="px-8 py-3 bg-gray-900 text-white rounded-xl font-bold text-xs hover:bg-black transition-all">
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

        function showToast(message, type) {
            const toast = document.createElement('div');
            toast.className = `fixed bottom-6 right-6 z-[999] px-6 py-4 rounded-2xl shadow-2xl text-sm font-bold text-white flex items-center gap-3 animate-fade-in ${type === 'success' ? 'bg-green-600' : 'bg-red-500'}`;
            toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${message}`;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 5000);
        }
    </script>
</body>

</html>