<?php
$pageTitle = 'Reports - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/progress.php';
requireRole(['admin', 'manager']);

$pdo = Database::getInstance()->getConnection();
$userRole = $_SESSION['user_role'];
$userId = $_SESSION['user_id'];

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $query = "
        SELECT u.name as employee, u.email, g.thrust_area, g.title as goal_title, g.description,
               g.uom, g.planned_target, g.weightage, a.quarter, a.actual_achievement, a.status as ach_status
        FROM goals g
        JOIN goal_sheets gs ON gs.id = g.goal_sheet_id
        JOIN users u ON u.id = gs.user_id
        LEFT JOIN achievements a ON a.goal_id = g.id
    ";
    $params = [];

    if ($userRole === 'manager') {
        $query .= " WHERE u.manager_id = ?";
        $params[] = $userId;
    }

    $query .= " ORDER BY u.name, g.title, a.quarter";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="goals_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Employee', 'Email', 'Thrust Area', 'Goal', 'Description', 'UoM', 'Target', 'Weightage', 'Quarter', 'Achievement', 'Status']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['employee'], $row['email'], $row['thrust_area'], $row['goal_title'],
            $row['description'], $UOM_LABELS[$row['uom']] ?? $row['uom'],
            $row['planned_target'], $row['weightage'], strtoupper($row['quarter'] ?? ''),
            $row['actual_achievement'], $ACHIEVEMENT_STATUS[$row['ach_status']] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// Get report data
$query = "
    SELECT u.name as employee, u.email, gs.status as sheet_status,
           g.title, g.thrust_area, g.uom, g.planned_target, g.weightage,
           a.quarter, a.actual_achievement, a.status as ach_status
    FROM goals g
    JOIN goal_sheets gs ON gs.id = g.goal_sheet_id
    JOIN users u ON u.id = gs.user_id
    LEFT JOIN achievements a ON a.goal_id = g.id
";
$params = [];

if ($userRole === 'manager') {
    $query .= " WHERE u.manager_id = ?";
    $params[] = $userId;
}

$query .= " ORDER BY u.name, g.title";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reportData = $stmt->fetchAll();

// Summary stats
$totalGoals = count($reportData);
$withAchievement = 0;
$totalProgress = 0;
$progressCount = 0;
foreach ($reportData as $r) {
    if ($r['actual_achievement'] !== null) {
        $withAchievement++;
        $progress = calculateProgress($r['uom'], $r['planned_target'], $r['actual_achievement']);
        $totalProgress += $progress;
        $progressCount++;
    }
}
$avgProgress = $progressCount > 0 ? round($totalProgress / $progressCount, 1) : 0;
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="flex justify-between items-center mb-3" style="flex-wrap:wrap;gap:16px;">
    <div>
        <h1 class="page-title">Reports</h1>
        <p class="page-subtitle">Achievement reports and analytics</p>
    </div>
    <a href="?export=csv" class="btn btn-success">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Export CSV
    </a>
</div>

<!-- Summary Cards -->
<div class="grid grid-3 mb-3">
    <div class="stat-card">
        <div class="stat-label">Total Goals</div>
        <div class="stat-value"><?= $totalGoals ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">With Achievements</div>
        <div class="stat-value info"><?= $withAchievement ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Avg Progress</div>
        <div class="stat-value success"><?= $avgProgress ?>%</div>
    </div>
</div>

<!-- Report Table -->
<div class="card">
    <div class="card-header"><div class="card-header-title">Achievement Report</div></div>
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr><th>Employee</th><th>Goal</th><th>Target</th><th>Achievement</th><th>Quarter</th><th>Progress</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $row):
                    $progress = calculateProgress($row['uom'], $row['planned_target'], $row['actual_achievement']);
                    $progressClass = $progress >= 80 ? 'success' : ($progress >= 50 ? 'primary' : ($progress >= 25 ? 'warning' : 'error'));
                ?>
                <tr>
                    <td>
                        <div class="font-semibold" style="font-size:13px;"><?= escape($row['employee']) ?></div>
                        <div style="font-size:12px;color:var(--text-tertiary);"><?= escape($row['thrust_area']) ?></div>
                    </td>
                    <td style="font-size:13px;"><?= escape($row['title']) ?></td>
                    <td class="font-semibold" style="font-size:13px;"><?= escape($row['planned_target']) ?></td>
                    <td style="font-size:13px;"><?= escape($row['actual_achievement'] ?? '-') ?></td>
                    <td style="font-size:13px;"><?= $row['quarter'] ? strtoupper($row['quarter']) : '-' ?></td>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="progress-track" style="width:48px;">
                                <div class="progress-fill <?= $progressClass ?>" style="width:<?= min($progress, 100) ?>%;"></div>
                            </div>
                            <span style="font-size:13px;font-weight:600;color:var(--<?= $progressClass ?>);"><?= $progress ?>%</span>
                        </div>
                    </td>
                    <td style="font-size:13px;"><?= $ACHIEVEMENT_STATUS[$row['ach_status']] ?? '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
