<?php
$pageTitle = 'Dashboard - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/progress.php';
requireRole(['manager']);

$pdo = Database::getInstance()->getConnection();
$managerId = $_SESSION['user_id'];
$currentCycle = getCurrentCycle($pdo);

// Team members
$teamStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE manager_id = ? AND is_active = 1 ORDER BY name");
$teamStmt->execute([$managerId]);
$teamMembers = $teamStmt->fetchAll();
$teamCount = count($teamMembers);

// Submission stats
$submitted = 0;
$pending = 0;
$approved = 0;
$rework = 0;
if (!empty($teamMembers)) {
    $ids = array_column($teamMembers, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $cycleId = $currentCycle['id'] ?? 0;

    $stmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM goal_sheets WHERE user_id IN ($placeholders) AND cycle_id = ? GROUP BY status");
    $stmt->execute([...$ids, $cycleId]);
    while ($row = $stmt->fetch()) {
        switch ($row['status']) {
            case 'draft': break;
            case 'submitted': $pending += $row['cnt']; break;
            case 'approved': $approved += $row['cnt']; break;
            case 'locked': $approved += $row['cnt']; break;
            case 'rework': $rework += $row['cnt']; break;
        }
        $submitted += $row['cnt'];
    }
}

$completionRate = $teamCount > 0 ? round(($approved / $teamCount) * 100, 1) : 0;
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="mb-3">
    <h1 class="page-title">Manager Dashboard</h1>
    <p class="page-subtitle">Review and manage your team's goals</p>
</div>

<!-- Stats Cards -->
<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Team Members</div>
                <div class="stat-value info"><?= $teamCount ?></div>
            </div>
            <div class="stat-icon info">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Pending Review</div>
                <div class="stat-value warning"><?= $pending ?></div>
            </div>
            <div class="stat-icon warning">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value success"><?= $approved ?></div>
            </div>
            <div class="stat-icon success">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-content">
            <div>
                <div class="stat-label">Completion Rate</div>
                <div class="stat-value primary"><?= $completionRate ?>%</div>
            </div>
            <div class="stat-icon primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="grid grid-2 mb-3">
    <a href="team_goals.php" class="action-card" style="text-align:left;">
        <div style="display:flex;align-items:center;gap:16px;">
            <div class="icon-wrap" style="background:var(--info-light);margin:0;">
                <svg style="color:var(--info);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <div>
                <h3 style="color:var(--text);">Review Team Goals</h3>
                <p style="font-size:13px;color:var(--text-secondary);margin-top:2px;"><?= $pending ?> submissions awaiting your review</p>
            </div>
        </div>
    </a>
    <a href="checkins.php" class="action-card" style="text-align:left;">
        <div style="display:flex;align-items:center;gap:16px;">
            <div class="icon-wrap" style="background:var(--success-light);margin:0;">
                <svg style="color:var(--success);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <h3 style="color:var(--text);">Quarterly Check-ins</h3>
                <p style="font-size:13px;color:var(--text-secondary);margin-top:2px;">Review team progress and add comments</p>
            </div>
        </div>
    </a>
</div>

<!-- Team Overview Table -->
<div class="card">
    <div class="card-header"><div class="card-header-title">Team Overview</div></div>
    <?php if (!empty($teamMembers)): ?>
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Email</th>
                    <th>Sheet Status</th>
                    <th>Goals</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teamMembers as $member):
                    $mSheetStmt = $pdo->prepare("SELECT * FROM goal_sheets WHERE user_id = ? AND cycle_id = ?");
                    $mSheetStmt->execute([$member['id'], $currentCycle['id'] ?? 0]);
                    $mSheet = $mSheetStmt->fetch();
                    $mGoalsCount = 0;
                    if ($mSheet) {
                        $gcStmt = $pdo->prepare("SELECT COUNT(*) FROM goals WHERE goal_sheet_id = ?");
                        $gcStmt->execute([$mSheet['id']]);
                        $mGoalsCount = $gcStmt->fetchColumn();
                    }
                ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="user-avatar"><?= strtoupper(substr($member['name'], 0, 1)) ?></div>
                            <span class="font-semibold"><?= escape($member['name']) ?></span>
                        </div>
                    </td>
                    <td style="color:var(--text-secondary);"><?= escape($member['email']) ?></td>
                    <td>
                        <?php if ($mSheet): ?>
                            <span class="status-badge status-<?= $mSheet['status'] ?>"><?= $STATUS_LABELS[$mSheet['status']] ?? $mSheet['status'] ?></span>
                        <?php else: ?>
                            <span style="color:var(--text-tertiary);font-size:13px;">Not created</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $mGoalsCount ?></td>
                    <td>
                        <?php if ($mSheet): ?>
                            <a href="team_goals.php?user=<?= $member['id'] ?>" class="link" style="font-size:13px;">View</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <svg width="64" height="64" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        <h3>No team members assigned</h3>
        <p>Contact admin to assign team members</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
