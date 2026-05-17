<?php
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/config/session.php';
require_once dirname(__DIR__, 2) . '/backend/config/constants.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
requireLogin();

$userName = $_SESSION['user_name'] ?? 'User';
$userRole = $_SESSION['user_role'] ?? 'employee';
$basePath = BASE_PATH;
$roleLabel = ucfirst($userRole);
$badgeClass = 'badge-' . $userRole;
?>
<header class="header">
    <div class="header-left">
        <button id="sidebarToggle" class="header-toggle">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
        <div class="header-brand-mobile">
            <div class="brand-dot">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <span>Goal Tracker</span>
        </div>
    </div>
    <div class="header-right">
        <button id="themeSwitch" class="theme-switch" onclick="toggleTheme()" title="Toggle theme">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
        </button>
        <span class="header-role-badge <?= $badgeClass ?>"><?= $roleLabel ?></span>
        <div class="header-user">
            <div class="header-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
            <div class="header-user-info">
                <div class="name"><?= escape($userName) ?></div>
                <div class="email"><?= escape($_SESSION['user_email'] ?? '') ?></div>
            </div>
        </div>
        <a href="<?= $basePath ?>/backend/auth/logout.php" class="header-logout" title="Logout">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
        </a>
    </div>
</header>
