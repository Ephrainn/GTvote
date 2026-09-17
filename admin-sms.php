<?php
require_once 'admin_auth.php';
require_once 'db.php';
require_once 'audit_helper.php';
require_once __DIR__ . '/bms_sms.php';

checkAdminAuth();

$message = '';
$message_type = '';
$users = [];
$recipient_label = 'Selected voters';
$current_target = $_POST['target'] ?? 'selected';
$valid_targets = ['selected', 'approved', 'pending', 'rejected', 'all'];
if (!in_array($current_target, $valid_targets, true)) {
    $current_target = 'selected';
}

$user_query = $conn->query("SELECT id, username, phone, faculty, year, is_approved FROM users ORDER BY username ASC");
if ($user_query) {
    while ($row = $user_query->fetch_assoc()) {
        $users[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = trim($_POST['message'] ?? '');
    $target = $current_target;
    $selected_ids = array_values(array_unique(array_filter(
        array_map('intval', (array)($_POST['recipient_ids'] ?? [])),
        function ($id) {
            return $id > 0;
        }
    )));
    $phones = [];

    if ($body === '') {
        $message = 'Message is required.';
        $message_type = 'error';
    } else {
        if ($target === 'selected') {
            if (empty($selected_ids)) {
                $message = 'Please choose at least one recipient or select a recipient group.';
                $message_type = 'error';
            } else {
                $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
                $sql = "SELECT phone FROM users WHERE id IN ($placeholders) AND phone IS NOT NULL AND phone != ''";
                $stmt = $conn->prepare($sql);
                $types = str_repeat('i', count($selected_ids));
                $stmt->bind_param($types, ...$selected_ids);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) { $phones[] = $row['phone']; }
                $stmt->close();
                $recipient_label = 'Selected voters';
            }
        } elseif ($target === 'approved') {
            $query = $conn->query("SELECT phone FROM users WHERE role = 'voter' AND is_approved = 1 AND phone IS NOT NULL AND phone != ''");
            while ($row = $query->fetch_assoc()) { $phones[] = $row['phone']; }
            $recipient_label = 'Approved voters';
        } elseif ($target === 'pending') {
            $query = $conn->query("SELECT phone FROM users WHERE role = 'voter' AND is_approved = 0 AND phone IS NOT NULL AND phone != ''");
            while ($row = $query->fetch_assoc()) { $phones[] = $row['phone']; }
            $recipient_label = 'Pending registrants';
        } elseif ($target === 'rejected') {
            $query = $conn->query("SELECT phone FROM users WHERE role = 'voter' AND is_approved = -1 AND phone IS NOT NULL AND phone != ''");
            while ($row = $query->fetch_assoc()) { $phones[] = $row['phone']; }
            $recipient_label = 'Rejected voters';
        } else {
            $query = $conn->query("SELECT phone FROM users WHERE role = 'voter' AND phone IS NOT NULL AND phone != ''");
            while ($row = $query->fetch_assoc()) { $phones[] = $row['phone']; }
            $recipient_label = 'All voters';
        }

        if (empty($message_type)) {
            if (empty($phones)) {
                $message = 'No phone numbers were found for the selected recipients.';
                $message_type = 'error';
            } else {
                $sent_count = 0;
                $failed_count = 0;

                foreach (array_unique($phones) as $phone) {
                    try {
                        sendBmsSms($phone, $body);
                        $sent_count++;
                    } catch (RuntimeException $exception) {
                        $failed_count++;
                    }
                }

                if ($sent_count > 0) {
                    $message = "SMS sent to $sent_count recipient(s).";
                    if ($failed_count > 0) {
                        $message .= " $failed_count recipient(s) failed.";
                    }
                    $message_type = 'success';
                    logAudit($conn, 'sms_sent', "Sent SMS to $sent_count recipients ($recipient_label).");
                } else {
                    $message = 'Unable to send SMS. Check your BMS configuration and recipient numbers.';
                    $message_type = 'error';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send SMS - GTvote Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
    .recipient-table th, .recipient-table td { padding: .6rem .5rem; }
    .recipient-table th { font-size: .65rem; letter-spacing: .12em; text-transform: uppercase; }

    /* Table always fits container — no horizontal scroll */
    .recipient-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }
    .recipient-table col.col-check  { width: 2.25rem; }
    .recipient-table col.col-name   { width: 28%; }
    .recipient-table col.col-phone  { width: 34%; }
    .recipient-table col.col-status { width: 28%; }

    /* Every cell: never wrap, clip with ellipsis */
    .recipient-table th,
    .recipient-table td {
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        overflow-wrap: normal !important;
        word-break: normal !important;
    }

    /* Status badge always on one line */
    .sms-status-badge {
        white-space: nowrap !important;
        overflow-wrap: normal;
        word-break: normal;
        display: inline-flex;
        justify-content: center;
    }

    /* Row spacing via margin on tbody rows */
    .recipient-table tbody tr {
        border-bottom: 1px solid #f1f5f9;
    }

    @media (max-width: 767px) {
        .sms-card {
            padding: 1rem !important;
        }
        .sms-card .recipient-list {
            overflow-x: hidden !important;
        }
        /* Tighter column widths on mobile */
        .sms-card .recipient-table col.col-check  { width: 1.75rem; }
        .sms-card .recipient-table col.col-name   { width: 26%; }
        .sms-card .recipient-table col.col-phone  { width: 36%; }
        .sms-card .recipient-table col.col-status { width: 30%; }
        .sms-card .recipient-table th,
        .sms-card .recipient-table td {
            padding: .45rem .3rem;
            font-size: 0.78rem;
        }
        /* Shrink status badge padding on mobile */
        .sms-card .sms-status-badge {
            padding-left: 0.4rem;
            padding-right: 0.4rem;
            font-size: 0.6rem;
        }
        .sms-card .recipient-search {
            min-height: 44px;
            font-size: 16px;
        }
        .sms-card .recipient-header {
            align-items: flex-start;
            flex-direction: column;
        }
        .sms-card .recipient-actions {
            display: flex;
            width: 100%;
            justify-content: space-between;
            gap: .75rem;
            margin-top: .5rem;
        }
        .sms-card .send-row {
            align-items: stretch;
            flex-direction: column;
        }
        .sms-card .send-row button {
            width: 100% !important;
            flex: none;
        }
        .sms-card .send-row span {
            text-align: center;
        }
    }
</style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <div class="max-w-[1440px] mx-auto flex flex-col md:flex-row min-h-[100vh]">
        <?php require_once 'admin_sidebar.php'; ?>

        <main class="flex-1 md:ml-72 p-6 md:p-10 lg:p-12 overflow-y-auto overflow-x-hidden">
            <header class="flex items-center justify-between mb-10 animate-flex flex-col sm:flex-row">
                <div>
                    <h1 class="text-3xl font-extrabold text-slate-900">Send SMS to Voters</h1>
                    <p class="text-sm text-slate-500 mt-1">Compose a message and deliver it to selected voters or voter groups.</p>
                </div>
            </header>

            <?php if ($message !== ''): ?>
                <div class="mb-8 rounded-2xl p-5 <?php echo $message_type === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-800'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="premium-card sms-card p-8 bg-white rounded-3xl shadow-sm">
                <form method="POST" class="space-y-8">
                    <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                        <div class="space-y-6">
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-3">Recipient Group</label>
                                <select id="targetSelect" name="target" class="form-input w-full">
                                    <option value="selected"<?php echo $current_target === 'selected' ? ' selected' : ''; ?>>Selected voters</option>
                                    <option value="approved"<?php echo $current_target === 'approved' ? ' selected' : ''; ?>>Approved voters</option>
                                    <option value="pending"<?php echo $current_target === 'pending' ? ' selected' : ''; ?>>Pending registrants</option>
                                    <option value="rejected"<?php echo $current_target === 'rejected' ? ' selected' : ''; ?>>Rejected voters</option>
                                    <option value="all"<?php echo $current_target === 'all' ? ' selected' : ''; ?>>All voters</option>
                                </select>
                                <p class="text-xs text-slate-500 mt-2">Use the recipient group selector to send a single message to a broad audience.</p>
                            </div>

                            <div class="space-y-3">
                                <label class="block text-sm font-bold text-slate-700">Message</label>
                                <textarea name="message" rows="10" class="form-input w-full resize-none" placeholder="Write your message here..." required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            </div>

                            <div class="send-row flex items-center justify-between gap-3">
                                <button type="submit" class="btn-premium text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:bg-blue-700 transition-all">
                                    <i class="fas fa-mobile-alt mr-2"></i>Send SMS
                                </button>
                                <span class="text-xs text-slate-500">SMS is sent via BMS.</span>
                            </div>
                        </div>

                        <div class="space-y-6">
                            <div class="bg-slate-50 border border-slate-200 rounded-3xl p-5">
                                <div class="recipient-header flex items-center justify-between gap-3 mb-4">
                                    <div>
                                        <h2 class="text-base font-bold text-slate-900">Recipient Selection</h2>
                                        <p class="text-sm text-slate-500 mt-1">If you choose "Selected voters," check recipients below. Otherwise, the selected group controls delivery.</p>
                                    </div>
                                    <div class="recipient-actions flex items-center gap-3">
                                        <button type="button" id="clearRecipients" class="text-sm font-semibold text-slate-600 hover:text-slate-800">
                                            <i class="fas fa-square-minus mr-1"></i>Clear all
                                        </button>
                                        <button type="button" id="selectAllRecipients" class="text-sm font-semibold text-blue-600 hover:text-blue-700">
                                            <i class="fas fa-check-square mr-1"></i>Select all
                                        </button>
                                    </div>
                                </div>
                                <label class="relative block mb-4">
                                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                                    <input type="search" id="recipientSearch" class="recipient-search form-input w-full pl-11"
                                        placeholder="Search by name or phone..." autocomplete="off">
                                </label>
                                <div class="recipient-list max-h-[520px] overflow-y-auto">
                                    <table class="recipient-table w-full text-left">
                                        <colgroup>
                                            <col class="col-check">
                                            <col class="col-name">
                                            <col class="col-phone">
                                            <col class="col-status">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th></th>
                                                <th class="text-slate-500">Name</th>
                                                <th class="text-slate-500">Phone</th>
                                                <th class="text-slate-500">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($users as $user): ?>
                                                <?php $status = isset($user['is_approved']) ? (int)$user['is_approved'] : 0; ?>
                                                <tr class="recipient-row bg-white" data-status="<?php echo $status === 1 ? 'approved' : ($status === -1 ? 'rejected' : 'pending'); ?>">
                                                    <td class="pl-3 pr-2 py-3 align-top">
                                                        <label class="flex items-center gap-2">
                                                            <input type="checkbox" name="recipient_ids[]" value="<?php echo (int)$user['id']; ?>" <?php echo in_array((int)$user['id'], $selected_ids ?? [], true) ? 'checked' : ''; ?> class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-slate-300 rounded">
                                                        </label>
                                                    </td>
                                                    <td class="pr-2 py-3 text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($user['username']); ?></td>
                                                    <td class="pr-2 py-3 text-sm text-slate-600"><?php echo htmlspecialchars($user['phone'] ?? 'No phone'); ?></td>
                                                    <td class="pr-3 py-3 text-sm">
                                                        <span class="sms-status-badge inline-flex rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-[0.2em] <?php echo $status === 1 ? 'bg-emerald-100 text-emerald-700' : ($status === -1 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'); ?>">
                                                            <?php echo $status === 1 ? 'Approved' : ($status === -1 ? 'Rejected' : 'Pending'); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const targetSelect = document.getElementById('targetSelect');
    const recipientRows = Array.from(document.querySelectorAll('.recipient-row'));
    const recipientCheckboxes = Array.from(document.querySelectorAll('input[name="recipient_ids[]"]'));
    const selectAllButton = document.getElementById('selectAllRecipients');
    const clearButton = document.getElementById('clearRecipients');
    const recipientSearch = document.getElementById('recipientSearch');
    let previousTarget = targetSelect ? targetSelect.value : 'selected';

    if (!recipientRows.length || !recipientCheckboxes.length) {
        return;
    }

    function updateRecipientSelection() {
        const target = targetSelect ? targetSelect.value : 'selected';

        recipientRows.forEach(function (row) {
            const checkbox = row.querySelector('input[name="recipient_ids[]"]');
            const status = row.getAttribute('data-status');
            const searchTerm = recipientSearch ? recipientSearch.value.trim().toLowerCase() : '';
            const rowText = row.textContent.toLowerCase();
            let showRow = true;
            let shouldCheck = checkbox && checkbox.checked;

            if (target === 'approved') {
                showRow = status === 'approved';
                shouldCheck = showRow;
            } else if (target === 'pending') {
                showRow = status === 'pending';
                shouldCheck = showRow;
            } else if (target === 'rejected') {
                showRow = status === 'rejected';
                shouldCheck = showRow;
            } else if (target === 'all') {
                showRow = true;
                shouldCheck = true;
            } else {
                showRow = true;
                shouldCheck = checkbox ? checkbox.checked : false;
            }

            if (searchTerm && rowText.indexOf(searchTerm) === -1) {
                showRow = false;
            }

            row.style.display = showRow ? '' : 'none';
            if (checkbox) {
                checkbox.checked = shouldCheck;
            }
        });
    }

    if (targetSelect) {
        targetSelect.addEventListener('change', function () {
            // Group selections should not become recipients when switching back
            // to manual selection.
            if (targetSelect.value === 'selected' && previousTarget !== 'selected') {
                recipientCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = false;
                });
            }

            updateRecipientSelection();
            previousTarget = targetSelect.value;
        });
    }

    if (selectAllButton) {
        selectAllButton.addEventListener('click', function (event) {
            event.preventDefault();
            recipientRows.forEach(function (row) {
                if (row.style.display !== 'none') {
                    const checkbox = row.querySelector('input[name="recipient_ids[]"]');
                    if (checkbox) {
                        checkbox.checked = true;
                    }
                }
            });
        });
    }

    if (clearButton) {
        clearButton.addEventListener('click', function (event) {
            event.preventDefault();
            recipientRows.forEach(function (row) {
                if (row.style.display !== 'none') {
                    const checkbox = row.querySelector('input[name="recipient_ids[]"]');
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                }
            });
        });
    }

    if (recipientSearch) {
        recipientSearch.addEventListener('input', updateRecipientSelection);
    }

    updateRecipientSelection();
});
</script>
</body>
</html>
