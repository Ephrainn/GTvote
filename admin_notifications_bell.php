<?php
/**
 * Admin notifications bell — include on any admin page.
 * Requires $conn to be available before including.
 *
 * AJAX endpoints (triggered only when _notif_action is present):
 *   POST _notif_action=mark_read&notif_id=<id>
 *   POST _notif_action=mark_all_read
 */
require_once __DIR__ . '/notification_helper.php';

// ── AJAX handlers — only fire when our specific key is present ────────────
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['_notif_action'])
) {
    header('Content-Type: application/json');
    if ($_POST['_notif_action'] === 'mark_all_read') {
        markAllNotificationsRead($conn);
        echo json_encode(['ok' => true]);
    } elseif ($_POST['_notif_action'] === 'mark_read' && isset($_POST['notif_id'])) {
        markNotificationRead($conn, (int)$_POST['notif_id']);
        echo json_encode(['ok' => true]);
    } else {
        echo json_encode(['ok' => false]);
    }
    exit();
}

// ── time-ago helper ───────────────────────────────────────────────────────
if (!function_exists('_notif_time_ago')) {
    function _notif_time_ago($dt) {
        if (!$dt) return '';
        $diff = time() - strtotime($dt);
        if ($diff < 60)    return $diff . 's ago';
        if ($diff < 3600)  return floor($diff / 60) . 'm ago';
        if ($diff < 86400) return floor($diff / 3600) . 'h ago';
        return floor($diff / 86400) . 'd ago';
    }
}

// ── Fetch data ────────────────────────────────────────────────────────────
if (!isset($bell_unread)) {   // avoid re-querying if already fetched
    $bell_unread  = getUnreadNotificationCount($conn);
    $bell_notices = getRecentNotifications($conn, 12);
}
?>

<!-- ── Bell Button ───────────────────────────────────────────────────── -->
<div class="relative inline-block" id="notif-wrapper">
    <button type="button" id="notif-btn" onclick="toggleNotifPanel(event)"
        class="w-12 h-12 rounded-2xl bg-white border border-gray-100 flex items-center justify-center text-gray-400 hover:text-gray-900 shadow-sm transition-all relative">
        <i class="fas fa-bell text-sm"></i>
        <?php if ($bell_unread > 0): ?>
            <span id="notif-badge"
                class="absolute top-2 right-2 min-w-[1rem] h-4 bg-amber-400 rounded-full border-2 border-white text-[8px] font-black text-white flex items-center justify-center leading-none px-0.5 animate-pulse">
                <?php echo $bell_unread > 9 ? '9+' : $bell_unread; ?>
            </span>
        <?php else: ?>
            <span id="notif-badge" class="hidden absolute top-2 right-2 w-2 h-2 bg-gray-200 rounded-full border-2 border-white"></span>
        <?php endif; ?>
    </button>

    <!-- ── Dropdown ──────────────────────────────────────────────── -->
    <div id="notif-panel"
        class="hidden absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-gray-100 z-[300] overflow-hidden"
        style="top:100%">

        <!-- Panel header -->
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <span class="text-sm font-black text-gray-900">Notifications</span>
                <?php if ($bell_unread > 0): ?>
                <span id="notif-new-tag" class="px-2 py-0.5 bg-amber-50 text-amber-600 text-[10px] font-black rounded-full">
                    <?php echo $bell_unread; ?> new
                </span>
                <?php else: ?>
                <span id="notif-new-tag" class="hidden"></span>
                <?php endif; ?>
            </div>
            <button type="button" id="notif-mark-all-btn"
                onclick="notifMarkAllRead()"
                class="text-[10px] font-bold text-blue-600 hover:text-blue-800 transition-colors <?php echo $bell_unread === 0 ? 'hidden' : ''; ?>">
                Mark all read
            </button>
        </div>

        <!-- Notification list -->
        <div class="max-h-80 overflow-y-auto custom-scrollbar" id="notif-list">
            <?php if (empty($bell_notices)): ?>
                <div class="px-5 py-10 text-center">
                    <i class="fas fa-bell-slash text-gray-200 text-3xl mb-3 block"></i>
                    <p class="text-xs text-gray-400 font-medium">No notifications yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($bell_notices as $n): ?>
                    <?php
                    $is_new  = !(bool)$n['is_read'];
                    $icon    = match($n['type']) {
                        'new_user'      => 'fa-user-plus',
                        'user_approved' => 'fa-user-check',
                        'user_rejected' => 'fa-user-times',
                        default         => 'fa-info-circle',
                    };
                    $icon_bg = match($n['type']) {
                        'new_user'      => 'bg-blue-100 text-blue-600',
                        'user_approved' => 'bg-green-100 text-green-600',
                        'user_rejected' => 'bg-rose-100 text-rose-600',
                        default         => 'bg-gray-100 text-gray-500',
                    };
                    ?>
                    <div class="notif-item flex items-start gap-3 px-5 py-3.5 border-b border-gray-50 transition-colors <?php echo $is_new ? 'bg-blue-50/40' : 'hover:bg-gray-50'; ?>"
                        data-id="<?php echo (int)$n['id']; ?>"
                        data-link="<?php echo htmlspecialchars($n['link'] ?? ''); ?>"
                        <?php if ($n['link']): ?>onclick="notifGo(this)" style="cursor:pointer"<?php endif; ?>>
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 <?php echo $icon_bg; ?>">
                            <i class="fas <?php echo $icon; ?> text-xs"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-gray-900 leading-snug">
                                <?php echo htmlspecialchars($n['title']); ?>
                            </p>
                            <?php if ($n['body']): ?>
                            <p class="text-[10px] text-gray-500 font-medium mt-0.5 truncate">
                                <?php echo htmlspecialchars($n['body']); ?>
                            </p>
                            <?php endif; ?>
                            <p class="text-[10px] text-gray-300 font-medium mt-1">
                                <?php echo _notif_time_ago($n['created_at']); ?>
                            </p>
                        </div>
                        <?php if ($is_new): ?>
                        <span class="notif-dot w-2 h-2 bg-blue-500 rounded-full shrink-0 mt-1.5"></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Panel footer -->
        <div class="px-5 py-3 border-t border-gray-100 text-center">
            <a href="admin-users.php?filter=pending"
                class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                View pending users →
            </a>
        </div>
    </div>
