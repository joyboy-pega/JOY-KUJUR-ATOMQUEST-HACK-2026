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
    // Reuse filter parameters for CSV export
    $exportSearch = trim($_GET['search'] ?? '');
    $exportLocation = trim($_GET['location'] ?? '');
    $exportType = trim($_GET['type'] ?? 'all');

    $query = "
        SELECT u.name as employee, u.email,
               CASE WHEN INSTR(u.name, '(') > 0 THEN TRIM(TRAILING ')' FROM SUBSTRING_INDEX(u.name, '(', -1)) ELSE 'Unknown' END as location,
               g.thrust_area, g.title as goal_title, g.description,
               g.uom, g.planned_target, g.weightage, a.quarter, a.actual_achievement, a.status as ach_status,
               (CASE WHEN g.is_shared = 1 OR sga.shared_goal_id IS NOT NULL THEN 1 ELSE 0 END) as is_team_goal
        FROM goals g
        JOIN goal_sheets gs ON gs.id = g.goal_sheet_id
        JOIN users u ON u.id = gs.user_id
        LEFT JOIN achievements a ON a.goal_id = g.id
        LEFT JOIN shared_goal_assignments sga ON sga.user_id = u.id
    ";
    $where = [];
    $params = [];
    if ($userRole === 'manager') { $where[] = 'u.manager_id = ?'; $params[] = $userId; }
    if ($exportSearch !== '') { $where[] = '(u.name LIKE ? OR g.title LIKE ? OR g.thrust_area LIKE ?)'; $like = '%'.$exportSearch.'%'; $params[]=$like;$params[]=$like;$params[]=$like; }
    if ($exportLocation !== '') { $where[] = "(CASE WHEN INSTR(u.name, '(') > 0 THEN TRIM(TRAILING ')' FROM SUBSTRING_INDEX(u.name, '(', -1)) ELSE 'Unknown' END) = ?"; $params[] = $exportLocation; }
    if ($exportType === 'person') { $where[] = ' (g.is_shared = 0 AND sga.shared_goal_id IS NULL) '; }
    if ($exportType === 'team') { $where[] = ' (g.is_shared = 1 OR sga.shared_goal_id IS NOT NULL) '; }
    if (!empty($where)) { $query .= ' WHERE ' . implode(' AND ', $where); }
    $query .= " GROUP BY g.id, a.id ORDER BY location, u.name, g.title";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="goals_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Employee', 'Email', 'Location', 'Thrust Area', 'Goal', 'Description', 'UoM', 'Target', 'Weightage', 'Quarter', 'Achievement', 'Status', 'Goal Type']);
    foreach ($rows as $row) {
        $type = $row['is_team_goal'] ? 'Team/Shared' : 'Person';
        fputcsv($out, [
            $row['employee'], $row['email'], $row['location'], $row['thrust_area'], $row['goal_title'],
            $row['description'], $UOM_LABELS[$row['uom']] ?? $row['uom'],
            $row['planned_target'], $row['weightage'], strtoupper($row['quarter'] ?? ''),
            $row['actual_achievement'], $ACHIEVEMENT_STATUS[$row['ach_status']] ?? '', $type
        ]);
    }
    fclose($out);
    exit;
}

// Filters from GET
$search = trim($_GET['search'] ?? '');
$filterLocation = trim($_GET['location'] ?? '');
$filterType = trim($_GET['type'] ?? 'all'); // all | person | team

// Build base query with derived location from user name (expects 'Name (Location)')
$query = "
    SELECT u.name as employee, u.email, 
           CASE WHEN INSTR(u.name, '(') > 0 THEN TRIM(TRAILING ')' FROM SUBSTRING_INDEX(u.name, '(', -1)) ELSE 'Unknown' END as location,
           gs.status as sheet_status,
           g.title, g.thrust_area, g.uom, g.planned_target, g.weightage, g.is_shared,
           a.quarter, a.actual_achievement, a.status as ach_status,
           (CASE WHEN g.is_shared = 1 OR sga.shared_goal_id IS NOT NULL THEN 1 ELSE 0 END) as is_team_goal
    FROM goals g
    JOIN goal_sheets gs ON gs.id = g.goal_sheet_id
    JOIN users u ON u.id = gs.user_id
    LEFT JOIN achievements a ON a.goal_id = g.id
    LEFT JOIN shared_goal_assignments sga ON sga.user_id = u.id
";

$where = [];
$params = [];

if ($userRole === 'manager') {
    $where[] = 'u.manager_id = ?';
    $params[] = $userId;
}

if ($search !== '') {
    $where[] = '(u.name LIKE ? OR g.title LIKE ? OR g.thrust_area LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}

if ($filterLocation !== '') {
    // match derived location
    $where[] = "(CASE WHEN INSTR(u.name, '(') > 0 THEN TRIM(TRAILING ')' FROM SUBSTRING_INDEX(u.name, '(', -1)) ELSE 'Unknown' END) = ?";
    $params[] = $filterLocation;
}

if ($filterType === 'person') {
    $where[] = ' (g.is_shared = 0 AND sga.shared_goal_id IS NULL) ';
} elseif ($filterType === 'team') {
    $where[] = ' (g.is_shared = 1 OR sga.shared_goal_id IS NOT NULL) ';
}

if (!empty($where)) {
    $query .= ' WHERE ' . implode(' AND ', $where);
}

$query .= " GROUP BY g.id, a.id ORDER BY location, u.name, g.title";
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
<!-- Filters -->
<?php
// fetch distinct derived locations for filter dropdown
$locStmt = $pdo->query("SELECT DISTINCT CASE WHEN INSTR(name, '(') > 0 THEN TRIM(TRAILING ')' FROM SUBSTRING_INDEX(name, '(', -1)) ELSE 'Unknown' END as location FROM users ORDER BY location");
$locations = $locStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<form method="GET" class="mb-3 flex gap-3" style="flex-wrap:wrap;align-items:center;">
    <input type="text" name="search" placeholder="Search employee, goal, thrust area" value="<?= escape($search) ?>" class="form-input" style="max-width:360px;">
    <select name="location" class="form-input" style="width:220px;">
        <option value="">All Locations</option>
        <?php foreach ($locations as $loc): ?>
        <option value="<?= escape($loc) ?>" <?= $filterLocation === $loc ? 'selected' : '' ?>><?= escape($loc) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="type" class="form-input" style="width:180px;">
        <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All Goals</option>
        <option value="person" <?= $filterType === 'person' ? 'selected' : '' ?>>Person-only Goals</option>
        <option value="team" <?= $filterType === 'team' ? 'selected' : '' ?>>Team / Shared Goals</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
    <a href="?" class="btn btn-outline btn-sm">Reset</a>
</form>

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
