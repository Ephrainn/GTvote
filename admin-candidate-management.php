<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'audit_helper.php';
require_once 'notification_helper.php';

// Check admin authentication
checkAdminAuth();

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['candidate_name']);
                $description = trim($_POST['description']);
                $position_id = intval($_POST['position_id']);
                $image_path = null;

                if (!empty($name) && !empty($description) && $position_id > 0) {
                    // Verify position exists
                    $verify_position = $conn->prepare("SELECT id FROM positions WHERE id = ? AND is_active = 1");
                    $verify_position->bind_param('i', $position_id);
                    $verify_position->execute();
                    $position_exists = $verify_position->get_result()->num_rows > 0;
                    $verify_position->close();

                    if ($position_exists) {
                        // Handle image upload
                        if (isset($_FILES['candidate_image']) && $_FILES['candidate_image']['error'] === UPLOAD_ERR_OK) {
                            $upload_dir = 'uploads/';
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0755, true);
                            }

                            $file_extension = strtolower(pathinfo($_FILES['candidate_image']['name'], PATHINFO_EXTENSION));
                            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

                            if (in_array($file_extension, $allowed_extensions)) {
                                $new_filename = uniqid() . '.' . $file_extension;
                                $upload_path = $upload_dir . $new_filename;

                                if (move_uploaded_file($_FILES['candidate_image']['tmp_name'], $upload_path)) {
                                    $image_path = $upload_path;
                                }
                            }
                        }

                        $stmt = $conn->prepare("INSERT INTO candidates (name, description, position_id, image) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param('ssis', $name, $description, $position_id, $image_path);

                        if ($stmt->execute()) {
                            $message = 'Candidate added successfully!';
                            $message_type = 'success';
                            $pos_name_stmt = $conn->prepare("SELECT title FROM positions WHERE id = ?");
                            $pos_name_stmt->bind_param('i', $position_id);
                            $pos_name_stmt->execute();
                            $pos_name = $pos_name_stmt->get_result()->fetch_assoc()['title'] ?? 'Unknown Position';
                            $pos_name_stmt->close();
                            logAudit($conn, 'candidate_added', "Added candidate '$name' to position '$pos_name'");
                        } else {
                            $message = 'Error adding candidate. Please try again.';
                            $message_type = 'error';
                        }
                        $stmt->close();
                    } else {
                        $message = 'Invalid position selected.';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Please fill in all required fields.';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $candidate_id = intval($_POST['candidate_id']);
                if ($candidate_id > 0) {
                    // Check if candidate has received any votes
                    $check_votes = $conn->prepare("SELECT COUNT(*) as vote_count FROM votes WHERE candidate_id = ?");
                    $check_votes->bind_param('i', $candidate_id);
                    $check_votes->execute();
                    $vote_result = $check_votes->get_result();
                    $vote_count = $vote_result->fetch_assoc()['vote_count'];
                    $check_votes->close();

                    if ($vote_count > 0) {
                        $message = "Cannot delete candidate. This candidate has received $vote_count vote(s). Candidates with votes cannot be deleted to maintain election integrity.";
                        $message_type = 'error';
                    } else {
                        // Get candidate info before deletion
                        $get_candidate = $conn->prepare("SELECT name, image FROM candidates WHERE id = ?");
                        $get_candidate->bind_param('i', $candidate_id);
                        $get_candidate->execute();
                        $result = $get_candidate->get_result();
                        $candidate = $result->fetch_assoc();
                        $get_candidate->close();

                        if ($candidate) {
                            $stmt = $conn->prepare("DELETE FROM candidates WHERE id = ?");
                            $stmt->bind_param('i', $candidate_id);

                            if ($stmt->execute()) {
                                // Delete image file if exists
                                if (!empty($candidate['image']) && file_exists($candidate['image'])) {
                                    unlink($candidate['image']);
                                }
                                $message = "Candidate '{$candidate['name']}' deleted successfully!";
                                $message_type = 'success';
                                logAudit($conn, 'candidate_deleted', "Deleted candidate '{$candidate['name']}'");
                            } else {
                                $message = 'Error deleting candidate. Please try again.';
                                $message_type = 'error';
                            }
                            $stmt->close();
                        } else {
                            $message = 'Candidate not found.';
                            $message_type = 'error';
                        }
                    }
                }
                break;

            case 'edit':
                $candidate_id = intval($_POST['candidate_id']);
                $name = trim($_POST['candidate_name']);
                $description = trim($_POST['description']);
                $position_id = intval($_POST['position_id']);

                if ($candidate_id > 0 && !empty($name) && !empty($description) && $position_id > 0) {
                    // Verify position exists
                    $verify_position = $conn->prepare("SELECT id FROM positions WHERE id = ? AND is_active = 1");
                    $verify_position->bind_param('i', $position_id);
                    $verify_position->execute();
                    $position_exists = $verify_position->get_result()->num_rows > 0;
                    $verify_position->close();

                    if ($position_exists) {
                        // Handle image upload for edit
                        if (isset($_FILES['candidate_image']) && $_FILES['candidate_image']['error'] === UPLOAD_ERR_OK) {
                            $upload_dir = 'uploads/';
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0755, true);
                            }

                            $file_extension = strtolower(pathinfo($_FILES['candidate_image']['name'], PATHINFO_EXTENSION));
                            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

                            if (in_array($file_extension, $allowed_extensions)) {
                                $new_filename = uniqid() . '.' . $file_extension;
                                $upload_path = $upload_dir . $new_filename;

                                if (move_uploaded_file($_FILES['candidate_image']['tmp_name'], $upload_path)) {
                                    // Delete old image
                                    $get_old_image = $conn->prepare("SELECT image FROM candidates WHERE id = ?");
                                    $get_old_image->bind_param('i', $candidate_id);
                                    $get_old_image->execute();
                                    $old_result = $get_old_image->get_result();
                                    $old_candidate = $old_result->fetch_assoc();

                                    if ($old_candidate && !empty($old_candidate['image']) && file_exists($old_candidate['image'])) {
                                        unlink($old_candidate['image']);
                                    }
                                    $get_old_image->close();

                                    $stmt = $conn->prepare("UPDATE candidates SET name = ?, description = ?, position_id = ?, image = ? WHERE id = ?");
                                    $stmt->bind_param('ssisi', $name, $description, $position_id, $upload_path, $candidate_id);
                                }
                            }
                        } else {
                            $stmt = $conn->prepare("UPDATE candidates SET name = ?, description = ?, position_id = ? WHERE id = ?");
                            $stmt->bind_param('ssii', $name, $description, $position_id, $candidate_id);
                        }

                        if ($stmt->execute()) {
                            $message = 'Candidate updated successfully!';
                            $message_type = 'success';
                            $pos_name_stmt2 = $conn->prepare("SELECT title FROM positions WHERE id = ?");
                            $pos_name_stmt2->bind_param('i', $position_id);
                            $pos_name_stmt2->execute();
                            $pos_name2 = $pos_name_stmt2->get_result()->fetch_assoc()['title'] ?? 'Unknown Position';
                            $pos_name_stmt2->close();
                            logAudit($conn, 'candidate_updated', "Updated candidate '$name' → position '$pos_name2'");
                        } else {
                            $message = 'Error updating candidate. Please try again.';
                            $message_type = 'error';
                        }
                        $stmt->close();
                    } else {
                        $message = 'Invalid position selected.';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Please fill in all required fields.';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Fetch all positions for dropdown
$positions = [];
$positions_result = $conn->query("SELECT * FROM positions WHERE is_active = 1 ORDER BY display_order, title");
if ($positions_result) {
    while ($row = $positions_result->fetch_assoc()) {
        $positions[] = $row;
    }
}

// Fetch all candidates with position information and vote counts
$candidates = [];
$candidates_query = "
    SELECT c.*, p.title as position_title, 
           COALESCE(v.vote_count, 0) as vote_count
    FROM candidates c 
    LEFT JOIN positions p ON c.position_id = p.id 
    LEFT JOIN (
        SELECT candidate_id, COUNT(*) as vote_count 
        FROM votes 
        GROUP BY candidate_id
    ) v ON c.id = v.candidate_id
    ORDER BY p.display_order, p.title, c.name
";
$result = $conn->query($candidates_query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $candidates[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Management - GTvote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 50;
        }

        .candidate-avatar {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 20px;
            border: 4px solid white;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        /* ── Notification bell positioning ── */
        #notif-fixed { top: calc(68px + 0.75rem); }
        @media (min-width: 768px) { #notif-fixed { top: 1rem; } }
    </style>
</head>

<body class="bg-slate-50 h-[100dvh] overflow-hidden">
    <div class="max-w-[1440px] mx-auto h-[100dvh] flex flex-col md:flex-row">
        <?php require_once 'admin_sidebar.php'; ?>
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
                        <h4
                            class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-[#1e54cc] rounded-full"></span> Voting Process
                        </h4>
                        <p class="text-sm text-gray-600 leading-relaxed font-medium">
                            Voters can cast their ballots for active elections by visiting the <span
                                class="text-blue-600">vote.php</span> page. Each voter is limited to one vote per
                            position to ensure fairness.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="p-4 bg-gray-50 rounded-2xl">
                            <i class="fas fa-clock text-blue-600 mb-2"></i>
                            <h5 class="text-xs font-bold text-gray-900 mb-1">Timing</h5>
                            <p class="text-[10px] text-gray-500 leading-tight font-medium">Votes can only be cast
                                between the defined start and end dates.</p>
                        </div>
                        <div class="p-4 bg-gray-50 rounded-2xl">
                            <i class="fas fa-fingerprint text-blue-600 mb-2"></i>
                            <h5 class="text-xs font-bold text-gray-900 mb-1">Security</h5>
                            <p class="text-[10px] text-gray-500 leading-tight font-medium">All votes are encrypted and
                                linked to verified user accounts.</p>
                        </div>
                    </div>
                    <div>
                        <h4
                            class="text-sm font-black text-gray-900 uppercase tracking-widest mb-3 flex items-center gap-2">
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
        
        <main class="flex-1 md:ml-72 p-6 md:p-10 lg:p-12 h-[100dvh] overflow-y-auto custom-scrollbar overflow-x-hidden">
            <!-- Notification Bell — fixed top-right -->
            <div id="notif-fixed" class="fixed right-4 z-[400]">
                <?php require_once 'admin_notifications_bell.php'; ?>
            </div>
            <!-- Mobile Header -->
            <header class="md:hidden flex items-center justify-between mb-8 pr-14">
                <h1 class="text-xl font-bold text-gray-900 tracking-tight">Manage Candidates</h1>
            </header>


            
            <!-- Delete Confirmation Modal -->
            <div id="confirmation-modal" class="modal fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop">
                <div class="bg-white p-8 rounded-2xl shadow-2xl max-w-md w-full border border-gray-100 animate-fade-in">
                    <div class="text-center mb-6">
                        <div
                            class="w-16 h-16 bg-red-50 text-red-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-sm">
                            <i class="fas fa-trash-alt text-2xl"></i>
                        </div>
                        <h3 class="text-2xl font-extrabold text-gray-900">Delete Candidate</h3>
                        <p id="modal-text" class="text-xs text-gray-500 font-medium mt-2 leading-relaxed px-4"></p>
                    </div>

                    <form method="POST" id="delete-form" class="flex flex-col gap-3">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="candidate_id" id="delete-candidate-id">

                        <button type="submit"
                            class="w-full py-4 bg-red-600 text-white rounded-xl font-bold hover:bg-red-700 transition-all shadow-lg shadow-red-100 transform hover:scale-[1.02] active:scale-[0.98]">
                            Confirm Deletion
                        </button>
                        <button type="button" onclick="hideModal('confirmation-modal')"
                            class="w-full py-4 bg-gray-50 text-gray-500 rounded-xl font-bold hover:bg-gray-100 transition-all uppercase text-[10px] tracking-widest">
                            Cancel
                        </button>
                    </form>
                </div>
            </div>

            <!-- Edit Modal -->
            <div id="edit-modal" class="modal fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop">
                <div class="premium-card p-8 max-w-lg w-full border border-gray-100 animate-fade-in">
                    <div class="flex items-center gap-4 mb-8">
                        <div
                            class="w-12 h-12 bg-blue-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-extrabold text-gray-900">Edit Candidate</h3>
                            <p class="text-xs text-gray-500 font-medium tracking-wide">Update candidate profile</p>
                        </div>
                    </div>

                    <form method="POST" enctype="multipart/form-data" id="edit-form" class="space-y-6">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="candidate_id" id="edit-candidate-id">

                        <div>
                            <label for="edit-position-id"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Position
                                *</label>
                            <select name="position_id" id="edit-position-id" required
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                                <option value="">Select a position...</option>
                                <?php foreach ($positions as $position): ?>
                                    <option value="<?php echo $position['id']; ?>">
                                        <?php echo htmlspecialchars($position['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="edit-candidate-name"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Candidate
                                Name *</label>
                            <input type="text" name="candidate_name" id="edit-candidate-name" required
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <div>
                            <label for="edit-description"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Platform/Description
                                *</label>
                            <textarea name="description" id="edit-description" rows="3" required
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium resize-none"></textarea>
                        </div>

                        <div>
                            <label for="edit-candidate-image"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Update
                                Image (Optional)</label>
                            <div class="relative group">
                                <input type="file" name="candidate_image" id="edit-candidate-image" accept="image/*"
                                    class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:uppercase file:bg-blue-50 file:text-blue-600">
                                <p class="text-[10px] text-gray-400 mt-2 px-1">Leave empty to keep current image</p>
                            </div>
                        </div>

                        <div class="flex gap-3 pt-4 border-t border-blue-500/50">
                            <button type="submit"
                                class="flex-1 py-4 bg-gray-900 text-white rounded-xl font-bold shadow-lg shadow-gray-200 hover:bg-black transition-all transform hover:scale-[1.02] active:scale-[0.98]">
                                Save Changes
                            </button>
                            <button type="button" onclick="hideModal('edit-modal')"
                                class="flex-1 py-4 bg-gray-50 text-gray-500 rounded-xl font-bold hover:bg-gray-100 transition-all uppercase text-[10px] tracking-widest">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Header -->
            <header class="flex items-center justify-between mb-10 animate-fade-in">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Candidate Management</h2>
                    <p class="text-sm text-gray-500 font-medium">Manage ballot profiles, descriptions and media.</p>
                </div>
                <div class="hidden sm:flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-sm font-bold text-gray-900"><?php echo count($candidates); ?> Total Candidates</p>
                        <span class="text-[10px] font-bold text-blue-500 uppercase">Ballot Registry</span>
                    </div>
                </div>
            </header>

            <!-- Message Alert -->
            <?php if (!empty($message)): ?>
                <div
                    class="animate-fade-in mb-8 p-4 rounded-2xl border <?php echo $message_type === 'success' ? 'bg-green-50 border-green-100 text-green-700' : 'bg-red-50 border-red-100 text-red-700'; ?>">
                    <div class="flex items-center">
                        <i
                            class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-3"></i>
                        <span class="text-sm font-bold"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Add New Candidate Card -->
            <div class="premium-card p-8 mb-12 animate-fade-in border-blue-100/50 bg-blue-50/10" style="animation-delay: 0.1s">
                <div class="flex items-center gap-4 mb-8">
                    <div
                        class="w-12 h-12 bg-[#1e54cc] rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                        <i class="fas fa-plus"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-extrabold text-gray-900">Add New Candidate</h3>
                        <p class="text-xs text-gray-500 font-medium tracking-wide">Create a new candidate profile</p>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <input type="hidden" name="action" value="add">

                    <div class="md:col-span-2">
                        <label for="position_id"
                            class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Selected
                            Position *</label>
                        <select name="position_id" id="position_id" required
                            class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium text-gray-900">
                            <option value="">Select a position...</option>
                            <?php foreach ($positions as $position): ?>
                                <option value="<?php echo $position['id']; ?>">
                                    <?php echo htmlspecialchars($position['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="candidate_name"
                            class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Full
                            Name *</label>
                        <input type="text" name="candidate_name" id="candidate_name" required placeholder="John Doe"
                            class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium text-gray-900">
                    </div>

                    <div>
                        <label for="candidate_image"
                            class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Profile
                            Media</label>
                        <input type="file" name="candidate_image" id="candidate_image" accept="image/*"
                            class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium text-gray-900 file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:uppercase file:bg-blue-50 file:text-blue-600">
                    </div>

                    <div class="md:col-span-2">
                        <label for="description"
                            class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Candidate
                            Manifesto/Description *</label>
                        <textarea name="description" id="description" rows="4" required
                            placeholder="Describe the candidate's vision and qualifications..."
                            class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium text-gray-900 resize-none"></textarea>
                    </div>

                    <div class="md:col-span-2 pt-4">
                        <button type="submit" class="btn-premium w-full py-4 text-sm">
                            <i class="fas fa-plus-circle mr-2"></i> Add Candidate to Ballot
                        </button>
                    </div>
                </form>
            </div>

            <!-- Current Candidates Section -->
            <div class="flex items-center gap-3 mb-8 animate-fade-in" style="animation-delay: 0.2s">
                <div class="w-1.5 h-8 bg-[#1e54cc] rounded-full"></div>
                <h3 class="text-2xl font-black text-[#5e6165] tracking-tight">Registered Candidates</h3>
            </div>

            <?php if (empty($candidates)): ?>
                <div class="premium-card p-16 text-center animate-fade-in" style="animation-delay: 0.3s">
                    <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user-friends text-2xl text-gray-300"></i>
                    </div>
                    <h4 class="text-lg font-bold text-gray-900 mb-2">No Candidates Found</h4>
                    <p class="text-xs text-gray-500 max-w-xs mx-auto mb-8 font-medium leading-relaxed">The ballot is currently
                        empty. Start by adding candidates using the form above.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 animate-fade-in" style="animation-delay: 0.3s">
                    <?php foreach ($candidates as $candidate): ?>
                        <div class="premium-card p-6 flex flex-col sm:flex-row gap-6">
                            <!-- Avatar -->
                            <div class="flex-shrink-0 mx-auto sm:mx-0">
                                <?php if (!empty($candidate['image']) && file_exists($candidate['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($candidate['image']); ?>"
                                        alt="<?php echo htmlspecialchars($candidate['name']); ?>"
                                        class="candidate-avatar">
                                <?php else: ?>
                                    <div
                                        class="candidate-avatar bg-slate-100 flex items-center justify-center text-slate-400 text-3xl font-black">
                                        <?php echo strtoupper(substr($candidate['name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Content -->
                            <div class="flex-1 text-center sm:text-left min-w-0">
                                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-2">
                                    <h4 class="text-lg font-bold text-gray-900 truncate">
                                        <?php echo htmlspecialchars($candidate['name']); ?>
                                    </h4>
                                    <?php if ($candidate['vote_count'] > 0): ?>
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-md bg-green-50 text-green-700 text-[10px] font-bold border border-green-100">
                                            <i class="fas fa-check-circle mr-1"></i> <?php echo $candidate['vote_count']; ?> VOTES
                                        </span>
                                    <?php else: ?>
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-50 text-gray-400 text-[10px] font-bold border border-gray-100">
                                            NO VOTES
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div
                                    class="inline-flex items-center text-[10px] font-bold text-blue-600 uppercase tracking-widest mb-3 px-2 py-1 bg-blue-50 rounded-lg">
                                    <i class="fas fa-hashtag mr-1.5 opacity-50"></i>
                                    <?php echo htmlspecialchars($candidate['position_title'] ?? 'General'); ?>
                                </div>

                                <p class="text-xs text-gray-500 font-medium leading-relaxed mb-6 line-clamp-3">
                                    <?php echo htmlspecialchars($candidate['description']); ?>
                                </p>

                                <div
                                    class="flex flex-wrap items-center justify-center sm:justify-start gap-3 mt-auto border-t border-blue-500/50 pt-4">
                                    <button
                                        onclick='showEditModal(<?php echo $candidate["id"]; ?>, <?php echo htmlspecialchars(json_encode($candidate["name"])); ?>, <?php echo htmlspecialchars(json_encode($candidate["description"])); ?>, <?php echo $candidate["position_id"]; ?>)'
                                        class="flex-1 sm:flex-none px-4 py-2 bg-white border border-gray-100 rounded-xl text-xs font-bold text-gray-600 hover:bg-gray-50 hover:text-blue-600 transition-all flex items-center justify-center gap-2">
                                        <i class="fas fa-edit opacity-50"></i> Edit Profile
                                    </button>

                                    <?php if ($candidate['vote_count'] > 0): ?>
                                        <button disabled
                                            class="flex-1 sm:flex-none px-4 py-2 bg-gray-50 rounded-xl text-xs font-bold text-gray-400 cursor-not-allowed flex items-center justify-center gap-2"
                                            title="Cannot delete candidate with existing votes">
                                            <i class="fas fa-lock opacity-50"></i> Protected
                                        </button>
                                    <?php else: ?>
                                        <button
                                            onclick='showDeleteModal(<?php echo $candidate["id"]; ?>, <?php echo htmlspecialchars(json_encode($candidate["name"])); ?>)'
                                            class="flex-1 sm:flex-none px-4 py-2 bg-white border border-gray-100 rounded-xl text-xs font-bold text-gray-400 hover:bg-red-50 hover:text-red-600 hover:border-red-100 transition-all flex items-center justify-center gap-2">
                                            <i class="fas fa-trash-alt opacity-50"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Modal functions
        function showModal(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function hideModal(id) {
            const modal = document.getElementById(id);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function showDeleteModal(candidateId, candidateName) {
            document.getElementById('delete-candidate-id').value = candidateId;
            document.getElementById('modal-text').innerHTML = `Are you sure you want to delete candidate "<strong>${candidateName}</strong>"?<br><br><small class="text-gray-600 leading-relaxed px-4 block">This action is irreversible and will remove all profile data and media associated with this candidate.</small>`;
            showModal('confirmation-modal');
        }

        function showHelpModal() {
            document.getElementById('helpModal').classList.remove('hidden');
            document.getElementById('helpModal').classList.add('flex');
        }

        function hideHelpModal() {
            document.getElementById('helpModal').classList.add('hidden');
            document.getElementById('helpModal').classList.remove('flex');
        }

        function showNotifications() { /* replaced by admin_notifications_bell.php */ }

        function showEditModal(candidateId, candidateName, candidateDescription, positionId) {
            document.getElementById('edit-candidate-id').value = candidateId;
            document.getElementById('edit-candidate-name').value = candidateName;
            document.getElementById('edit-description').value = candidateDescription;
            document.getElementById('edit-position-id').value = positionId;
            showModal('edit-modal');
        }

        // Auto-hide alerts
        window.onload = function () {
            const alertElement = document.querySelector('.alert');
            if (alertElement) {
                setTimeout(() => {
                    alertElement.style.transition = 'opacity 0.8s ease';
                    alertElement.style.opacity = '0';
                    setTimeout(() => alertElement.remove(), 800);
                }, 4000);
            }
        };
    </script>
</body>

</html>