</div>

<script>
/* Notification bell — runs once even if partial is included multiple times */
if (!window._notifBellInit) {
    window._notifBellInit = true;

    window.toggleNotifPanel = function (e) {
        e.stopPropagation();
        document.getElementById('notif-panel').classList.toggle('hidden');
    };

    document.addEventListener('click', function (e) {
        const w = document.getElementById('notif-wrapper');
        if (w && !w.contains(e.target)) {
            document.getElementById('notif-panel')?.classList.add('hidden');
        }
    });

    /* Navigate to the notification's link and mark it read */
    window.notifGo = function (el) {
        const id   = el.dataset.id;
        const link = el.dataset.link;
        if (!link) return;
        fetch(window.location.pathname, {
            method : 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body   : '_notif_action=mark_read&notif_id=' + encodeURIComponent(id)
        }).finally(() => { window.location.href = link; });
    };

    /* Mark all read — update badge + list in-place, no page reload */
    window.notifMarkAllRead = function () {
        fetch(window.location.pathname, {
            method : 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body   : '_notif_action=mark_all_read'
        }).then(r => r.json()).then(() => {
            /* strip unread styling */
            document.querySelectorAll('.notif-item').forEach(el => {
                el.classList.remove('bg-blue-50/40');
                el.classList.add('hover:bg-gray-50');
                el.querySelector('.notif-dot')?.remove();
            });
            /* hide badge */
            const badge = document.getElementById('notif-badge');
            if (badge) { badge.classList.add('hidden'); badge.classList.remove('animate-pulse'); }
            /* hide "N new" tag */
            document.getElementById('notif-new-tag')?.classList.add('hidden');
            /* hide "Mark all read" button */
            document.getElementById('notif-mark-all-btn')?.classList.add('hidden');
        });
    };
}
</script>
