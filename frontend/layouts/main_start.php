<?php
$pageTitle = $pageTitle ?? 'Goal Tracker';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= BASE_PATH ?>/frontend/assets/css/style.css">
    <script>
        // Load saved theme
        const savedTheme = localStorage.getItem('gt-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</head>
<body>
    <?php include dirname(__DIR__, 1) . '/components/sidebar.php'; ?>
    <div class="main-wrap">
        <?php include dirname(__DIR__, 1) . '/components/header.php'; ?>
        <main class="main-content">
