<?php
$pageTitle = 'All Goals - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/audit_logger.php';
requireRole(['admin']);

$pdo = Database::getInstance()->getConnection();
$currentCycle = getCurrentCycle($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    if ($action === 'unlock') {
        $sheetId = intval($_POST['sheet_id']);
        $stmt = $pdo->prepare("SELECT status FROM goal_sheets WHERE id = ?");
        $stmt->execute([$sheetId]);
        $old = $stmt->fetchColumn();
        $pdo->prepare("UPDATE goal_sheets SET status = 'draft' WHERE id = ?")->execute([$sheetId]);
        logAudit($pdo, $_SESSION['user_id'], 'goal_sheet_unlocked', 'goal_sheet', $sheetId, ['status' => $old], ['status' => 'draft']);
        $success = 'Goal sheet unlocked';
    }
}

$filterStatus = $_GET['status'] ?? '';
$query = "SELECT gs.*, u.name as user_name, u.email as user_email, c.year, c.phase,
          (SELECT COUNT(*) FROM goals WHERE goal_sheet_id = gs.id) as goal_count
          FROM goal_sheets gs
          JOIN users u ON u.id = gs.user_id
          JOIN cycles c ON c.id = gs.cycle_id
          WHERE 1=1";
$params = [];

if ($filterStatus) {
    $query .= " AND gs.status = ?";
    $params[] = $filterStatus;
}

$query .= " ORDER BY gs.updated_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sheets = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="flex justify-between items-center mb-3" style="flex-wrap:wrap;gap:16px;">
    <div>
        <h1 class="page-title">All Goals</h1>
        <p class="page-subtitle">View and manage all goal sheets</p>
    </div>
    <div class="flex gap-2" style="flex-wrap:wrap;">
        <?php foreach (['' => 'All', 'draft' => 'Draft', 'submitted' => 'Submitted', 'approved' => 'Approved', 'locked' => 'Locked', 'rework' => 'Rework'] as $val => $label): ?>
        <a href="?status=<?= $val ?>" class="btn btn-sm <?= $filterStatus === $val ? 'btn-primary' : 'btn-outline' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (isset($success)): ?><div class="alert alert-success"><?= escape($success) ?></div><?php endif; ?>

<div class="card">
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr><th>Employee</th><th>Cycle</th><th>Phase</th><th>Status</th><th>Goals</th><th>Weight</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($sheets as $sheet): ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="user-avatar"><?= strtoupper(substr($sheet['user_name'], 0, 1)) ?></div>
                            <div>
                                <div class="font-semibold" style="font-size:14px;"><?= escape($sheet['user_name']) ?></div>
                                <div style="font-size:12px;color:var(--text-tertiary);"><?= escape($sheet['user_email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= $sheet['year'] ?></td>
                    <td><?= $PHASE_LABELS[$sheet['phase']] ?? $sheet['phase'] ?></td>
                    <td><span class="status-badge status-<?= $sheet['status'] ?>"><?= $STATUS_LABELS[$sheet['status']] ?? $sheet['status'] ?></span></td>
                    <td><?= $sheet['goal_count'] ?></td>
                    <td><?= $sheet['total_weightage'] ?>%</td>
                    <td>
                        <?php if (in_array($sheet['status'], ['approved', 'locked'])): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="unlock">
                            <input type="hidden" name="sheet_id" value="<?= $sheet['id'] ?>">
                            <button type="submit" onclick="return confirm('Unlock this goal sheet?')" class="btn btn-sm btn-outline" style="font-size:12px;color:var(--warning);border-color:var(--warning);">Unlock</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
