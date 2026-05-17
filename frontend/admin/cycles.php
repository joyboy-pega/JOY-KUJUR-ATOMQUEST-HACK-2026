<?php
$pageTitle = 'Cycle Management - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/audit_logger.php';
requireRole(['admin']);

$pdo = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $cycleId = intval($_POST['cycle_id']);
        $newStatus = $_POST['status'];
        $stmt = $pdo->prepare("SELECT status FROM cycles WHERE id = ?");
        $stmt->execute([$cycleId]);
        $old = $stmt->fetchColumn();
        $pdo->prepare("UPDATE cycles SET status = ? WHERE id = ?")->execute([$newStatus, $cycleId]);
        logAudit($pdo, $_SESSION['user_id'], 'cycle_status_changed', 'cycle', $cycleId, ['status' => $old], ['status' => $newStatus]);
        $success = 'Cycle status updated';
    }

    if ($action === 'update_dates') {
        $cycleId = intval($_POST['cycle_id']);
        $startDate = $_POST['start_date'];
        $endDate = $_POST['end_date'];
        $pdo->prepare("UPDATE cycles SET start_date = ?, end_date = ? WHERE id = ?")->execute([$startDate, $endDate, $cycleId]);
        logAudit($pdo, $_SESSION['user_id'], 'cycle_dates_updated', 'cycle', $cycleId);
        $success = 'Cycle dates updated';
    }
}

$cycles = $pdo->query("SELECT * FROM cycles ORDER BY year DESC, FIELD(phase, 'goal_setting', 'q1', 'q2', 'q3', 'q4') ASC")->fetchAll();
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="mb-3">
    <h1 class="page-title">Cycle Management</h1>
    <p class="page-subtitle">Manage workflow phases and dates</p>
</div>

<?php if (isset($success)): ?><div class="alert alert-success"><?= escape($success) ?></div><?php endif; ?>

<div class="card">
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr><th>Year</th><th>Phase</th><th>Status</th><th>Start Date</th><th>End Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($cycles as $cycle): ?>
                <tr>
                    <td class="font-semibold"><?= $cycle['year'] ?></td>
                    <td><?= $PHASE_LABELS[$cycle['phase']] ?? $cycle['phase'] ?></td>
                    <td><span class="status-badge <?= $cycle['status'] === 'open' ? 'status-approved' : 'status-locked' ?>"><?= ucfirst($cycle['status']) ?></span></td>
                    <td><?= date('M d, Y', strtotime($cycle['start_date'])) ?></td>
                    <td><?= date('M d, Y', strtotime($cycle['end_date'])) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="cycle_id" value="<?= $cycle['id'] ?>">
                            <input type="hidden" name="status" value="<?= $cycle['status'] === 'open' ? 'closed' : 'open' ?>">
                            <button type="submit" class="btn btn-sm <?= $cycle['status'] === 'open' ? 'btn-error' : 'btn-success' ?>" style="font-size:12px;"><?= $cycle['status'] === 'open' ? 'Close' : 'Open' ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
