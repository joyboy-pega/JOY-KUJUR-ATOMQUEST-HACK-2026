<?php
header('Content-Type: application/json');
require_once dirname(__DIR__, 1) . '/config/db.php';
require_once dirname(__DIR__, 1) . '/config/session.php';
require_once dirname(__DIR__, 1) . '/config/constants.php';
require_once dirname(__DIR__, 1) . '/includes/functions.php';
require_once dirname(__DIR__, 1) . '/includes/validation.php';
require_once dirname(__DIR__, 1) . '/includes/audit_logger.php';

requireLogin();

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

if (!verifyCsrf($input['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

try {
    if ($method === 'POST') {
        $action = $input['action'] ?? 'create';

        if ($action === 'create_sheet') {
            $currentCycle = getCurrentCycle($pdo);
            if (!$currentCycle) {
                echo json_encode(['success' => false, 'error' => 'No active cycle']);
                exit;
            }
            $stmt = $pdo->prepare("INSERT INTO goal_sheets (user_id, cycle_id) VALUES (?, ?)");
            $stmt->execute([$userId, $currentCycle['id']]);
            logAudit($pdo, $userId, 'goal_sheet_created', 'goal_sheet', $pdo->lastInsertId());
            echo json_encode(['success' => true, 'sheet_id' => $pdo->lastInsertId()]);
            exit;
        }

        if ($action === 'submit_sheet') {
            $sheetId = intval($input['sheet_id']);
            $stmt = $pdo->prepare("SELECT * FROM goal_sheets WHERE id = ? AND user_id = ?");
            $stmt->execute([$sheetId, $userId]);
            $sheet = $stmt->fetch();
            if (!$sheet || !in_array($sheet['status'], ['draft', 'rework'])) {
                echo json_encode(['success' => false, 'error' => 'Cannot submit this sheet']);
                exit;
            }
            $errors = validateGoalSheet($input['goals'] ?? []);
            // Validate from DB
            $gStmt = $pdo->prepare("SELECT * FROM goals WHERE goal_sheet_id = ?");
            $gStmt->execute([$sheetId]);
            $goals = $gStmt->fetchAll();
            if (empty($goals)) {
                echo json_encode(['success' => false, 'error' => 'Add at least one goal before submitting']);
                exit;
            }
            $totalWeight = array_sum(array_column($goals, 'weightage'));
            if (abs($totalWeight - 100) > 0.01) {
                echo json_encode(['success' => false, 'error' => 'Total weightage must equal 100% (current: ' . $totalWeight . '%)']);
                exit;
            }
            foreach ($goals as $g) {
                if (floatval($g['weightage']) < MIN_WEIGHTAGE) {
                    echo json_encode(['success' => false, 'error' => 'Each goal must have minimum ' . MIN_WEIGHTAGE . '% weightage']);
                    exit;
                }
            }
            $upd = $pdo->prepare("UPDATE goal_sheets SET status = 'submitted', total_weightage = ? WHERE id = ?");
            $upd->execute([$totalWeight, $sheetId]);
            logAudit($pdo, $userId, 'goal_sheet_submitted', 'goal_sheet', $sheetId, ['status' => $sheet['status']], ['status' => 'submitted']);
            echo json_encode(['success' => true]);
            exit;
        }

        // Create or update goal
        if ($action === 'update') {
            $goalId = intval($input['goal_id']);
            $stmt = $pdo->prepare("SELECT g.*, gs.status FROM goals g JOIN goal_sheets gs ON gs.id = g.goal_sheet_id WHERE g.id = ? AND gs.user_id = ?");
            $stmt->execute([$goalId, $userId]);
            $goal = $stmt->fetch();
            if (!$goal || !in_array($goal['status'], ['draft', 'rework'])) {
                echo json_encode(['success' => false, 'error' => 'Cannot edit this goal']);
                exit;
            }
            $old = ['thrust_area' => $goal['thrust_area'], 'title' => $goal['title'], 'uom' => $goal['uom'], 'planned_target' => $goal['planned_target'], 'weightage' => $goal['weightage']];
            $upd = $pdo->prepare("UPDATE goals SET thrust_area = ?, title = ?, uom = ?, description = ?, planned_target = ?, weightage = ? WHERE id = ?");
            $upd->execute([$input['thrust_area'], $input['title'], $input['uom'], $input['description'], $input['planned_target'], $input['weightage'], $goalId]);
            logAudit($pdo, $userId, 'goal_updated', 'goal', $goalId, $old, $input);
            echo json_encode(['success' => true]);
            exit;
        }

        // Create new goal
        $sheetId = intval($input['sheet_id']);
        $stmt = $pdo->prepare("SELECT * FROM goal_sheets WHERE id = ? AND user_id = ?");
        $stmt->execute([$sheetId, $userId]);
        $sheet = $stmt->fetch();
        if (!$sheet || !in_array($sheet['status'], ['draft', 'rework'])) {
            echo json_encode(['success' => false, 'error' => 'Cannot add goals to this sheet']);
            exit;
        }
        $gCount = $pdo->prepare("SELECT COUNT(*) FROM goals WHERE goal_sheet_id = ?");
        $gCount->execute([$sheetId]);
        if ($gCount->fetchColumn() >= MAX_GOALS) {
            echo json_encode(['success' => false, 'error' => 'Maximum ' . MAX_GOALS . ' goals allowed']);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO goals (goal_sheet_id, thrust_area, title, uom, description, planned_target, weightage) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sheetId, $input['thrust_area'], $input['title'], $input['uom'], $input['description'], $input['planned_target'], $input['weightage']]);
        logAudit($pdo, $userId, 'goal_created', 'goal', $pdo->lastInsertId(), null, $input);
        echo json_encode(['success' => true, 'goal_id' => $pdo->lastInsertId()]);
        exit;
    }

    if ($method === 'DELETE') {
        $goalId = intval($input['goal_id']);
        $stmt = $pdo->prepare("SELECT g.*, gs.status FROM goals g JOIN goal_sheets gs ON gs.id = g.goal_sheet_id WHERE g.id = ? AND gs.user_id = ?");
        $stmt->execute([$goalId, $userId]);
        $goal = $stmt->fetch();
        if (!$goal || !in_array($goal['status'], ['draft', 'rework'])) {
            echo json_encode(['success' => false, 'error' => 'Cannot delete this goal']);
            exit;
        }
        $pdo->prepare("DELETE FROM goals WHERE id = ?")->execute([$goalId]);
        logAudit($pdo, $userId, 'goal_deleted', 'goal', $goalId, $goal, null);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Invalid request']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
