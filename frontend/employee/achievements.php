<?php
$pageTitle = 'Achievements - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/progress.php';
requireRole(['employee']);

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$currentCycle = getCurrentCycle($pdo);

if (!$currentCycle) {
    $cycleMessage = 'No active cycle.';
    $goals = [];
} else {
    $cycleMessage = '';
    $sheetStmt = $pdo->prepare("SELECT * FROM goal_sheets WHERE user_id = ? AND cycle_id = ?");
    $sheetStmt->execute([$userId, $currentCycle['id']]);
    $sheet = $sheetStmt->fetch();

    $goals = [];
    if ($sheet) {
        $gStmt = $pdo->prepare("
            SELECT g.*, a.id as ach_id, a.actual_achievement, a.status as ach_status, a.quarter
            FROM goals g
            LEFT JOIN achievements a ON a.goal_id = g.id AND a.cycle_id = ? AND a.quarter = ?
            WHERE g.goal_sheet_id = ?
            ORDER BY g.id ASC
        ");
        $quarter = in_array($currentCycle['phase'], ['q1','q2','q3','q4']) ? $currentCycle['phase'] : 'q1';
        $gStmt->execute([$currentCycle['id'], $quarter, $sheet['id']]);
        $goals = $gStmt->fetchAll();
    }
}

$canEdit = $currentCycle && in_array($currentCycle['phase'], ['q1', 'q2', 'q3', 'q4']) && $currentCycle['status'] === 'open';
$activeQuarter = $currentCycle ? (in_array($currentCycle['phase'], ['q1','q2','q3','q4']) ? $currentCycle['phase'] : 'q1') : 'q1';
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="mb-3">
    <h1 class="page-title">Quarterly Achievements</h1>
    <p class="page-subtitle">
        <?= $currentCycle ? ($PHASE_LABELS[$currentCycle['phase']] ?? '') . ' - ' . $currentCycle['year'] : 'No active cycle' ?>
    </p>
</div>

<?php if ($cycleMessage): ?>
<div class="alert alert-warning">
    <p><?= $cycleMessage ?></p>
</div>
<?php endif; ?>

<?php if (!empty($goals)): ?>
<div class="bg-white rounded-xl border border-gray-200">
    <div class="px-5 py-4 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Goals - <?= strtoupper($activeQuarter) ?> Update</h3>
        <?php if ($canEdit): ?>
        <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full font-medium">Active</span>
        <?php else: ?>
        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full font-medium">Read Only</span>
        <?php endif; ?>
    </div>
    <div class="overflow-x-auto">
        <table class="data-table w-full">
            <thead>
                <tr>
                    <th>Goal</th>
                    <th>UoM</th>
                    <th>Target</th>
                    <th>Actual</th>
                    <th>Progress</th>
                    <th>Status</th>
                    <?php if ($canEdit): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($goals as $goal):
                    $progress = calculateProgress($goal['uom'], $goal['planned_target'], $goal['actual_achievement']);
                    $progressColor = getProgressColor($progress);
                    $progressBg = getProgressBg($progress);
                ?>
                <tr>
                    <td>
                        <p class="font-medium text-gray-800"><?= escape($goal['title']) ?></p>
                        <p class="text-xs text-gray-500"><?= escape($goal['thrust_area']) ?></p>
                    </td>
                    <td class="text-sm"><?= $UOM_LABELS[$goal['uom']] ?? $goal['uom'] ?></td>
                    <td class="text-sm font-medium"><?= escape($goal['planned_target']) ?></td>
                    <td>
                        <?php if ($canEdit): ?>
                        <input type="text" id="ach_<?= $goal['id'] ?>" value="<?= escape($goal['actual_achievement'] ?? '') ?>" class="w-24 px-2 py-1 border border-gray-300 rounded text-sm">
                        <?php else: ?>
                        <span class="text-sm"><?= escape($goal['actual_achievement'] ?? '-') ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="w-16 bg-gray-200 rounded-full h-1.5">
                                <div class="<?= $progressBg ?> h-1.5 rounded-full progress-bar" style="width: <?= $progress ?>%"></div>
                            </div>
                            <span class="text-sm font-medium <?= $progressColor ?>"><?= $progress ?>%</span>
                        </div>
                    </td>
                    <td>
                        <?php if ($canEdit): ?>
                        <select id="status_<?= $goal['id'] ?>" class="text-sm border border-gray-300 rounded px-2 py-1">
                            <?php foreach ($ACHIEVEMENT_STATUS as $key => $label): ?>
                            <option value="<?= $key ?>" <?= ($goal['ach_status'] ?? 'not_started') === $key ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php else: ?>
                        <span class="text-sm"><?= $ACHIEVEMENT_STATUS[$goal['ach_status'] ?? 'not_started'] ?? 'Not Started' ?></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($canEdit): ?>
                    <td>
                        <button onclick="saveAchievement(<?= $goal['id'] ?>)" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded text-sm transition">Save</button>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="bg-white rounded-xl border border-gray-200">
    <div class="empty-state">
        <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <h3 class="text-lg font-medium text-gray-500">No goals to track</h3>
        <p class="text-gray-400 mt-1">Create goals first in <a href="my_goals.php" class="text-blue-600 hover:underline">My Goals</a></p>
    </div>
</div>
<?php endif; ?>

<script>
const basePath = '<?= BASE_PATH ?>';
const csrfToken = '<?= csrfToken() ?>';
const cycleId = <?= $currentCycle ? $currentCycle['id'] : 'null' ?>;
const quarter = '<?= $activeQuarter ?>';

async function saveAchievement(goalId) {
    const achievement = document.getElementById('ach_' + goalId).value;
    const status = document.getElementById('status_' + goalId).value;
    const res = await fetch(basePath + '/backend/api/achievements.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf_token: csrfToken, goal_id: goalId, cycle_id: cycleId, quarter: quarter, actual_achievement: achievement, status: status})
    });
    const result = await res.json();
    if (result.success) {
        showToast('Achievement updated');
    } else {
        showToast(result.error || 'Error saving', 'error');
    }
}
</script>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
