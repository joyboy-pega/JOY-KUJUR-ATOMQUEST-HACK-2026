<?php
$pageTitle = 'Shared Goals - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/audit_logger.php';
requireRole(['manager', 'admin']);

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

// Get all shared goals
$sgStmt = $pdo->query("SELECT sg.*, u.name as creator_name FROM shared_goals sg JOIN users u ON u.id = sg.created_by ORDER BY sg.created_at DESC");
$sharedGoals = $sgStmt->fetchAll();

// Get team members for assignment (managers only see their team)
if ($userRole === 'manager') {
    $teamStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE manager_id = ? AND is_active = 1 AND role = 'employee' ORDER BY name");
    $teamStmt->execute([$userId]);
} else {
    $teamStmt = $pdo->query("SELECT id, name, email FROM users WHERE is_active = 1 AND role = 'employee' ORDER BY name");
}
$teamMembers = $teamStmt->fetchAll();
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="flex justify-between items-center mb-3" style="flex-wrap:wrap;gap:16px;">
    <div>
        <h1 class="page-title">Shared Goals</h1>
        <p class="page-subtitle">Create and assign shared goals to team members</p>
    </div>
    <button onclick="document.getElementById('createModal').classList.add('active')" class="btn btn-primary">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Create Shared Goal
    </button>
</div>

<?php if (!empty($sharedGoals)): ?>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
<?php foreach ($sharedGoals as $sg): ?>
<div class="bg-white rounded-xl border border-gray-200 p-5 card-hover">
    <div class="flex justify-between items-start mb-3">
        <h3 class="font-semibold text-gray-800"><?= escape($sg['title']) ?></h3>
        <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full"><?= escape($sg['thrust_area']) ?></span>
    </div>
    <?php if ($sg['description']): ?>
    <p class="text-sm text-gray-500 mb-3"><?= escape($sg['description']) ?></p>
    <?php endif; ?>
    <div class="space-y-1 text-sm mb-4">
        <div class="flex justify-between"><span class="text-gray-500">UoM</span><span><?= $UOM_LABELS[$sg['uom']] ?? $sg['uom'] ?></span></div>
        <div class="flex justify-between"><span class="text-gray-500">Target</span><span class="font-medium"><?= escape($sg['planned_target']) ?></span></div>
        <div class="flex justify-between"><span class="text-gray-500">Created by</span><span><?= escape($sg['creator_name']) ?></span></div>
    </div>
    <?php
    $assignStmt = $pdo->prepare("SELECT sga.*, u.name FROM shared_goal_assignments sga JOIN users u ON u.id = sga.user_id WHERE sga.shared_goal_id = ?");
    $assignStmt->execute([$sg['id']]);
    $assignments = $assignStmt->fetchAll();
    ?>
    <?php if (!empty($assignments)): ?>
    <div class="border-t border-gray-100 pt-3">
        <p class="text-xs font-medium text-gray-500 mb-2">Assigned to:</p>
        <div class="flex flex-wrap gap-1">
            <?php foreach ($assignments as $a): ?>
            <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded"><?= escape($a['name']) ?> (<?= $a['weightage'] ?>%)</span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <button onclick="openAssignModal(<?= $sg['id'] ?>)" class="mt-3 w-full text-center text-sm text-blue-600 hover:text-blue-800 font-medium">Assign to Employee</button>
</div>
<?php endforeach; ?>
</div>
<?php else: ?>
<div class="bg-white rounded-xl border border-gray-200">
    <div class="empty-state">
        <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        <h3 class="text-lg font-medium text-gray-500">No shared goals yet</h3>
        <p class="text-gray-400 mt-1">Create a shared goal to assign to multiple employees</p>
    </div>
</div>
<?php endif; ?>

<!-- Create Modal -->
<div id="createModal" class="modal-backdrop">
    <div class="modal-content p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Create Shared Goal</h3>
        <div class="space-y-3">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title</label><input type="text" id="sgTitle" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Thrust Area</label><input type="text" id="sgThrust" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea id="sgDesc" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">UoM</label>
                <select id="sgUom" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <?php foreach ($UOM_LABELS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Target</label><input type="text" id="sgTarget" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></div>
        </div>
        <div class="flex justify-end gap-2 mt-6">
            <button onclick="document.getElementById('createModal').classList.remove('active')" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg text-sm">Cancel</button>
            <button onclick="createSharedGoal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">Create</button>
        </div>
    </div>
</div>

<!-- Assign Modal -->
<div id="assignModal" class="modal-backdrop">
    <div class="modal-content p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Assign Shared Goal</h3>
        <div class="space-y-3">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                <select id="assignUser" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <?php foreach ($teamMembers as $m): ?><option value="<?= $m['id'] ?>"><?= escape($m['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Weightage (%)</label><input type="number" id="assignWeight" min="10" max="100" value="20" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></div>
        </div>
        <div class="flex justify-end gap-2 mt-6">
            <button onclick="document.getElementById('assignModal').classList.remove('active')" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg text-sm">Cancel</button>
            <button onclick="assignSharedGoal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">Assign</button>
        </div>
    </div>
</div>

<script>
const basePath = '<?= BASE_PATH ?>';
const csrfToken = '<?= csrfToken() ?>';
let assigningGoalId = null;

function openAssignModal(id) { assigningGoalId = id; document.getElementById('assignModal').classList.add('active'); }

async function createSharedGoal() {
    const res = await fetch(basePath + '/backend/api/shared_goals.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf_token: csrfToken, action: 'create', title: document.getElementById('sgTitle').value, thrust_area: document.getElementById('sgThrust').value, description: document.getElementById('sgDesc').value, uom: document.getElementById('sgUom').value, planned_target: document.getElementById('sgTarget').value})
    });
    const result = await res.json();
    if (result.success) { showToast('Shared goal created'); location.reload(); } else { showToast(result.error || 'Error', 'error'); }
}

async function assignSharedGoal() {
    const res = await fetch(basePath + '/backend/api/shared_goals.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf_token: csrfToken, action: 'assign', shared_goal_id: assigningGoalId, user_id: document.getElementById('assignUser').value, weightage: document.getElementById('assignWeight').value})
    });
    const result = await res.json();
    if (result.success) { showToast('Goal assigned'); location.reload(); } else { showToast(result.error || 'Error', 'error'); }
}
</script>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
