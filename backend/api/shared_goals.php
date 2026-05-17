<?php
header('Content-Type: application/json');
require_once dirname(__DIR__, 1) . '/config/db.php';
require_once dirname(__DIR__, 1) . '/config/session.php';
require_once dirname(__DIR__, 1) . '/includes/functions.php';
require_once dirname(__DIR__, 1) . '/includes/audit_logger.php';

requireRole(['manager', 'admin']);

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

if (!verifyCsrf($input['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

try {
    $action = $input['action'] ?? '';

    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO shared_goals (title, description, thrust_area, uom, planned_target, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$input['title'], $input['description'], $input['thrust_area'], $input['uom'], $input['planned_target'], $userId]);
        logAudit($pdo, $userId, 'shared_goal_created', 'shared_goal', $pdo->lastInsertId(), null, $input);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'assign') {
        $sharedGoalId = intval($input['shared_goal_id']);
        $assignUserId = intval($input['user_id']);
        $weightage = floatval($input['weightage']);

        $check = $pdo->prepare("SELECT COUNT(*) FROM shared_goal_assignments WHERE shared_goal_id = ? AND user_id = ?");
        $check->execute([$sharedGoalId, $assignUserId]);
        if ($check->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'error' => 'Already assigned to this user']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO shared_goal_assignments (shared_goal_id, user_id, weightage) VALUES (?, ?, ?)");
        $stmt->execute([$sharedGoalId, $assignUserId, $weightage]);
        logAudit($pdo, $userId, 'shared_goal_assigned', 'shared_goal_assignment', $pdo->lastInsertId(), null, ['user_id' => $assignUserId, 'weightage' => $weightage]);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Invalid action']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
