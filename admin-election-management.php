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
            case 'add_election':
                $title = trim($_POST['election_title']);
                $description = trim($_POST['description']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;

                if (!empty($title) && !empty($start_date) && !empty($end_date)) {
                    // Validate dates
                    if (strtotime($end_date) > strtotime($start_date)) {
                        // Check if is_active column exists
                        $check_column = $conn->query("SHOW COLUMNS FROM elections LIKE 'is_active'");
                        $has_active_column = ($check_column && $check_column->num_rows > 0);

                        if ($has_active_column) {
                            $stmt = $conn->prepare("INSERT INTO elections (title, description, start_date, end_date, is_active) VALUES (?, ?, ?, ?, ?)");
                            $stmt->bind_param('ssssi', $title, $description, $start_date, $end_date, $is_active);
                        } else {
                            $stmt = $conn->prepare("INSERT INTO elections (title, description, start_date, end_date) VALUES (?, ?, ?, ?)");
                            $stmt->bind_param('ssss', $title, $description, $start_date, $end_date);
                        }

                        if ($stmt->execute()) {
                            $message = 'Election created successfully!';
                            $message_type = 'success';
                            logAudit($conn, 'election_created', "Created election: '$title' ($start_date → $end_date, active: $is_active)");
                        } else {
                            $message = 'Error creating election. Please try again.';
                            $message_type = 'error';
                        }
                        $stmt->close();
                    } else {
                        $message = 'End date must be after start date.';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Please fill in all required fields.';
                    $message_type = 'error';
                }
                break;

            case 'edit_election':
                $election_id = intval($_POST['election_id']);
                $title = trim($_POST['election_title']);
                $description = trim($_POST['description']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;

                if ($election_id > 0 && !empty($title) && !empty($start_date) && !empty($end_date)) {
                    if (strtotime($end_date) > strtotime($start_date)) {
                        // Check if is_active column exists
                        $check_column = $conn->query("SHOW COLUMNS FROM elections LIKE 'is_active'");
                        $has_active_column = ($check_column && $check_column->num_rows > 0);

                        if ($has_active_column) {
                            $stmt = $conn->prepare("UPDATE elections SET title = ?, description = ?, start_date = ?, end_date = ?, is_active = ? WHERE id = ?");
                            $stmt->bind_param('ssssii', $title, $description, $start_date, $end_date, $is_active, $election_id);
                        } else {
                            $stmt = $conn->prepare("UPDATE elections SET title = ?, description = ?, start_date = ?, end_date = ? WHERE id = ?");
                            $stmt->bind_param('ssssi', $title, $description, $start_date, $end_date, $election_id);
                        }

                        if ($stmt->execute()) {
                            $message = 'Election updated successfully!';
                            $message_type = 'success';
                            logAudit($conn, 'election_updated', "Updated election '$title' ($start_date → $end_date, active: $is_active)");
                        } else {
                            $message = 'Error updating election. Please try again.';
                            $message_type = 'error';
                        }
                        $stmt->close();
                    } else {
                        $message = 'End date must be after start date.';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Please fill in all required fields.';
                    $message_type = 'error';
                }
                break;

            case 'toggle_election':
                $election_id = intval($_POST['election_id']);
                if ($election_id > 0) {
                    // Check if is_active column exists
                    $check_column = $conn->query("SHOW COLUMNS FROM elections LIKE 'is_active'");
                    $has_active_column = ($check_column && $check_column->num_rows > 0);

                    if ($has_active_column) {
                        // Get current status
                        $get_status = $conn->prepare("SELECT is_active, title FROM elections WHERE id = ?");
                        $get_status->bind_param('i', $election_id);
                        $get_status->execute();
                        $result = $get_status->get_result();

                        if ($result->num_rows > 0) {
                            $election_data = $result->fetch_assoc();
                            $current_status = $election_data['is_active'];
                            $election_title = $election_data['title'];
                            $new_status = $current_status ? 0 : 1;

                            // Update status
                            $update_stmt = $conn->prepare("UPDATE elections SET is_active = ? WHERE id = ?");
                            $update_stmt->bind_param('ii', $new_status, $election_id);

                            if ($update_stmt->execute()) {
                                $status_text = $new_status ? 'activated' : 'deactivated';
                                $message = "Election '{$election_title}' has been {$status_text} successfully!";
                                $message_type = 'success';
                                logAudit($conn, 'election_toggled', "Election '$election_title' $status_text");
                            } else {
                                $message = 'Error updating election status. Please try again.';
                                $message_type = 'error';
                            }
                            $update_stmt->close();
                        } else {
                            $message = 'Election not found.';
                            $message_type = 'error';
                        }
                        $get_status->close();
                    } else {
                        $message = 'Active status feature is not available. Please run the migration script first.';
                        $message_type = 'error';
                    }
                }
                break;

            case 'delete_election':
                $election_id = intval($_POST['election_id']);
                if ($election_id > 0) {
                    $position_election_check = $conn->query("SHOW COLUMNS FROM positions LIKE 'election_id'");
                    $has_election_id_for_delete = ($position_election_check && $position_election_check->num_rows > 0);

                    if (!$has_election_id_for_delete) {
                        $message = 'This election cannot be deleted because the election-to-position mapping is missing. Please run the database migration first.';
                        $message_type = 'error';
                        break;
                    }

                    $title_stmt = $conn->prepare("SELECT title FROM elections WHERE id = ?");
                    $title_stmt->bind_param('i', $election_id);
                    $title_stmt->execute();
                    $election_title_row = $title_stmt->get_result()->fetch_assoc();
                    $deleted_election_title = $election_title_row['title'] ?? 'Unknown';
                    $title_stmt->close();

                    if ($conn->begin_transaction()) {
                        try {
                            $delete_votes = $conn->prepare("
                                DELETE v FROM votes v
                                JOIN candidates c ON v.candidate_id = c.id
                                JOIN positions p ON c.position_id = p.id
                                WHERE p.election_id = ?
                            ");
                            $delete_votes->bind_param('i', $election_id);
                            $delete_votes->execute();
                            $delete_votes->close();

                            $delete_candidates = $conn->prepare("
                                DELETE c FROM candidates c
                                JOIN positions p ON c.position_id = p.id
                                WHERE p.election_id = ?
                            ");
                            $delete_candidates->bind_param('i', $election_id);
                            $delete_candidates->execute();
                            $delete_candidates->close();

                            $delete_positions = $conn->prepare("DELETE FROM positions WHERE election_id = ?");
                            $delete_positions->bind_param('i', $election_id);
                            $delete_positions->execute();
                            $delete_positions->close();

                            $stmt = $conn->prepare("DELETE FROM elections WHERE id = ?");
                            $stmt->bind_param('i', $election_id);
                            if (!$stmt->execute()) {
                                throw new Exception('Failed to delete election record');
                            }
                            $stmt->close();

                            $conn->commit();
                            $message = 'Election deleted successfully!';
                            $message_type = 'success';
                            logAudit($conn, 'election_deleted', "Deleted election '$deleted_election_title' and all associated records");
                        } catch (Exception $e) {
                            $conn->rollback();
                            $message = 'Error deleting election. Please try again.';
                            $message_type = 'error';
                        }
                    } else {
                        $message = 'Error deleting election. Please try again.';
                        $message_type = 'error';
                    }
                }
                break;

            case 'add_position':
                $title = trim($_POST['position_title']);
                $description = trim($_POST['position_description']);
                $election_id = intval($_POST['election_id']);
                $display_order = intval($_POST['display_order']);

                if (!empty($title) && $election_id > 0) {
                    // Check if positions table has election_id column
                    $check_column = $conn->query("SHOW COLUMNS FROM positions LIKE 'election_id'");
                    $has_election_id = ($check_column && $check_column->num_rows > 0);

                    if ($has_election_id) {
                        $stmt = $conn->prepare("INSERT INTO positions (title, description, election_id, display_order, is_active) VALUES (?, ?, ?, ?, 1)");
                        $stmt->bind_param('ssii', $title, $description, $election_id, $display_order);
                    } else {
                        // Fallback for tables without election_id
                        $stmt = $conn->prepare("INSERT INTO positions (title, description, display_order, is_active) VALUES (?, ?, ?, 1)");
                        $stmt->bind_param('ssi', $title, $description, $display_order);
                    }

                    if ($stmt->execute()) {
                        $message = 'Position added successfully!';
                        $message_type = 'success';
                        // Fetch election name for audit
                        $elec_name_stmt = $conn->prepare("SELECT title FROM elections WHERE id = ?");
                        $elec_name_stmt->bind_param('i', $election_id);
                        $elec_name_stmt->execute();
                        $elec_name = $elec_name_stmt->get_result()->fetch_assoc()['title'] ?? 'Unknown Election';
                        $elec_name_stmt->close();
                        logAudit($conn, 'position_created', "Added position '$title' to election '$elec_name'");
                    } else {
                        $message = 'Error adding position. Please try again.';
                        $message_type = 'error';
                    }
                    $stmt->close();
                } else {
                    $message = 'Please fill in all required fields.';
                    $message_type = 'error';
                }
                break;

            case 'edit_position':
                $position_id = intval($_POST['position_id']);
                $title = trim($_POST['position_title']);
                $description = trim($_POST['position_description']);
                $display_order = intval($_POST['display_order']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;

                if ($position_id > 0 && !empty($title)) {
                    $stmt = $conn->prepare("UPDATE positions SET title = ?, description = ?, display_order = ?, is_active = ? WHERE id = ?");
                    $stmt->bind_param('ssiii', $title, $description, $display_order, $is_active, $position_id);

                    if ($stmt->execute()) {
                        $message = 'Position updated successfully!';
                        $message_type = 'success';
                        $active_label = $is_active ? 'active' : 'inactive';
                        logAudit($conn, 'position_updated', "Updated position '$title' (set to $active_label)");
                    } else {
                        $message = 'Error updating position. Please try again.';
                        $message_type = 'error';
                    }
                    $stmt->close();
                } else {
                    $message = 'Please fill in all required fields.';
                    $message_type = 'error';
                }
                break;

            case 'delete_position':
                $position_id = intval($_POST['position_id']);
                if ($position_id > 0) {
                    // Check if position has any votes
                    $check_votes = $conn->prepare("
                        SELECT COUNT(*) as vote_count 
                        FROM votes v 
                        JOIN candidates c ON v.candidate_id = c.id 
                        WHERE c.position_id = ?
                    ");
                    $check_votes->bind_param('i', $position_id);
                    $check_votes->execute();
                    $vote_result = $check_votes->get_result();
                    $vote_count = $vote_result->fetch_assoc()['vote_count'];
                    $check_votes->close();

                    if ($vote_count > 0) {
                        $message = "Cannot delete position. This position has $vote_count vote(s). Positions with votes cannot be deleted to maintain election integrity.";
                        $message_type = 'error';
                    } else {
                        // Fetch position title before deleting
                        $pos_title_stmt = $conn->prepare("SELECT title FROM positions WHERE id = ?");
                        $pos_title_stmt->bind_param('i', $position_id);
                        $pos_title_stmt->execute();
                        $deleted_pos_title = $pos_title_stmt->get_result()->fetch_assoc()['title'] ?? 'Unknown';
                        $pos_title_stmt->close();

                        // Also delete candidates for this position
                        $delete_candidates = $conn->prepare("DELETE FROM candidates WHERE position_id = ?");
                        $delete_candidates->bind_param('i', $position_id);
                        $delete_candidates->execute();
                        $delete_candidates->close();

                        $stmt = $conn->prepare("DELETE FROM positions WHERE id = ?");
                        $stmt->bind_param('i', $position_id);

                        if ($stmt->execute()) {
                            $message = 'Position and associated candidates deleted successfully!';
                            $message_type = 'success';
                            logAudit($conn, 'position_deleted', "Deleted position '$deleted_pos_title' and its candidates");
                        } else {
                            $message = 'Error deleting position. Please try again.';
                            $message_type = 'error';
                        }
                        $stmt->close();
                    }
                }
                break;
        }
    }
}

// Check if positions table has election_id column
$check_election_column = $conn->query("SHOW COLUMNS FROM positions LIKE 'election_id'");
$has_election_id_column = ($check_election_column && $check_election_column->num_rows > 0);

// Check if elections table has is_active column
$check_active_column = $conn->query("SHOW COLUMNS FROM elections LIKE 'is_active'");
$has_active_column = ($check_active_column && $check_active_column->num_rows > 0);

// Fetch all elections
$elections = [];
$elections_result = $conn->query("SELECT * FROM elections ORDER BY start_date DESC");
if ($elections_result) {
    while ($row = $elections_result->fetch_assoc()) {
        $elections[] = $row;
    }
}

// Fetch all positions
$positions = [];
if ($has_election_id_column) {
    $positions_query = "
        SELECT p.*, e.title as election_title, e.is_active as election_active,
               COALESCE(c.candidate_count, 0) as candidate_count,
               COALESCE(v.vote_count, 0) as vote_count
        FROM positions p 
        LEFT JOIN elections e ON p.election_id = e.id
        LEFT JOIN (
            SELECT position_id, COUNT(*) as candidate_count 
            FROM candidates 
            GROUP BY position_id
        ) c ON p.id = c.position_id
        LEFT JOIN (
            SELECT c.position_id, COUNT(*) as vote_count 
            FROM votes v 
            JOIN candidates c ON v.candidate_id = c.id 
            GROUP BY c.position_id
        ) v ON p.id = v.position_id
        ORDER BY p.display_order, p.title
    ";
} else {
    $positions_query = "
        SELECT p.*,
               COALESCE(c.candidate_count, 0) as candidate_count,
               COALESCE(v.vote_count, 0) as vote_count
        FROM positions p 
        LEFT JOIN (
            SELECT position_id, COUNT(*) as candidate_count 
            FROM candidates 
            GROUP BY position_id
        ) c ON p.id = c.position_id
        LEFT JOIN (
            SELECT c.position_id, COUNT(*) as vote_count 
            FROM votes v 
            JOIN candidates c ON v.candidate_id = c.id 
            GROUP BY c.position_id
        ) v ON p.id = v.position_id
        ORDER BY p.display_order, p.title
    ";
}

$positions_result = $conn->query($positions_query);
if ($positions_result) {
    while ($row = $positions_result->fetch_assoc()) {
        $positions[] = $row;
    }
} ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Management - GTvote</title>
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

        .tab-active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
        }

        .tab-inactive {
            background: white;
            color: #64748b;
        }

        .tab-inactive:hover {
            color: var(--primary);
            background: #f1f5f9;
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
            <!-- Mobile Header -->
            <header class="md:hidden flex items-center justify-between mb-8 pr-14">
                <h1 class="text-xl font-bold text-gray-900 tracking-tight">Manage Elections</h1>
            </header>


            
            <!-- Delete Election Modal -->
            <div id="delete-election-modal" class="modal fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop">
                <div class="bg-white p-8 rounded-2xl shadow-2xl max-w-md w-full border border-gray-100 animate-fade-in">
                    <div class="text-center mb-6">
                        <div
                            class="w-16 h-16 bg-red-50 text-red-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-sm">
                            <i class="fas fa-trash-alt text-2xl"></i>
                        </div>
                        <h3 class="text-2xl font-extrabold text-gray-900">Delete Election</h3>
                        <p id="election-modal-text" class="text-xs text-gray-500 font-medium mt-2 leading-relaxed px-4">
                        </p>
                    </div>

                    <form method="POST" id="delete-election-form" class="flex flex-col gap-3">
                        <input type="hidden" name="action" value="delete_election">
                        <input type="hidden" name="election_id" id="delete-election-id">

                        <button type="submit"
                            class="w-full py-4 bg-red-600 text-white rounded-xl font-bold hover:bg-red-700 transition-all shadow-lg shadow-red-100 transform hover:scale-[1.02] active:scale-[0.98]">
                            Confirm Deletion
                        </button>
                        <button type="button" onclick="hideModal('delete-election-modal')"
                            class="w-full py-4 bg-gray-50 text-gray-500 rounded-xl font-bold hover:bg-gray-100 transition-all uppercase text-[10px] tracking-widest">
                            Cancel
                        </button>
                    </form>
                </div>
            </div>

            <!-- Edit Election Modal -->
            <div id="edit-election-modal" class="modal fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop">
                <div class="bg-white p-8 rounded-2xl shadow-2xl max-w-lg w-full border border-gray-100 animate-fade-in">
                    <div class="flex items-center gap-4 mb-8">
                        <div
                            class="w-12 h-12 bg-[#1e54cc] rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-extrabold text-gray-900">Edit Election</h3>
                            <p class="text-xs text-gray-500 font-medium tracking-wide px-1">Update election details</p>
                        </div>
                    </div>

                    <form method="POST" id="edit-election-form" class="space-y-6">
                        <input type="hidden" name="action" value="edit_election">
                        <input type="hidden" name="election_id" id="edit-election-id">

                        <div>
                            <label for="edit-election-title"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Election
                                Title *</label>
                            <input type="text" name="election_title" id="edit-election-title" required
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <div>
                            <label for="edit-election-description"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Description</label>
                            <textarea name="description" id="edit-election-description" rows="3"
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium resize-none"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="edit-start-date"
                                    class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Start
                                    Date &amp; Time *</label>
                                <input type="datetime-local" name="start_date" id="edit-start-date" required
                                    class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                            </div>
                            <div>
                                <label for="edit-end-date"
                                    class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">End
                                    Date &amp; Time *</label>
                                <input type="datetime-local" name="end_date" id="edit-end-date" required
                                    class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                            </div>
                        </div>

                        <div class="flex items-center gap-3 px-1 py-1">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_active" id="edit-is-active" class="sr-only peer">
                                <div
                                    class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#1e54cc]">
                                </div>
                            </label>
                            <span class="text-xs font-bold text-gray-700">Active Election Status</span>
                        </div>

                        <div class="flex gap-3 pt-4 border-t border-blue-500/50">
                            <button type="submit"
                                class="flex-1 py-4 bg-gray-900 text-white rounded-xl font-bold shadow-lg shadow-gray-200 hover:bg-black transition-all transform hover:scale-[1.02] active:scale-[0.98]">
                                Save Changes
                            </button>
                            <button type="button" onclick="hideModal('edit-election-modal')"
                                class="flex-1 py-4 bg-gray-50 text-gray-500 rounded-xl font-bold hover:bg-gray-100 transition-all uppercase text-[10px] tracking-widest">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Delete Position Modal -->
            <div id="delete-position-modal" class="modal fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop">
                <div class="bg-white p-8 rounded-2xl shadow-2xl max-w-md w-full border border-gray-100 animate-fade-in">
                    <div class="text-center mb-6">
                        <div
                            class="w-16 h-16 bg-red-50 text-red-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-sm">
                            <i class="fas fa-exclamation-triangle text-2xl"></i>
                        </div>
                        <h3 class="text-2xl font-extrabold text-gray-900">Delete Position</h3>
                        <p id="position-modal-text" class="text-xs text-gray-500 font-medium mt-2 leading-relaxed px-4">
                        </p>
                    </div>

                    <form method="POST" id="delete-position-form" class="flex flex-col gap-3">
                        <input type="hidden" name="action" value="delete_position">
                        <input type="hidden" name="position_id" id="delete-position-id">

                        <button type="submit"
                            class="w-full py-4 bg-red-600 text-white rounded-xl font-bold hover:bg-red-700 transition-all shadow-lg shadow-red-100 transform hover:scale-[1.02] active:scale-[0.98]">
                            Confirm Deletion
                        </button>
                        <button type="button" onclick="hideModal('delete-position-modal')"
                            class="w-full py-4 bg-gray-50 text-gray-500 rounded-xl font-bold hover:bg-gray-100 transition-all uppercase text-[10px] tracking-widest">
                            Cancel
                        </button>
                    </form>
                </div>
            </div>

            <!-- Toggle Election Confirmation Modal -->
            <div id="toggle-election-modal" class="modal fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop">
                <div class="bg-white p-8 rounded-2xl shadow-2xl max-w-md w-full border border-gray-100 animate-fade-in"
                    id="toggle-modal-container">
                    <div class="text-center mb-6">
                        <div class="w-20 h-20 mx-auto mb-6 rounded-2xl flex items-center justify-center shadow-lg"
                            id="toggle-icon-container">
                            <i id="toggle-icon" class="text-4xl text-white"></i>
                        </div>
                        <h3 id="toggle-title" class="text-3xl font-black text-gray-900 tracking-tighter mb-2"></h3>
                        <p id="toggle-election-name"
                            class="text-sm font-bold text-blue-600 uppercase tracking-widest mb-4"></p>
                    </div>

                    <div id="toggle-message" class="text-center mb-8"></div>

                    <div class="flex flex-col gap-3">
                        <button type="button" onclick="confirmToggleElection()" id="toggle-confirm-btn"
                            class="w-full py-4 text-white rounded-xl font-bold shadow-lg transition-all transform hover:scale-[1.02] active:scale-[0.98]">
                            Confirm
                        </button>
                        <button type="button" onclick="hideModal('toggle-election-modal')" id="toggle-cancel-btn"
                            class="w-full py-4 bg-gray-50 text-gray-500 rounded-xl font-bold hover:bg-gray-100 transition-all uppercase text-[10px] tracking-widest">
                            Cancel
                        </button>
                    </div>
                </div>
            </div>

            <!-- Edit Position Modal -->
            <div id="edit-position-modal" class="modal fixed inset-0 z-[100] hidden items-center justify-center modal-backdrop">
                <div class="bg-white p-8 rounded-2xl shadow-2xl max-w-lg w-full border border-gray-100 animate-fade-in">
                    <div class="flex items-center gap-4 mb-8">
                        <div
                            class="w-12 h-12 bg-[#1e54cc] rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-extrabold text-gray-900">Edit Position</h3>
                            <p class="text-xs text-gray-500 font-medium tracking-wide px-1">Update role details</p>
                        </div>
                    </div>

                    <form method="POST" id="edit-position-form" class="space-y-6">
                        <input type="hidden" name="action" value="edit_position">
                        <input type="hidden" name="position_id" id="edit-position-id">

                        <div>
                            <label for="edit-position-title"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Position
                                Title *</label>
                            <input type="text" name="position_title" id="edit-position-title" required
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <div>
                            <label for="edit-position-description"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Description</label>
                            <textarea name="position_description" id="edit-position-description" rows="3"
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium resize-none"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="edit-display-order"
                                    class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2 px-1">Display
                                    Order</label>
                                <input type="number" name="display_order" id="edit-display-order" min="1"
                                    class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                            </div>
                            <div class="flex items-center gap-3 px-1 mt-6">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="is_active" id="edit-is-active" class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#1e54cc]">
                                    </div>
                                </label>
                                <span class="text-xs font-bold text-gray-700">Active</span>
                            </div>
                        </div>

                        <div class="flex gap-3 pt-4 border-t border-blue-500/50">
                            <button type="submit"
                                class="flex-1 py-4 bg-gray-900 text-white rounded-xl font-bold shadow-lg shadow-gray-200 hover:bg-black transition-all transform hover:scale-[1.02] active:scale-[0.98]">
                                Save Changes
                            </button>
                            <button type="button" onclick="hideModal('edit-position-modal')"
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
                    <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Election Management</h2>
                    <p class="text-sm text-gray-500 font-medium">Manage elections, positions, and voting structure.</p>
                </div>
                <div class="hidden sm:flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-sm font-bold text-gray-900"><?php echo count($elections); ?> Total Elections</p>
                        <span class="text-[10px] font-bold text-blue-500 uppercase">System Registry</span>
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

            <!-- Tab Navigation -->
            <div class="flex mb-10 bg-white border border-gray-100 rounded-2xl p-1.5 shadow-sm max-w-md animate-fade-in"
                style="animation-delay: 0.1s">
                <button onclick="showTab('elections')" id="elections-tab"
                    class="tab-active flex-1 py-3 px-6 rounded-xl font-bold text-sm transition-all duration-300">
                    <i class="fas fa-calendar-alt mr-2"></i> Elections
                </button>
                <button onclick="showTab('positions')" id="positions-tab"
                    class="tab-inactive flex-1 py-3 px-6 rounded-xl font-bold text-sm transition-all duration-300">
                    <i class="fas fa-layer-group mr-2"></i> Positions
                </button>
            </div>

            <!-- Elections Tab -->
            <div id="elections-content" class="tab-content">
                <!-- Add New Election Card -->
                <div class="premium-card p-8 mb-12 animate-fade-in border-blue-100/50 bg-blue-50/10"
                    style="animation-delay: 0.2s">
                    <div class="flex items-center gap-4 mb-8">
                        <div
                            class="w-12 h-12 bg-[#1e54cc] rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-extrabold text-gray-900">Create New Election</h3>
                            <p class="text-xs text-gray-500 font-medium tracking-wide">Set up a new voting event</p>
                        </div>
                    </div>

                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <input type="hidden" name="action" value="add_election">

                        <div class="md:col-span-2">
                            <label for="election_title"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">Election
                                Title *</label>
                            <input type="text" name="election_title" id="election_title"
                                placeholder="e.g. Presidential Election 2026" required
                                class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <div class="md:col-span-2">
                            <label for="description"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">Description</label>
                            <textarea name="description" id="description" rows="2"
                                placeholder="Briefly describe the purpose of this election..."
                                class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium resize-none"></textarea>
                        </div>

                        <div>
                            <label for="start_date"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">Start
                                Date &amp; Time *</label>
                            <input type="datetime-local" name="start_date" id="start_date" required
                                class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <div>
                            <label for="end_date"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">End
                                Date &amp; Time *</label>
                            <input type="datetime-local" name="end_date" id="end_date" required
                                class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <div class="md:col-span-2">
                            <label class="flex items-center cursor-pointer group mt-2">
                                <input type="checkbox" name="is_active" id="is_active" checked class="hidden peer">
                                <div
                                    class="w-5 h-5 border-2 border-gray-200 rounded-md mr-3 flex items-center justify-center peer-checked:bg-[#1e54cc] peer-checked:border-blue-600 transition-all">
                                    <i class="fas fa-check text-[10px] text-white"></i>
                                </div>
                                <span
                                    class="text-sm font-bold text-gray-600 group-hover:text-gray-900 transition-colors">Mark
                                    as Active Election</span>
                            </label>
                        </div>

                        <div class="md:col-span-2 flex justify-end">
                            <button type="submit" class="btn-premium px-10 py-4 shadow-xl">
                                <i class="fas fa-plus mr-2"></i> Create Election
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Current Elections List header -->
                <div class="flex items-center justify-between mb-8 animate-fade-in" style="animation-delay: 0.3s">
                    <h3 class="text-2xl font-extrabold text-gray-900 tracking-tight">Active & Past Elections</h3>
                    <div
                        class="bg-gray-100 px-4 py-1.5 rounded-full text-[10px] font-bold text-gray-500 uppercase tracking-widest">
                        Catalogue Registry
                    </div>
                </div>

                <?php if (empty($elections)): ?>
                    <div class="premium-card p-12 text-center animate-fade-in" style="animation-delay: 0.4s">
                        <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-calendar-times text-2xl text-gray-300"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">No Elections Yet</h3>
                        <p class="text-sm text-gray-500 font-medium mb-6 max-w-xs mx-auto">
                            Get started by creating your first election using the form above.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 animate-fade-in" style="animation-delay: 0.4s">
                        <?php foreach ($elections as $election): ?>
                            <?php
                            $start_date = strtotime($election['start_date']);
                            $end_date = strtotime($election['end_date']);
                            $current_date = time();

                            if (isset($election['is_active']) && $election['is_active'] == 0) {
                                $status_label = 'Deactivated';
                                $status_bg = 'bg-orange-100/50';
                                $status_text = 'text-orange-600';
                            } elseif ($current_date < $start_date) {
                                $status_label = 'Upcoming';
                                $status_bg = 'bg-slate-100';
                                $status_text = 'text-slate-600';
                            } elseif ($current_date >= $start_date && $current_date <= $end_date) {
                                $status_label = 'Active';
                                $status_bg = 'bg-green-100/50';
                                $status_text = 'text-green-600';
                            } else {
                                $status_label = 'Completed';
                                $status_bg = 'bg-blue-100/50';
                                $status_text = 'text-blue-600';
                            }
                            ?>
                            <div class="premium-card p-6 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between mb-4">
                                        <span
                                            class="px-2.5 py-1 <?php echo $status_bg; ?> <?php echo $status_text; ?> rounded-lg text-[10px] font-black uppercase tracking-widest">
                                            <?php echo $status_label; ?>
                                        </span>
                                        <div
                                            class="flex items-center text-[10px] font-bold text-black uppercase tracking-widest">
                                            <i class="fas fa-id-badge mr-2"></i> ID #<?php echo $election['id']; ?>
                                        </div>
                                    </div>
                                    <h4 class="text-xl font-extrabold text-gray-900 mb-2">
                                        <?php echo htmlspecialchars($election['title']); ?>
                                    </h4>
                                    <p class="text-[11px] text-gray-500 font-medium mb-6 line-clamp-2">
                                        <?php echo htmlspecialchars($election['description'] ?: 'No description provided.'); ?>
                                    </p>

                                    <div class="grid grid-cols-2 gap-4 mb-6">
                                        <div class="bg-gray-50/50 p-3 rounded-xl border border-gray-100/50">
                                            <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1">Starts
                                            </p>
                                            <p class="text-xs font-bold text-gray-900">
                                                <?php echo date('M j, Y', $start_date); ?>
                                            </p>
                                            <p class="text-[10px] text-gray-500 font-medium"><?php echo date('g:i A', $start_date); ?></p>
                                        </div>
                                        <div class="bg-gray-50/50 p-3 rounded-xl border border-gray-100/50">
                                            <p class="text-[9px] font-bold text-gray-400 uppercase tracking-widest mb-1">Ends
                                            </p>
                                            <p class="text-xs font-bold text-gray-900"><?php echo date('M j, Y', $end_date); ?>
                                            </p>
                                            <p class="text-[10px] text-gray-500 font-medium"><?php echo date('g:i A', $end_date); ?></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 pt-4 border-t border-blue-500/50">
                                    <button
                                        onclick="showEditElectionModal(<?php echo $election['id']; ?>, '<?php echo addslashes($election['title']); ?>', '<?php echo addslashes($election['description']); ?>', '<?php echo date('Y-m-d\TH:i', strtotime($election['start_date'])); ?>', '<?php echo date('Y-m-d\TH:i', strtotime($election['end_date'])); ?>', <?php echo ($has_active_column && isset($election['is_active']) && $election['is_active']) ? 'true' : 'false'; ?>)"
                                        class="flex-1 py-2.5 bg-gray-50 text-gray-900 rounded-lg text-[11px] font-black uppercase tracking-widest hover:bg-gray-100 transition-all font-bold">
                                        Edit
                                    </button>
                                    <?php if ($has_active_column): ?>
                                        <button
                                            onclick="toggleElectionStatus(<?php echo $election['id']; ?>, '<?php echo addslashes($election['title']); ?>', '<?php echo $election['is_active'] ? 'deactivate' : 'activate'; ?>')"
                                            class="flex-1 py-2.5 bg-gray-50 text-gray-900 rounded-lg text-[11px] font-black uppercase tracking-widest hover:bg-gray-100 transition-all font-bold">
                                            <?php echo $election['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    <?php endif; ?>
                                    <button
                                        onclick="showDeleteElectionModal(<?php echo $election['id']; ?>, '<?php echo addslashes($election['title']); ?>')"
                                        class="p-2.5 text-red-500 hover:bg-red-50 rounded-lg transition-all">
                                        <i class="fas fa-trash-alt text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Positions Tab -->
            <div id="positions-content" class="tab-content hidden">
                <!-- Add New Position Form -->
                <div class="premium-card p-8 mb-12 animate-fade-in border-blue-100/50 bg-blue-50/10"
                    style="animation-delay: 0.2s">
                    <div class="flex items-center gap-4 mb-8">
                        <div
                            class="w-12 h-12 bg-blue-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-extrabold text-gray-900">Add New Position</h3>
                            <p class="text-xs text-gray-500 font-medium tracking-wide">Create a new voting role</p>
                        </div>
                    </div>

                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <input type="hidden" name="action" value="add_position">

                        <div>
                            <label for="position_title"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">Position
                                Title *</label>
                            <input type="text" name="position_title" id="position_title"
                                placeholder="e.g. President" required
                                class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <?php if ($has_election_id_column && !empty($elections)): ?>
                            <div>
                                <label for="election_id"
                                    class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">Election *</label>
                                <select name="election_id" id="election_id" required
                                    class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium appearance-none">
                                    <option value="">Select an election...</option>
                                    <?php foreach ($elections as $election): ?>
                                        <option value="<?php echo $election['id']; ?>">
                                            <?php echo htmlspecialchars($election['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="election_id" value="1">
                        <?php endif; ?>

                        <div class="md:col-span-2">
                            <label for="position_description"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">Description</label>
                            <textarea name="position_description" id="position_description" rows="2"
                                placeholder="Describe the responsibilities of this role..."
                                class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium resize-none"></textarea>
                        </div>

                        <div>
                            <label for="display_order"
                                class="block text-[10px] font-bold text-black uppercase tracking-widest mb-2">Display
                                Order</label>
                            <input type="number" name="display_order" id="display_order" min="1"
                                value="<?php echo count($positions) + 1; ?>"
                                class="w-full px-4 py-3 bg-white border border-gray-100 rounded-xl focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all outline-none font-medium">
                        </div>

                        <div class="md:col-span-2 flex justify-end">
                            <button type="submit" class="btn-premium px-10 py-4 shadow-xl">
                                <i class="fas fa-plus mr-2"></i> Add Position
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Current Positions -->
                <div class="flex items-center justify-between mb-8 animate-fade-in" style="animation-delay: 0.3s">
                    <h3 class="text-2xl font-extrabold text-gray-900 tracking-tight">Current Voting Positions</h3>
                    <div
                        class="bg-gray-100 px-4 py-1.5 rounded-full text-[10px] font-bold text-gray-500 uppercase tracking-widest">
                        Position Registry
                    </div>
                </div>

                <?php if (empty($positions)): ?>
                    <div class="premium-card p-12 text-center animate-fade-in" style="animation-delay: 0.4s">
                        <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-layer-group text-2xl text-gray-300"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">No Positions Yet</h3>
                        <p class="text-sm text-gray-500 font-medium mb-6 max-w-xs mx-auto">
                            Add voting roles using the form above to start organizing your election candidates.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 animate-fade-in" style="animation-delay: 0.4s">
                        <?php foreach ($positions as $position): ?>
                            <div class="premium-card p-6 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between mb-4">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="px-2.5 py-1 <?php echo ($position['is_active'] && (!isset($position['election_active']) || $position['election_active'])) ? 'bg-green-100/50 text-green-600' : 'bg-slate-100 text-slate-500'; ?> rounded-lg text-[10px] font-black uppercase tracking-widest">
                                                <?php 
                                                if (isset($position['election_active']) && !$position['election_active']) echo 'Election Deactivated';
                                                elseif (!$position['is_active']) echo 'Inactive';
                                                else echo 'Active';
                                                ?>
                                            </span>
                                            <span
                                                class="px-2.5 py-1 bg-blue-100/50 text-blue-600 rounded-lg text-[10px] font-black uppercase tracking-widest">
                                                <?php echo $position['candidate_count']; ?> Candidates
                                            </span>
                                            <?php if ($position['vote_count'] > 0): ?>
                                                <span
                                                    class="px-2.5 py-1 bg-yellow-100/50 text-yellow-600 rounded-lg text-[10px] font-black uppercase tracking-widest">
                                                    <?php echo $position['vote_count']; ?> Votes
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div
                                            class="flex items-center text-[10px] font-bold text-black uppercase tracking-widest">
                                            <i class="fas fa-sort mr-2"></i> Order: <?php echo $position['display_order']; ?>
                                        </div>
                                    </div>

                                    <h4 class="text-xl font-extrabold text-gray-900 mb-2">
                                        <?php echo htmlspecialchars($position['title']); ?>
                                    </h4>

                                    <?php if ($has_election_id_column && isset($position['election_title'])): ?>
                                        <div
                                            class="flex items-center text-[10px] font-black text-blue-600 uppercase tracking-widest mb-4">
                                            <i class="fas fa-calendar-alt mr-2"></i>
                                            <?php echo htmlspecialchars($position['election_title']); ?>
                                        </div>
                                    <?php endif; ?>

                                    <p class="text-[11px] text-gray-500 font-medium mb-6 line-clamp-2">
                                        <?php echo htmlspecialchars($position['description'] ?: 'No description provided.'); ?>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 pt-4 border-t border-blue-500/50">
                                    <button
                                        onclick="showEditPositionModal(<?php echo $position['id']; ?>, '<?php echo addslashes($position['title']); ?>', '<?php echo addslashes($position['description']); ?>', <?php echo $position['display_order']; ?>, <?php echo $position['is_active'] ? 'true' : 'false'; ?>)"
                                        class="flex-1 py-2.5 bg-gray-50 text-gray-900 rounded-lg text-[11px] font-black uppercase tracking-widest hover:bg-gray-100 transition-all font-bold">
                                        Edit
                                    </button>

                                    <?php if ($position['vote_count'] > 0): ?>
                                        <button disabled
                                            title="Cannot delete: position has <?php echo $position['vote_count']; ?> votes"
                                            class="p-2.5 text-gray-300 cursor-not-allowed">
                                            <i class="fas fa-shield-alt text-xs"></i>
                                        </button>
                                    <?php else: ?>
                                        <button
                                            onclick="showDeletePositionModal(<?php echo $position['id']; ?>, '<?php echo addslashes($position['title']); ?>')"
                                            class="p-2.5 text-red-500 hover:bg-red-50 rounded-lg transition-all">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer Actions -->
            <div class="text-center mt-16 mb-8">
                <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                    <a href="admin-dashboard.php"
                        class="px-8 py-4 bg-white border border-gray-100 rounded-xl text-gray-900 font-bold text-sm hover:bg-gray-50 transition-all flex items-center gap-3 shadow-sm">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <a href="admin-candidate-management.php"
                        class="btn-premium px-8 py-4">
                        <i class="fas fa-user-tie mr-2"></i> Manage Candidates
                    </a>
                </div>

                <!-- Footer Info -->
                <div class="mt-8 text-sm text-gray-500">
                    <p>GTvote Election Management • Democratic Process Administration</p>
                </div>
            </div>
    </div>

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
        // Tab functionality
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });

            // Remove active class from all tabs
            document.querySelectorAll('[id$="-tab"]').forEach(tab => {
                tab.classList.remove('tab-active');
                tab.classList.add('tab-inactive');
            });

            // Show selected tab content
            document.getElementById(tabName + '-content').classList.remove('hidden');

            // Add active class to selected tab
            document.getElementById(tabName + '-tab').classList.remove('tab-inactive');
            document.getElementById(tabName + '-tab').classList.add('tab-active');
        }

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

        // Election modal functions
        function showDeleteElectionModal(electionId, electionTitle) {
            document.getElementById('delete-election-id').value = electionId;
            document.getElementById('election-modal-text').innerHTML = `Are you sure you want to delete election "<strong>${electionTitle}</strong>"?<br><br><small class="text-gray-600">This will delete the election, its positions, candidates, and all vote records tied to it. This action cannot be undone.</small>`;
            showModal('delete-election-modal');
        }

        // Global variables for toggle functionality
        let currentToggleElectionId = null;
        let currentToggleAction = null;

        // Toggle election active status
        function toggleElectionStatus(electionId, electionTitle, action) {
            currentToggleElectionId = electionId;
            currentToggleAction = action;

            const modal = document.getElementById('toggle-election-modal');
            const container = document.getElementById('toggle-modal-container');
            const iconContainer = document.getElementById('toggle-icon-container');
            const icon = document.getElementById('toggle-icon');
            const title = document.getElementById('toggle-title');
            const electionName = document.getElementById('toggle-election-name');
            const message = document.getElementById('toggle-message');
            const confirmBtn = document.getElementById('toggle-confirm-btn');
            const cancelBtn = document.getElementById('toggle-cancel-btn');

            if (action === 'activate') {
                // Activation styling
                container.className = 'bg-white p-8 rounded-2xl shadow-2xl max-w-md w-full border-t-4 border-green-500';
                iconContainer.className = 'w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center bg-green-100';
                icon.className = 'fas fa-toggle-on text-3xl text-green-600';
                title.textContent = 'Activate Election';
                title.className = 'text-2xl font-bold mb-2 text-green-700';
                electionName.innerHTML = `"<strong>${electionTitle}</strong>"`;

                message.innerHTML = `
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <h4 class="font-semibold text-green-800 mb-2">✅ This will enable the election:</h4>
                        <ul class="text-sm text-green-700 space-y-1">
                            <li>• Users can participate and cast votes</li>
                            <li>• Election appears in active voting lists</li>
                            <li>• Voting interface becomes accessible</li>
                        </ul>
                    </div>
                `;

                confirmBtn.textContent = 'Yes, Activate Election';
                confirmBtn.className = 'px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-xl font-medium transition-all duration-200 transform hover:scale-105';
                cancelBtn.textContent = 'Cancel';

            } else {
                // Deactivation styling
                container.className = 'bg-white p-8 rounded-2xl shadow-2xl max-w-md w-full border-t-4 border-orange-500';
                iconContainer.className = 'w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center bg-orange-100';
                icon.className = 'fas fa-toggle-off text-3xl text-orange-600';
                title.textContent = 'Deactivate Election';
                title.className = 'text-2xl font-bold mb-2 text-orange-700';
                electionName.innerHTML = `"<strong>${electionTitle}</strong>"`;

                message.innerHTML = `
                    <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                        <h4 class="font-semibold text-orange-800 mb-2">⚠️ This will temporarily disable the election:</h4>
                        <ul class="text-sm text-orange-700 space-y-1">
                            <li>• Users cannot vote in this election</li>
                            <li>• Election hidden from voting interfaces</li>
                            <li>• ExistinGTvotes are preserved safely</li>
                        </ul>
                    </div>
                `;

                confirmBtn.textContent = 'Yes, Deactivate Election';
                confirmBtn.className = 'px-6 py-3 bg-orange-600 hover:bg-orange-700 text-white rounded-xl font-medium transition-all duration-200 transform hover:scale-105';
                cancelBtn.textContent = 'Keep Active';
            }

            showModal('toggle-election-modal');
        }

        // Confirm the toggle action
        function confirmToggleElection() {
            if (currentToggleElectionId && currentToggleAction) {
                // Show loading state
                const confirmBtn = document.getElementById('toggle-confirm-btn');
                const originalText = confirmBtn.textContent;
                confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
                confirmBtn.disabled = true;

                // Create a form and submit it
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'toggle_election';

                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'election_id';
                idInput.value = currentToggleElectionId;

                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        function showEditElectionModal(electionId, title, description, startDate, endDate, isActive) {
            document.getElementById('edit-election-id').value = electionId;
            document.getElementById('edit-election-title').value = title;
            document.getElementById('edit-election-description').value = description;
            document.getElementById('edit-start-date').value = startDate;
            document.getElementById('edit-end-date').value = endDate;
            document.getElementById('edit-is-active').checked = isActive;
            showModal('edit-election-modal');
        }

        // Position modal functions
        function showDeletePositionModal(positionId, positionTitle) {
            document.getElementById('delete-position-id').value = positionId;
            document.getElementById('position-modal-text').innerHTML = `Are you sure you want to delete position "<strong>${positionTitle}</strong>"?<br><br><small class="text-gray-600">This will also delete all candidates for this position. This action cannot be undone.</small>`;
            showModal('delete-position-modal');
        }

        function showEditPositionModal(positionId, title, description, displayOrder, isActive) {
            document.getElementById('edit-position-id').value = positionId;
            document.getElementById('edit-position-title').value = title;
            document.getElementById('edit-position-description').value = description;
            document.getElementById('edit-display-order').value = displayOrder;
            document.getElementById('edit-is-active').checked = isActive;
            showModal('edit-position-modal');
        }

        // Auto-hide alerts
        window.onload = function () {
            const alertElement = document.querySelector('.alert');
            if (alertElement) {
                setTimeout(() => {
                    alertElement.style.transition = 'opacity 0.5s';
                    alertElement.style.opacity = '0';
                    setTimeout(() => alertElement.remove(), 500);
                }, 5000);
            }

            // Set minimum datetime to now for new elections
            const now = new Date();
            now.setSeconds(0, 0);
            const pad = n => String(n).padStart(2, '0');
            const minDatetime = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
            document.getElementById('start_date').min = minDatetime;
            document.getElementById('end_date').min = minDatetime;

            // Update end datetime minimum when start datetime changes
            document.getElementById('start_date').addEventListener('change', function () {
                document.getElementById('end_date').min = this.value;
            });
        };
    </script>
</body>

</html>