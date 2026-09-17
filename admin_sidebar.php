<?php
$current_page = basename($_SERVER['PHP_SELF']);

function getNavItemClass($page_name, $current_page) {
    if ($page_name === $current_page) {
        return "bg-blue-600 text-white font-bold shadow-lg shadow-blue-500/30";
    }
    return "text-slate-400 hover:bg-slate-800 hover:text-white font-bold";
}
?>

<!-- Mobile Top Header (visible on all admin pages on small screens) -->
<div class="md:hidden bg-slate-900 border-b border-slate-800 text-white px-6 py-4 flex items-center justify-between fixed top-0 left-0 right-0 z-40 w-full no-print shadow-sm">
    <div class="flex items-center gap-3">
        <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center shadow-md flex-shrink-0">
            <i class="fas fa-vote-yea text-white text-sm"></i>
        </div>
        <h1 class="text-2xl font-black tracking-tighter">GTvote<span class="text-blue-500">.</span></h1>
    </div>
    <button id="mobileSidebarToggle" aria-label="Open admin navigation" aria-expanded="false"
        class="text-slate-400 hover:text-white p-2 rounded-lg hover:bg-slate-800 transition-colors">
        <i class="fas fa-bars text-xl"></i>
    </button>
</div>

<!-- Mobile Sidebar Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 hidden md:hidden transition-opacity opacity-0"></div>

<!-- Desktop & Mobile Sidebar -->
<aside id="adminSidebar" class="fixed top-0 left-0 h-[100dvh] w-72 bg-slate-900 border-r border-slate-800 p-5 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out no-print flex flex-col overflow-y-auto custom-scrollbar shadow-2xl md:shadow-none">
    
    <!-- Mobile Close Button -->
    <button id="closeSidebar" class="md:hidden absolute top-4 right-4 text-slate-400 hover:text-white w-8 h-8 flex items-center justify-center rounded-lg hover:bg-slate-800">
        <i class="fas fa-times text-xl"></i>
    </button>

    <div class="mb-6 hidden md:block">
        <div class="flex items-center gap-3 mb-1">
            <div class="w-9 h-9 bg-blue-600 rounded-lg flex items-center justify-center shadow-md flex-shrink-0">
                <i class="fas fa-vote-yea text-white text-base"></i>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tighter">GTvote<span class="text-blue-500">.</span></h1>
        </div>
        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1 pl-12">Admin Control</p>
    </div>

    <!-- Admin profile for mobile visibility -->
    <div class="mb-5 md:hidden flex items-center gap-3 bg-slate-800/50 p-3 rounded-xl border border-slate-700/50">
        <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold">
            <i class="fas fa-user-shield"></i>
        </div>
        <div>
            <p class="text-sm font-bold text-white">Administrator</p>
            <p class="text-[10px] text-slate-400 font-medium uppercase tracking-widest mt-0.5">Control Panel</p>
        </div>
    </div>

    <nav class="space-y-1 flex-1">
        <a href="admin-dashboard.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-dashboard.php', $current_page); ?> transition-all">
            <i class="fas fa-chart-pie mr-3 text-sm w-5 text-center"></i> Dashboard
        </a>
        <a href="admin-election-management.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-election-management.php', $current_page); ?> transition-all">
            <i class="fas fa-vote-yea mr-3 text-sm w-5 text-center"></i> Elections
        </a>
        <a href="admin-candidate-management.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-candidate-management.php', $current_page); ?> transition-all">
            <i class="fas fa-users-cog mr-3 text-sm w-5 text-center"></i> Candidates
        </a>
        <a href="admin-users.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-users.php', $current_page); ?> transition-all">
            <i class="fas fa-user-friends mr-3 text-sm w-5 text-center"></i> Users
        </a>
        <a href="admin-management.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-management.php', $current_page); ?> transition-all">
            <i class="fas fa-user-shield mr-3 text-sm w-5 text-center"></i> Administrators
        </a>
        <a href="admin-results.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-results.php', $current_page); ?> transition-all">
            <i class="fas fa-poll-h mr-3 text-sm w-5 text-center"></i> Live Results
        </a>
        <a href="admin-voter-turnout.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-voter-turnout.php', $current_page); ?> transition-all">
            <i class="fas fa-chart-bar mr-3 text-sm w-5 text-center"></i> Voter Turnout
        </a>
        <a href="winners.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('winners.php', $current_page); ?> transition-all">
            <i class="fas fa-trophy mr-3 text-sm w-5 text-center"></i> Winners
        </a>
        <a href="admin-clone-election.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-clone-election.php', $current_page); ?> transition-all">
            <i class="fas fa-copy mr-3 text-sm w-5 text-center"></i> Clone Election
        </a>
        <a href="admin-sms.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-sms.php', $current_page); ?> transition-all">
            <i class="fas fa-mobile-alt mr-3 text-sm w-5 text-center"></i> Send SMS
        </a>
        <a href="admin-audit-log.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-audit-log.php', $current_page); ?> transition-all">
            <i class="fas fa-clipboard-list mr-3 text-sm w-5 text-center"></i> Audit Log
        </a>
        <a href="admin-settings.php" class="flex items-center px-3 py-2.5 rounded-xl <?php echo getNavItemClass('admin-settings.php', $current_page); ?> transition-all">
            <i class="fas fa-sliders-h mr-3 text-sm w-5 text-center"></i> Settings
        </a>
    </nav>
    
    <div class="mt-4 pt-4 border-t border-slate-800">
        <a href="logout.php" class="flex items-center px-3 py-2.5 rounded-xl text-red-500 hover:bg-red-500/10 font-bold transition-all w-full">
            <i class="fas fa-sign-out-alt mr-3 text-sm w-5 text-center"></i> Logout Session
        </a>
    </div>
</aside>

<!-- Initialize Sidebar JS directly within component to ensure it always runs -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
    const closeSidebarBtn = document.getElementById('closeSidebar');
    const adminSidebar = document.getElementById('adminSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function openSidebar() {
        adminSidebar.classList.remove('-translate-x-full');
        sidebarOverlay.classList.remove('hidden');
        // small delay for opacity transition
        setTimeout(() => sidebarOverlay.classList.remove('opacity-0'), 10);
        document.body.classList.add('overflow-hidden'); // Prevent background scrolling
        mobileSidebarToggle.setAttribute('aria-expanded', 'true');
    }

    function closeSidebar() {
        adminSidebar.classList.add('-translate-x-full');
        sidebarOverlay.classList.add('opacity-0');
        setTimeout(() => sidebarOverlay.classList.add('hidden'), 300); // Wait for transition
        document.body.classList.remove('overflow-hidden');
        mobileSidebarToggle.setAttribute('aria-expanded', 'false');
    }

    if (mobileSidebarToggle) mobileSidebarToggle.addEventListener('click', openSidebar);
    if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
    adminSidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeSidebar));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !sidebarOverlay.classList.contains('hidden')) {
            closeSidebar();
        }
    });
});
</script>
