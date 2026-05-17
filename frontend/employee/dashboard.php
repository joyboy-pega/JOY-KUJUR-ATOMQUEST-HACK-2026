<?php
$pageTitle = 'Dashboard - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/progress.php';
requireRole(['employee']);

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$currentCycle = getCurrentCycle($pdo);

// Get goal sheet for current cycle
$sheetStmt = $pdo->prepare("SELECT * FROM goal_sheets WHERE user_id = ? AND cycle_id = ?");
$sheetStmt->execute([$userId, $currentCycle['id'] ?? 0]);
$sheet = $sheetStmt->fetch();

// Goal counts
$statusCounts = ['draft' => 0, 'submitted' => 0, 'approved' => 0, 'locked' => 0, 'rework' => 0];
$totalGoals = 0;
if ($sheet) {
    $gStmt = $pdo->prepare("SELECT COUNT(*) FROM goals WHERE goal_sheet_id = ?");
    $gStmt->execute([$sheet['id']]);
    $totalGoals = $gStmt->fetchColumn();
    
    if (isset($sheet['status']) && isset($statusCounts[$sheet['status']])) {
        $statusCounts[$sheet['status']] = $totalGoals;
    }
}

// Overall progress
$overallProgress = 0;
if ($sheet) {
    $pStmt = $pdo->prepare("
        SELECT g.uom, g.planned_target, a.actual_achievement, g.weightage
        FROM goals g
        LEFT JOIN achievements a ON a.goal_id = g.id AND a.cycle_id = ? AND a.quarter = ?
        WHERE g.goal_sheet_id = ?
    ");
    $pStmt->execute([$currentCycle['id'], $currentCycle['phase'] === 'goal_setting' ? 'q1' : $currentCycle['phase'], $sheet['id']]);
    $achievements = $pStmt->fetchAll();
    $weightedSum = 0;
    $totalWeight = 0;
    foreach ($achievements as $a) {
        if ($a['actual_achievement'] !== null) {
            $progress = calculateProgress($a['uom'], $a['planned_target'], $a['actual_achievement']);
            $weightedSum += $progress * floatval($a['weightage']);
            $totalWeight += floatval($a['weightage']);
        }
    }
    $overallProgress = $totalWeight > 0 ? round($weightedSum / $totalWeight, 1) : 0;
}

// Current active phase
$activePhase = $currentCycle ? $PHASE_LABELS[$currentCycle['phase']] ?? $currentCycle['phase'] : 'No active cycle';
$phaseStatus = $currentCycle ? ucfirst($currentCycle['status']) : 'N/A';
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="mb-3">
    <h1 class="page-title">Welcome, <?= escape($_SESSION['user_name']) ?>!</h1>
    <p class="page-subtitle">Here's your goal performance overview</p>
</div>

<!-- Stats Cards -->
<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Total Goals</div>
                <div class="stat-value"><?= $totalGoals ?></div>
            </div>
            <div class="stat-icon info">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value success"><?= $statusCounts['approved'] + $statusCounts['locked'] ?></div>
            </div>
            <div class="stat-icon success">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Pending Review</div>
                <div class="stat-value warning"><?= $statusCounts['submitted'] ?></div>
            </div>
            <div class="stat-icon warning">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Overall Progress</div>
                <div class="stat-value primary"><?= $overallProgress ?>%</div>
            </div>
            <div class="stat-icon primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
        </div>
    </div>
</div>

<!-- Cycle Info + Sheet Status -->
<div class="grid grid-2 mb-3">
    <div class="card">
        <div class="card-header"><div class="card-header-title">Current Cycle</div></div>
        <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div class="flex justify-between"><span class="text-muted">Phase</span><span class="font-semibold"><?= escape($activePhase) ?></span></div>
                <div class="flex justify-between"><span class="text-muted">Status</span><span class="font-semibold"><?= escape($phaseStatus) ?></span></div>
                <?php if ($currentCycle): ?>
                <div class="flex justify-between"><span class="text-muted">Period</span><span class="font-semibold"><?= date('M d', strtotime($currentCycle['start_date'])) ?> - <?= date('M d, Y', strtotime($currentCycle['end_date'])) ?></span></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-header-title">Goal Sheet Status</div></div>
        <div class="card-body">
            <?php if ($sheet): ?>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div class="flex justify-between"><span class="text-muted">Status</span><span class="status-badge status-<?= $sheet['status'] ?>"><?= $STATUS_LABELS[$sheet['status']] ?? $sheet['status'] ?></span></div>
                <div class="flex justify-between"><span class="text-muted">Weightage</span><span class="font-semibold"><?= $sheet['total_weightage'] ?>%</span></div>
                <div class="flex justify-between"><span class="text-muted">Goals</span><span class="font-semibold"><?= $totalGoals ?> / <?= MAX_GOALS ?></span></div>
            </div>
            <?php else: ?>
            <p class="text-muted" style="font-size:14px;">No goal sheet created yet. <a href="my_goals.php" class="link">Create one now</a></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Progress Overview -->
<?php if ($sheet && $totalGoals > 0): ?>
<div class="card">
    <div class="card-header"><div class="card-header-title">Goal Progress Breakdown</div></div>
    <div class="card-body">
        <?php
        $goalsStmt = $pdo->prepare("
            SELECT g.*, a.actual_achievement, a.status as ach_status
            FROM goals g
            LEFT JOIN achievements a ON a.goal_id = g.id AND a.cycle_id = ? AND a.quarter = ?
            WHERE g.goal_sheet_id = ?
        ");
        $goalsStmt->execute([$currentCycle['id'], $currentCycle['phase'] === 'goal_setting' ? 'q1' : $currentCycle['phase'], $sheet['id']]);
        $goals = $goalsStmt->fetchAll();
        foreach ($goals as $goal):
            $progress = calculateProgress($goal['uom'], $goal['planned_target'], $goal['actual_achievement']);
            $progressClass = $progress >= 80 ? 'success' : ($progress >= 50 ? 'primary' : ($progress >= 25 ? 'warning' : 'error'));
        ?>
        <div style="margin-bottom:20px;">
            <div class="flex justify-between items-center mb-1">
                <span style="font-size:14px;font-weight:600;color:var(--text);"><?= escape($goal['title']) ?></span>
                <span style="font-size:14px;font-weight:700;color:var(--<?= $progressClass ?>);"><?= $progress ?>%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill <?= $progressClass ?>" style="width:<?= min($progress, 100) ?>%;"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
