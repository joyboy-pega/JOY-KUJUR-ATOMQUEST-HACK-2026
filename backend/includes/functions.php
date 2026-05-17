<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';

function requireLogin() {
    checkSessionTimeout();
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_PATH . '/backend/auth/login.php');
        exit;
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        header('Location: ' . BASE_PATH . '/frontend/index.php?unauthorized=1');
        exit;
    }
}

function redirectByRole() {
    $role = $_SESSION['user_role'];
    switch ($role) {
        case 'admin':
            header('Location: ' . BASE_PATH . '/frontend/admin/dashboard.php');
            break;
        case 'manager':
            header('Location: ' . BASE_PATH . '/frontend/manager/dashboard.php');
            break;
        case 'employee':
            header('Location: ' . BASE_PATH . '/frontend/employee/dashboard.php');
            break;
        default:
            header('Location: ' . BASE_PATH . '/backend/auth/login.php');
    }
    exit;
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function escape($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function getCurrentCycle($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM cycles WHERE status = 'open' ORDER BY year DESC, FIELD(phase, 'goal_setting', 'q1', 'q2', 'q3', 'q4') ASC LIMIT 1");
    $stmt->execute();
    return $stmt->fetch();
}

function isPhaseOpen($pdo, $phase) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cycles WHERE phase = ? AND status = 'open'");
    $stmt->execute([$phase]);
    return $stmt->fetchColumn() > 0;
}

function getDashboardUrl($role) {
    switch ($role) {
        case 'admin': return BASE_PATH . '/frontend/admin/dashboard.php';
        case 'manager': return BASE_PATH . '/frontend/manager/dashboard.php';
        case 'employee': return BASE_PATH . '/frontend/employee/dashboard.php';
        default: return BASE_PATH . '/backend/auth/login.php';
    }
}
