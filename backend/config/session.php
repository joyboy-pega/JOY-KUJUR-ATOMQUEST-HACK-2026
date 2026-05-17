<?php
// Secure session configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', 0); // Set to 1 when using HTTPS
    session_start();
}

// Session timeout (30 minutes)
define('SESSION_TIMEOUT', 1800);

function checkSessionTimeout() {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        header('Location: /JOY-KUJUR-ATOMQUEST-HACK-2026/backend/auth/login.php?expired=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function regenerateSession() {
    if (!isset($_SESSION['regenerated'])) {
        session_regenerate_id(true);
        $_SESSION['regenerated'] = true;
    }
}
