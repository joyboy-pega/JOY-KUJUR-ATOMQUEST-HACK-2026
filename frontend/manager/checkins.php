<?php
$pageTitle = 'Check-ins - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/progress.php';
requireRole(['manager']);

$pdo = Database::getInstance()->getConnection();
$managerId = $_SESSION['user_id'];
$currentCycle = getCurrentCycle($pdo);

$teamStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE manager_id = ? AND is_active = 1 ORDER BY name");
$teamStmt->execute([$managerId]);
$teamMembers = $teamStmt->fetchAll();
$teamIds = array_column($teamMembers, 'id');

$filterUser = isset($_GET['user']) ? intval($_GET['user']) : null;
$activeQuarter = $currentCycle ? (in_array($currentCycle['phase'], ['q1','q2','q3','q4']) ? $currentCycle['phase'] : 'q1') : 'q1';

$conditions = "gs.cycle_id = ? AND gs.status IN ('approved', 'locked')";
$params = [$currentCycle['id'] ?? 0];

if ($filterUser && in_array($filterUser, $teamIds)) {
    $conditions .= " AND gs.user_id = ?";
    $params[] = $filterUser;
} else {
    $conditions .= " AND gs.user_id IN (" . implode(',', array_fill(0, count($teamIds), '?')) . ")";
    $params = array_merge([$currentCycle['id'] ?? 0], $teamIds);
}

$checkinsStmt = $pdo->prepare("
    SELECT gs.id as sheet_id, gs.status as sheet_status, u.name as user_name, u.email as user_email,
           g.id as goal_id, g.title, g.thrust_area, g.uom, g.planned_target, g.weightage,
           a.id as ach_id, a.actual_achievement, a.status as ach_status, a.quarter
    FROM goal_sheets gs
    JOIN users u ON u.id = gs.user_id
    JOIN goals g ON g.goal_sheet_id = gs.id
    LEFT JOIN achievements a ON a.goal_id = g.id AND a.cycle_id = gs.cycle_id AND a.quarter = ?
    WHERE $conditions
    ORDER BY u.name, g.id ASC
");
$params = array_merge([$activeQuarter], $params);
$checkinsStmt->execute($params);
$checkins = $checkinsStmt->fetchAll();

// Group by user
$grouped = [];
foreach ($checkins as $c) {
    if (!isset($grouped[$c['user_name']])) {
        $grouped[$c['user_name']] = ['email' => $c['user_email'], 'goals' => []];
    }
    $grouped[$c['user_name']]['goals'][] = $c;
}
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="flex justify-between items-center mb-3" style="flex-wrap:wrap;gap:16px;">
    <div>
        <h1 class="page-title">Quarterly Check-ins</h1>
        <p class="page-subtitle"><?= strtoupper($activeQuarter) ?> - <?= $currentCycle['year'] ?? 'N/A' ?></p>
    </div>
    <select onchange="location.href='checkins.php?user='+this.value" class="form-input" style="width:auto;min-width:180px;">
        <option value="0">All Team Members</option>
        <?php foreach ($teamMembers as $m): ?>
        <option value="<?= $m['id'] ?>" <?= $filterUser == $m['id'] ? 'selected' : '' ?>><?= escape($m['name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<?php if (!empty($grouped)): ?>
<div class="space-y-6">
<?php foreach ($grouped as $userName => $data): ?>
<div class="card">
    <div class="card-body" style="border-bottom:1px solid var(--border);">
        <div class="flex items-center gap-3">
            <div class="user-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
            <div>
                <div class="font-semibold" style="color:var(--text);"><?= escape($userName) ?></div>
                <div style="font-size:12px;color:var(--text-tertiary);"><?= escape($data['email']) ?></div>
            </div>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="data-table w-full">
            <thead>
                <tr>
                    <th>Goal</th>
                    <th>Target</th>
                    <th>Actual</th>
                    <th>Progress</th>
                    <th>Status</th>
                    <th>Comments</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['goals'] as $goal):
                    $progress = calculateProgress($goal['uom'], $goal['planned_target'], $goal['actual_achievement']);
                    $progressColor = getProgressColor($progress);
                    $progressBg = getProgressBg($progress);
                    $commentsStmt = $pdo->prepare("SELECT c.*, u.name as manager_name FROM checkin_comments c JOIN users u ON u.id = c.manager_id WHERE c.achievement_id = ? ORDER BY c.created_at DESC");
                    $commentsStmt->execute([$goal['ach_id'] ?? 0]);
                    $comments = $commentsStmt->fetchAll();
                ?>
                <tr>
                    <td>
                        <p class="font-medium text-sm"><?= escape($goal['title']) ?></p>
                        <p class="text-xs text-gray-500"><?= escape($goal['thrust_area']) ?></p>
                    </td>
                    <td class="text-sm font-medium"><?= escape($goal['planned_target']) ?></td>
                    <td class="text-sm"><?= escape($goal['actual_achievement'] ?? '-') ?></td>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="w-16 bg-gray-200 rounded-full h-1.5">
                                <div class="<?= $progressBg ?> h-1.5 rounded-full" style="width: <?= $progress ?>%"></div>
                            </div>
                            <span class="text-sm font-medium <?= $progressColor ?>"><?= $progress ?>%</span>
                        </div>
                    </td>
                    <td>
                        <span class="text-sm"><?= $ACHIEVEMENT_STATUS[$goal['ach_status'] ?? 'not_started'] ?? 'Not Started' ?></span>
                    </td>
                    <td>
                        <div class="space-y-1">
                            <?php foreach ($comments as $c): ?>
                            <div class="text-xs bg-gray-50 rounded px-2 py-1">
                                <span class="font-medium"><?= escape($c['manager_name']) ?></span>: <?= escape($c['comment']) ?>
                            </div>
                            <?php endforeach; ?>
                            <?php if ($goal['ach_id']): ?>
                            <div class="flex gap-1 mt-1">
                                <input type="text" id="comment_<?= $goal['ach_id'] ?>" placeholder="Add comment..." class="flex-1 px-2 py-1 border border-gray-300 rounded text-xs">
                                <button onclick="addComment(<?= $goal['ach_id'] ?>)" class="bg-blue-600 hover:bg-blue-700 text-white px-2 py-1 rounded text-xs transition">Add</button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php else: ?>
<div class="bg-white rounded-xl border border-gray-200">
    <div class="empty-state">
        <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        <h3 class="text-lg font-medium text-gray-500">No check-ins available</h3>
        <p class="text-gray-400 mt-1">Approved goal sheets with quarterly updates will appear here</p>
    </div>
</div>
<?php endif; ?>

<script>
const basePath = '<?= BASE_PATH ?>';
const csrfToken = '<?= csrfToken() ?>';

async function addComment(achId) {
    const input = document.getElementById('comment_' + achId);
    const comment = input.value.trim();
    if (!comment) return;
    const res = await fetch(basePath + '/backend/api/approvals.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf_token: csrfToken, action: 'add_comment', achievement_id: achId, comment: comment})
    });
    const result = await res.json();
    if (result.success) {
        showToast('Comment added');
        location.reload();
    } else {
        showToast(result.error || 'Error', 'error');
    }
}
</script>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
