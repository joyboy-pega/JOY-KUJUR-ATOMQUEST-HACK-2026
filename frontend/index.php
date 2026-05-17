<?php
require_once dirname(__DIR__, 1) . '/backend/config/session.php';
require_once dirname(__DIR__, 1) . '/backend/includes/functions.php';

if (isset($_SESSION['user_id'])) {
    redirectByRole();
} else {
    header('Location: ' . BASE_PATH . '/backend/auth/login.php');
    exit;
}
