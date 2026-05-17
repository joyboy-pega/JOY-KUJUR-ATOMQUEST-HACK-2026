<?php
$basePath = BASE_PATH;
$currentPage = basename($_SERVER['PHP_SELF']);
$userRole = $_SESSION['user_role'] ?? '';
$userName = $_SESSION['user_name'] ?? 'User';
$roleLabel = ucfirst($userRole);

$navItems = [];

switch ($userRole) {
    case 'admin':
        $navItems = [
            ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'file' => 'dashboard.php', 'url' => "$basePath/frontend/admin/dashboard.php"],
            ['icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z', 'label' => 'Users', 'file' => 'users.php', 'url' => "$basePath/frontend/admin/users.php"],
            ['icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'label' => 'Cycles', 'file' => 'cycles.php', 'url' => "$basePath/frontend/admin/cycles.php"],
            ['icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'label' => 'All Goals', 'file' => 'all_goals.php', 'url' => "$basePath/frontend/admin/all_goals.php"],
            ['icon' => 'M9 17v-2m3 2v-2m3 2v-2m3-2v2m-3 6H6a2 2 0 01-2-2V5a2 2 0 012-2h2m4 0h4a2 2 0 012 2v10a2 2 0 01-2 2H6z', 'label' => 'Reports', 'file' => 'reports.php', 'url' => "$basePath/frontend/admin/reports.php"],
            ['icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => 'Audit Logs', 'file' => 'audit_logs.php', 'url' => "$basePath/frontend/admin/audit_logs.php"],
        ];
        break;
    case 'manager':
        $navItems = [
            ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'file' => 'dashboard.php', 'url' => "$basePath/frontend/manager/dashboard.php"],
            ['icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'label' => 'Team Goals', 'file' => 'team_goals.php', 'url' => "$basePath/frontend/manager/team_goals.php"],
            ['icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'label' => 'Check-ins', 'file' => 'checkins.php', 'url' => "$basePath/frontend/manager/checkins.php"],
            ['icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'label' => 'Shared Goals', 'file' => 'shared_goals.php', 'url' => "$basePath/frontend/manager/shared_goals.php"],
        ];
        break;
    case 'employee':
        $navItems = [
            ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'file' => 'dashboard.php', 'url' => "$basePath/frontend/employee/dashboard.php"],
            ['icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'label' => 'My Goals', 'file' => 'my_goals.php', 'url' => "$basePath/frontend/employee/my_goals.php"],
            ['icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'label' => 'Achievements', 'file' => 'achievements.php', 'url' => "$basePath/frontend/employee/achievements.php"],
        ];
        break;
}
?>
<aside id="sidebar" class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
        </div>
        <span class="sidebar-brand-text">Goal Tracker</span>
        <button id="sidebarClose" class="sidebar-close">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <a href="<?= $item['url'] ?>"
               class="sidebar-link <?= $currentPage === $item['file'] ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $item['icon'] ?>"/>
                </svg>
                <?= $item['label'] ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
            <div>
                <div class="sidebar-user-name"><?= escape($userName) ?></div>
                <div class="sidebar-user-role"><?= $roleLabel ?></div>
            </div>
        </div>
    </div>
</aside>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
