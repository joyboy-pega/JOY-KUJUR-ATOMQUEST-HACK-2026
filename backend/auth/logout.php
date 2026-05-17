<?php
require_once dirname(__DIR__, 1) . '/config/session.php';

session_unset();
session_destroy();
header('Location: /JOY-KUJUR-ATOMQUEST-HACK-2026/backend/auth/login.php');
exit;
