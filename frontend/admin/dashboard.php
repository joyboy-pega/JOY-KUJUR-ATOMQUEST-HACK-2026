<?php
$pageTitle = 'Admin Dashboard - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/progress.php';
requireRole(['admin']);

$pdo = Database::getInstance()->getConnection();
$currentCycle = getCurrentCycle($pdo);

// Stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$totalManagers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'manager' AND is_active = 1")->fetchColumn();
$totalEmployees = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee' AND is_active = 1")->fetchColumn();

// Goal sheet stats for current cycle
$cycleId = $currentCycle['id'] ?? 0;
$sheetsStmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM goal_sheets WHERE cycle_id = ? GROUP BY status");
$sheetsStmt->execute([$cycleId]);
$sheetStats = ['draft' => 0, 'submitted' => 0, 'approved' => 0, 'locked' => 0, 'rework' => 0];
while ($row = $sheetsStmt->fetch()) {
    $sheetStats[$row['status']] = $row['cnt'];
}
$totalSheets = array_sum($sheetStats);
$submittedCount = $sheetStats['submitted'] + $sheetStats['approved'] + $sheetStats['locked'];
$completionRate = $totalEmployees > 0 ? round(($sheetStats['approved'] + $sheetStats['locked']) / $totalEmployees * 100, 1) : 0;

// Recent audit logs
$auditStmt = $pdo->query("
    SELECT al.*, u.name as user_name
    FROM audit_logs al
    JOIN users u ON u.id = al.user_id
    ORDER BY al.created_at DESC
    LIMIT 10
");
$recentLogs = $auditStmt->fetchAll();
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="mb-3">
    <h1 class="page-title">Admin Dashboard</h1>
    <p class="page-subtitle">System overview and monitoring</p>
</div>

<!-- Stats Cards -->
<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Active Users</div>
                <div class="stat-value info"><?= $totalUsers ?></div>
            </div>
            <div class="stat-icon info">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Submitted</div>
                <div class="stat-value warning"><?= $submittedCount ?></div>
            </div>
            <div class="stat-icon warning">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value success"><?= $sheetStats['approved'] + $sheetStats['locked'] ?></div>
            </div>
            <div class="stat-icon success">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Completion</div>
                <div class="stat-value primary"><?= $completionRate ?>%</div>
            </div>
            <div class="stat-icon primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="grid grid-4 mb-3">
    <a href="users.php" class="action-card">
        <div class="icon-wrap" style="background:var(--info-light);">
            <svg style="color:var(--info);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/></svg>
        </div>
        <h3>Manage Users</h3>
    </a>
    <a href="cycles.php" class="action-card">
        <div class="icon-wrap" style="background:var(--success-light);">
            <svg style="color:var(--success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <h3>Manage Cycles</h3>
    </a>
    <a href="reports.php" class="action-card">
        <div class="icon-wrap" style="background:rgba(139,92,246,0.1);">
            <svg style="color:#8B5CF6;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-2m3 2v-2m3-2v2m-3 6H6a2 2 0 01-2-2V5a2 2 0 012-2h2m4 0h4a2 2 0 012 2v10a2 2 0 01-2 2H6z"/></svg>
        </div>
        <h3>Reports</h3>
    </a>
    <a href="audit_logs.php" class="action-card">
        <div class="icon-wrap" style="background:var(--warning-light);">
            <svg style="color:var(--warning);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h3>Audit Logs</h3>
    </a>
</div>

<!-- Cycle Status + Recent Activity -->
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-header-title">Current Cycle</div>
        </div>
        <div class="card-body">
            <?php if ($currentCycle): ?>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div class="flex justify-between"><span class="text-muted">Year</span><span class="font-semibold"><?= $currentCycle['year'] ?></span></div>
                <div class="flex justify-between"><span class="text-muted">Phase</span><span class="font-semibold"><?= $PHASE_LABELS[$currentCycle['phase']] ?? $currentCycle['phase'] ?></span></div>
                <div class="flex justify-between"><span class="text-muted">Status</span><span class="status-badge <?= $currentCycle['status'] === 'open' ? 'status-approved' : 'status-locked' ?>"><?= ucfirst($currentCycle['status']) ?></span></div>
                <div class="flex justify-between"><span class="text-muted">Period</span><span class="font-semibold"><?= date('M d', strtotime($currentCycle['start_date'])) ?> - <?= date('M d, Y', strtotime($currentCycle['end_date'])) ?></span></div>
            </div>
            <?php else: ?>
            <p class="text-muted">No active cycle configured</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-header-title">Recent Activity</div>
        </div>
        <div class="card-body">
            <?php if (!empty($recentLogs)): ?>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <?php foreach ($recentLogs as $log): ?>
                <div class="flex items-center gap-3">
                    <div style="width:8px;height:8px;background:var(--primary);border-radius:50%;flex-shrink:0;"></div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:14px;color:var(--text);"><span class="font-semibold"><?= escape($log['user_name']) ?></span> <?= escape($log['action']) ?></div>
                        <div style="font-size:12px;color:var(--text-tertiary);"><?= date('M d, H:i', strtotime($log['created_at'])) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p class="text-muted" style="font-size:14px;">No activity yet</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
