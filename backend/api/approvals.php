<?php
header('Content-Type: application/json');
require_once dirname(__DIR__, 1) . '/config/db.php';
require_once dirname(__DIR__, 1) . '/config/session.php';
require_once dirname(__DIR__, 1) . '/includes/functions.php';
require_once dirname(__DIR__, 1) . '/includes/audit_logger.php';

requireRole(['manager']);

$pdo = Database::getInstance()->getConnection();
$managerId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

if (!verifyCsrf($input['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

try {
    $action = $input['action'] ?? '';

    if ($action === 'approve') {
        $sheetId = intval($input['sheet_id']);
        $stmt = $pdo->prepare("
            SELECT gs.* FROM goal_sheets gs
            JOIN users u ON u.id = gs.user_id
            WHERE gs.id = ? AND u.manager_id = ? AND gs.status = 'submitted'
        ");
        $stmt->execute([$sheetId, $managerId]);
        $sheet = $stmt->fetch();
        if (!$sheet) {
            echo json_encode(['success' => false, 'error' => 'Sheet not found or not pending']);
            exit;
        }
        $pdo->prepare("UPDATE goal_sheets SET status = 'approved' WHERE id = ?")->execute([$sheetId]);
        logAudit($pdo, $managerId, 'goal_sheet_approved', 'goal_sheet', $sheetId, ['status' => 'submitted'], ['status' => 'approved']);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'rework') {
        $sheetId = intval($input['sheet_id']);
        $stmt = $pdo->prepare("
            SELECT gs.* FROM goal_sheets gs
            JOIN users u ON u.id = gs.user_id
            WHERE gs.id = ? AND u.manager_id = ? AND gs.status IN ('submitted', 'approved')
        ");
        $stmt->execute([$sheetId, $managerId]);
        $sheet = $stmt->fetch();
        if (!$sheet) {
            echo json_encode(['success' => false, 'error' => 'Sheet not found']);
            exit;
        }
        $pdo->prepare("UPDATE goal_sheets SET status = 'rework' WHERE id = ?")->execute([$sheetId]);
        logAudit($pdo, $managerId, 'goal_sheet_rework', 'goal_sheet', $sheetId, ['status' => $sheet['status']], ['status' => 'rework']);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'edit_goal') {
        $goalId = intval($input['goal_id']);
        $stmt = $pdo->prepare("
            SELECT g.* FROM goals g
            JOIN goal_sheets gs ON gs.id = g.goal_sheet_id
            JOIN users u ON u.id = gs.user_id
            WHERE g.id = ? AND u.manager_id = ? AND gs.status IN ('submitted', 'rework')
        ");
        $stmt->execute([$goalId, $managerId]);
        $goal = $stmt->fetch();
        if (!$goal) {
            echo json_encode(['success' => false, 'error' => 'Goal not found']);
            exit;
        }
        $old = ['planned_target' => $goal['planned_target'], 'weightage' => $goal['weightage']];
        $pdo->prepare("UPDATE goals SET planned_target = ?, weightage = ? WHERE id = ?")
            ->execute([$input['planned_target'], $input['weightage'], $goalId]);
        logAudit($pdo, $managerId, 'goal_edited_by_manager', 'goal', $goalId, $old, ['planned_target' => $input['planned_target'], 'weightage' => $input['weightage']]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'add_comment') {
        $achievementId = intval($input['achievement_id']);
        $comment = trim($input['comment']);
        if (empty($comment)) {
            echo json_encode(['success' => false, 'error' => 'Comment cannot be empty']);
            exit;
        }
        $stmt = $pdo->prepare("
            SELECT a.* FROM achievements a
            JOIN goals g ON g.id = a.goal_id
            JOIN goal_sheets gs ON gs.id = g.goal_sheet_id
            JOIN users u ON u.id = gs.user_id
            WHERE a.id = ? AND u.manager_id = ?
        ");
        $stmt->execute([$achievementId, $managerId]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Achievement not found']);
            exit;
        }
        $pdo->prepare("INSERT INTO checkin_comments (achievement_id, manager_id, comment) VALUES (?, ?, ?)")
            ->execute([$achievementId, $managerId, $comment]);
        logAudit($pdo, $managerId, 'checkin_comment_added', 'checkin_comment', $pdo->lastInsertId(), null, ['comment' => $comment]);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Invalid action']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
