<?php
header('Content-Type: application/json');
require_once dirname(__DIR__, 1) . '/config/db.php';
require_once dirname(__DIR__, 1) . '/config/session.php';
require_once dirname(__DIR__, 1) . '/includes/functions.php';
require_once dirname(__DIR__, 1) . '/includes/audit_logger.php';

requireLogin();

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

if (!verifyCsrf($input['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

if ($method !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

try {
    $goalId = intval($input['goal_id']);
    $cycleId = intval($input['cycle_id']);
    $quarter = $input['quarter'];
    $achievement = $input['actual_achievement'];
    $status = $input['status'];

    // Verify goal belongs to user
    $stmt = $pdo->prepare("
        SELECT g.id FROM goals g
        JOIN goal_sheets gs ON gs.id = g.goal_sheet_id
        WHERE g.id = ? AND gs.user_id = ?
    ");
    $stmt->execute([$goalId, $userId]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Goal not found']);
        exit;
    }

    // Check if achievement exists
    $checkStmt = $pdo->prepare("SELECT * FROM achievements WHERE goal_id = ? AND cycle_id = ? AND quarter = ?");
    $checkStmt->execute([$goalId, $cycleId, $quarter]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        $old = ['actual_achievement' => $existing['actual_achievement'], 'status' => $existing['status']];
        $upd = $pdo->prepare("UPDATE achievements SET actual_achievement = ?, status = ? WHERE id = ?");
        $upd->execute([$achievement, $status, $existing['id']]);
        logAudit($pdo, $userId, 'achievement_updated', 'achievement', $existing['id'], $old, ['actual_achievement' => $achievement, 'status' => $status]);
    } else {
        $ins = $pdo->prepare("INSERT INTO achievements (goal_id, cycle_id, quarter, actual_achievement, status) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$goalId, $cycleId, $quarter, $achievement, $status]);
        logAudit($pdo, $userId, 'achievement_created', 'achievement', $pdo->lastInsertId(), null, ['actual_achievement' => $achievement, 'status' => $status]);
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
