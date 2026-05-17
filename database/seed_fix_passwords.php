<?php
// Run this script once via browser or CLI to fix password hashes
// Access: http://localhost/JOY-KUJUR-ATOMQUEST-HACK-2026/database/seed_fix_passwords.php
require_once __DIR__ . '/../backend/config/db.php';

$pdo = Database::getInstance()->getConnection();

$passwords = [
    'admin123',
    'manager123',
    'manager123',
    'employee123',
    'employee123',
    'employee123',
    'employee123',
];

$stmt = $pdo->prepare("SELECT id FROM users ORDER BY id ASC");
$stmt->execute();
$users = $stmt->fetchAll();

$updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");

foreach ($users as $i => $user) {
    if (isset($passwords[$i])) {
        $hash = password_hash($passwords[$i], PASSWORD_DEFAULT);
        $updateStmt->execute([$hash, $user['id']]);
        echo "Updated user ID {$user['id']}<br>";
    }
}

echo "<br>All passwords updated successfully!";
echo "<br><br><a href='../backend/auth/login.php'>Go to Login</a>";
