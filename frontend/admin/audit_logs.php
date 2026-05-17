<?php
$pageTitle = 'Audit Logs - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
requireRole(['admin']);

$pdo = Database::getInstance()->getConnection();

$filterAction = $_GET['action'] ?? '';
$filterUser = $_GET['user'] ?? '';

$query = "SELECT al.*, u.name as user_name FROM audit_logs al JOIN users u ON u.id = al.user_id WHERE 1=1";
$params = [];

if ($filterAction) { $query .= " AND al.action = ?"; $params[] = $filterAction; }
if ($filterUser) { $query .= " AND al.user_id = ?"; $params[] = $filterUser; }

$query .= " ORDER BY al.created_at DESC LIMIT 200";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actions = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
$users = $pdo->query("SELECT id, name FROM users ORDER BY name")->fetchAll();
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="mb-3">
    <h1 class="page-title">Audit Logs</h1>
    <p class="page-subtitle">Track all system activity</p>
</div>

<div class="card mb-3">
    <div class="card-body" style="display:flex;flex-wrap:wrap;gap:12px;">
        <select onchange="location.href='?action='+this.value+'&user=<?= $filterUser ?>'" class="form-input" style="width:auto;min-width:160px;">
            <option value="">All Actions</option>
            <?php foreach ($actions as $a): ?><option value="<?= $a ?>" <?= $filterAction === $a ? 'selected' : '' ?>><?= $a ?></option><?php endforeach; ?>
        </select>
        <select onchange="location.href='?action=<?= $filterAction ?>&user='+this.value" class="form-input" style="width:auto;min-width:160px;">
            <option value="">All Users</option>
            <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $filterUser == $u['id'] ? 'selected' : '' ?>><?= escape($u['name']) ?></option><?php endforeach; ?>
        </select>
    </div>
</div>

<div class="card">
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr><th>Timestamp</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td style="white-space:nowrap;font-size:13px;"><?= date('M d, Y H:i', strtotime($log['created_at'])) ?></td>
                    <td class="font-semibold" style="font-size:13px;"><?= escape($log['user_name']) ?></td>
                    <td><span class="status-badge status-locked"><?= escape($log['action']) ?></span></td>
                    <td style="font-size:13px;"><?= escape($log['entity_type']) ?> #<?= $log['entity_id'] ?></td>
                    <td style="font-size:12px;color:var(--text-tertiary);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?php if ($log['old_value']): ?>Old: <?= escape(substr($log['old_value'], 0, 50)) ?>...<?php endif; ?>
                        <?php if ($log['new_value']): ?>New: <?= escape(substr($log['new_value'], 0, 50)) ?>...<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
