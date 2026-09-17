<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'audit_helper.php';
checkAdminAuth();

$success = '';
$error   = '';

// Handle clone submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $source_id   = intval($_POST['election_id']);
    $new_title   = trim($_POST['new_title']);
    $new_start   = $_POST['new_start'];
    $new_end     = $_POST['new_end'];
    $clone_candidates = isset($_POST['clone_candidates']);

    if (!$source_id || !$new_title || !$new_start || !$new_end) {
        $error = 'Please fill in all fields.';
    } elseif (strtotime($new_end) <= strtotime($new_start)) {
        $error = 'End date must be after start date.';
    } else {
        // Fetch source election
        $src = $conn->prepare("SELECT * FROM elections WHERE id = ?");
        $src->bind_param('i', $source_id);
        $src->execute();
        $source = $src->get_result()->fetch_assoc();
        $src->close();

        if (!$source) {
            $error = 'Source election not found.';
        } else {
            $conn->begin_transaction();
            try {
                // Insert new election
                $ins = $conn->prepare("INSERT INTO elections (title, description, start_date, end_date, is_active) VALUES (?, ?, ?, ?, 0)");
                $ins->bind_param('ssss', $new_title, $source['description'], $new_start, $new_end);
                $ins->execute();
                $new_election_id = $conn->insert_id;
                $ins->close();

                // Clone positions
                $pos_result = $conn->prepare("SELECT * FROM positions WHERE election_id = ?");
                $pos_result->bind_param('i', $source_id);
                $pos_result->execute();
                $positions = $pos_result->get_result()->fetch_all(MYSQLI_ASSOC);
                $pos_result->close();

                foreach ($positions as $pos) {
                    $ins_pos = $conn->prepare("INSERT INTO positions (title, description, display_order, is_active, election_id) VALUES (?, ?, ?, 1, ?)");
                    $ins_pos->bind_param('ssii', $pos['title'], $pos['description'], $pos['display_order'], $new_election_id);
                    $ins_pos->execute();
                    $new_pos_id = $conn->insert_id;
                    $ins_pos->close();

                    // Clone candidates if requested
                    if ($clone_candidates) {
                        $cands = $conn->prepare("SELECT * FROM candidates WHERE position_id = ?");
                        $cands->bind_param('i', $pos['id']);
                        $cands->execute();
                        $candidates = $cands->get_result()->fetch_all(MYSQLI_ASSOC);
                        $cands->close();

                        foreach ($candidates as $c) {
                            $ins_c = $conn->prepare("INSERT INTO candidates (name, description, position_id, image) VALUES (?, ?, ?, ?)");
                            $ins_c->bind_param('ssis', $c['name'], $c['description'], $new_pos_id, $c['image']);
                            $ins_c->execute();
                            $ins_c->close();
                        }
                    }
                }

                $conn->commit();
                logAudit($conn, 'election_cloned', "Cloned '{$source['title']}' → '$new_title' (ID: $new_election_id)");
                $success = "Election cloned successfully as \"$new_title\". It is set to inactive — activate it when ready.";

            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Clone failed: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all elections for the dropdown
$elections = $conn->query("SELECT id, title, start_date, end_date FROM elections ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clone Election - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-slate-50 h-screen overflow-hidden">
<div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
    <?php require_once 'admin_sidebar.php'; ?>

    <main class="flex-1 md:ml-72 p-6 md:p-10 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden">

        <header class="mb-8">
            <div class="mb-1">
                <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Clone Election</h2>
                <p class="text-sm text-gray-500 font-medium">Duplicate an existing election with new dates.</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-2xl p-5 mb-6 flex items-center gap-3">
                <i class="fas fa-check-circle text-green-600 text-xl"></i>
                <div>
                    <p class="font-bold"><?php echo htmlspecialchars($success); ?></p>
                    <a href="admin-election-management.php" class="text-sm text-green-700 underline mt-1 inline-block">Go to Elections →</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-5 mb-6 flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-xl"></i>
                <p class="font-bold"><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>

        <div class="grid md:grid-cols-2 gap-8">

            <!-- Clone Form -->
            <div class="premium-card rounded-2xl p-8">
                <form method="POST" class="space-y-5">

                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">Source Election</label>
                        <select name="election_id" id="source_election" class="form-input" required onchange="prefillTitle(this)">
                            <option value="">Select election to clone</option>
                            <?php foreach ($elections as $e): ?>
                                <option value="<?php echo $e['id']; ?>"
                                    data-title="<?php echo htmlspecialchars($e['title']); ?>"
                                    data-start="<?php echo $e['start_date']; ?>"
                                    data-end="<?php echo $e['end_date']; ?>">
                                    <?php echo htmlspecialchars($e['title']); ?>
                                    (<?php echo date('M j, Y', strtotime($e['start_date'])); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">New Election Title</label>
                        <input type="text" name="new_title" id="new_title" class="form-input" placeholder="e.g. GT Elections 2026" required
                            value="<?php echo htmlspecialchars($_POST['new_title'] ?? ''); ?>">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">Start Date</label>
                            <input type="datetime-local" name="new_start" id="new_start" class="form-input" required
                                value="<?php echo htmlspecialchars($_POST['new_start'] ?? ''); ?>">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-2">End Date</label>
                            <input type="datetime-local" name="new_end" id="new_end" class="form-input" required
                                value="<?php echo htmlspecialchars($_POST['new_end'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-4 bg-blue-50 rounded-xl border border-blue-100">
                        <input type="checkbox" name="clone_candidates" id="clone_candidates" class="w-4 h-4 accent-blue-600"
                            <?php echo isset($_POST['clone_candidates']) ? 'checked' : 'checked'; ?>>
                        <label for="clone_candidates" class="text-sm font-bold text-blue-800 cursor-pointer">
                            Also clone candidates for each position
                        </label>
                    </div>

                    <button type="submit" class="w-full btn-premium text-white font-bold py-4 rounded-xl text-base">
                        <i class="fas fa-copy mr-2"></i> Clone Election
                    </button>
                </form>
            </div>

            <!-- Info Panel -->
            <div class="space-y-4">
                <div class="premium-card rounded-2xl p-6">
                    <h3 class="font-black text-gray-900 mb-3 flex items-center gap-2">
                        <i class="fas fa-info-circle text-blue-600"></i> What gets cloned
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500"></i> Election title & description</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500"></i> All positions</li>
                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500"></i> Candidates (if option checked)</li>
                        <li class="flex items-center gap-2"><i class="fas fa-times text-red-400"></i> Votes (not copied)</li>
                        <li class="flex items-center gap-2"><i class="fas fa-times text-red-400"></i> Active status (starts inactive)</li>
                    </ul>
                </div>

                <div class="premium-card rounded-2xl p-6 bg-yellow-50 border border-yellow-100">
                    <h3 class="font-black text-yellow-800 mb-2 flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle text-yellow-600"></i> Note
                    </h3>
                    <p class="text-sm text-yellow-700">The cloned election will be <strong>inactive</strong> by default. Go to Election Management to activate it when you're ready.</p>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function prefillTitle(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) return;
    const title = opt.dataset.title;
    document.getElementById('new_title').value = title + ' (Copy)';
}
</script>
</body>
</html>
