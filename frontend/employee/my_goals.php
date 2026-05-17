<?php
$pageTitle = 'My Goals - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/validation.php';
require_once dirname(__DIR__, 2) . '/backend/includes/audit_logger.php';
requireRole(['employee']);

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$currentCycle = getCurrentCycle($pdo);

if (!$currentCycle) {
    $cycleMessage = 'No active cycle. Contact admin.';
} else {
    $cycleMessage = '';
}

$sheetStmt = $pdo->prepare("SELECT * FROM goal_sheets WHERE user_id = ? AND cycle_id = ?");
$sheetStmt->execute([$userId, $currentCycle['id'] ?? 0]);
$sheet = $sheetStmt->fetch();

$goals = [];
if ($sheet) {
    $gStmt = $pdo->prepare("SELECT * FROM goals WHERE goal_sheet_id = ? ORDER BY id ASC");
    $gStmt->execute([$sheet['id']]);
    $goals = $gStmt->fetchAll();
}

$canEdit = $sheet ? in_array($sheet['status'], ['draft', 'rework']) : true;
$canSubmit = $sheet && in_array($sheet['status'], ['draft', 'rework']) && !empty($goals);
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="flex justify-between items-center mb-3" style="flex-wrap:wrap;gap:16px;">
    <div>
        <h1 class="page-title">My Goals</h1>
        <p class="page-subtitle">
            <?= $currentCycle ? ($PHASE_LABELS[$currentCycle['phase']] ?? '') . ' - ' . $currentCycle['year'] : 'No active cycle' ?>
        </p>
    </div>
    <?php if ($cycleMessage): ?>
        <div class="text-error" style="font-size:14px;"><?= $cycleMessage ?></div>
    <?php endif; ?>
</div>

<?php if ($sheet): ?>
<div class="flex items-center gap-3 mb-3">
    <span class="status-badge status-<?= $sheet['status'] ?>"><?= $STATUS_LABELS[$sheet['status']] ?? $sheet['status'] ?></span>
    <?php if ($canSubmit): ?>
    <button onclick="submitSheet()" class="btn btn-primary btn-sm">Submit for Approval</button>
    <?php endif; ?>
</div>

<?php // Lock workflow banner based on sheet status ?>
<?php if ($sheet['status'] === 'locked'): ?>
    <div class="lock-banner"><span class="status">LOCKED</span><div class="status-subtle">This goal sheet is locked and read-only. Contact admin to re-open.</div></div>
<?php elseif ($sheet['status'] === 'submitted'): ?>
    <div class="lock-banner" style="background:linear-gradient(90deg,#fb923c,#f97316)"><span class="status">SUBMITTED</span><div class="status-subtle">Submitted and awaiting approval.</div></div>
<?php elseif ($sheet['status'] === 'approved'): ?>
    <div class="lock-banner" style="background:linear-gradient(90deg,#10b981,#059669)"><span class="status">APPROVED</span><div class="status-subtle">Approved — manager can lock this sheet.</div></div>
<?php elseif ($sheet['status'] === 'rework'): ?>
    <div class="lock-banner" style="background:linear-gradient(90deg,#ef4444,#b91c1c)"><span class="status">REWORK</span><div class="status-subtle">Please update as requested and resubmit.</div></div>
<?php endif; ?>
<?php endif; ?>

<!-- Goals Form -->
<div class="bg-white rounded-xl border border-gray-200">
    <div class="px-5 py-4 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Goal Sheet</h3>
        <?php if ($canEdit): ?>
        <button onclick="addGoalRow()" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add Goal
        </button>
        <?php endif; ?>
    </div>

    <div class="p-5">
        <?php if (!$sheet && !$cycleMessage): ?>
        <div class="text-center py-8">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <h3 class="text-lg font-medium text-gray-500 mb-2">No goal sheet yet</h3>
            <p class="text-gray-400 mb-4">Create your first goal sheet to get started</p>
            <button onclick="createSheet()" class="btn btn-primary">Create Goal Sheet</button>
        </div>
        <?php else: ?>
        <div id="goalsContainer">
            <?php if (empty($goals) && $canEdit): ?>
            <div id="emptyGoals" class="text-center py-6">
                <p class="text-gray-400">No goals added yet. Click "Add Goal" to begin.</p>
            </div>
            <?php endif; ?>
            <?php foreach ($goals as $index => $goal): ?>
            <?php $isShared = !empty($goal['is_shared']); ?>
            <div class="goal-row <?= $isShared ? 'shared-goal-row' : '' ?> bg-gray-50 rounded-lg p-4 mb-3 border border-gray-200" data-id="<?= $goal['id'] ?>" data-shared="<?= $isShared ? '1' : '0' ?>">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Thrust Area</label>
                        <input type="text" value="<?= escape($goal['thrust_area']) ?>" data-field="thrust_area" <?= (!$canEdit || $isShared) ? 'disabled' : '' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm <?= ($canEdit && !$isShared) ? '' : 'bg-gray-100' ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Goal Title</label>
                        <input type="text" value="<?= escape($goal['title']) ?>" data-field="title" <?= (!$canEdit || $isShared) ? 'disabled' : '' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm <?= ($canEdit && !$isShared) ? '' : 'bg-gray-100' ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Unit of Measurement</label>
                        <select data-field="uom" <?= (!$canEdit || $isShared) ? 'disabled' : '' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm <?= ($canEdit && !$isShared) ? '' : 'bg-gray-100' ?>">
                            <?php foreach ($UOM_LABELS as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $goal['uom'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Description</label>
                        <input type="text" value="<?= escape($goal['description'] ?? '') ?>" data-field="description" <?= (!$canEdit || $isShared) ? 'disabled' : '' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm <?= ($canEdit && !$isShared) ? '' : 'bg-gray-100' ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Planned Target</label>
                        <input type="text" value="<?= escape($goal['planned_target']) ?>" data-field="planned_target" <?= (!$canEdit || $isShared) ? 'disabled' : '' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm <?= ($canEdit && !$isShared) ? '' : 'bg-gray-100' ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Weightage (%)</label>
                        <input type="number" value="<?= $goal['weightage'] ?>" data-field="weightage" min="10" max="100" <?= (!$canEdit && !$isShared) ? 'disabled' : '' ?> class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm <?= ($canEdit || $isShared) ? '' : 'bg-gray-100' ?>">
                        <?php if ($isShared): ?><div class="text-xs text-muted mt-1">Shared goal — you may only edit weight.</div><?php endif; ?>
                    </div>
                    <div class="flex items-end">
                        <?php if ($canEdit): ?>
                        <button onclick="saveGoal(<?= $goal['id'] ?>)" class="bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded-lg text-sm transition">Save</button>
                        <button onclick="deleteGoal(<?= $goal['id'] ?>)" class="ml-2 bg-red-50 hover:bg-red-100 text-red-600 px-3 py-2 rounded-lg text-sm transition">Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- New goal template (hidden) -->
        <div id="newGoalTemplate" class="hidden">
            <div class="goal-row bg-blue-50 rounded-lg p-4 mb-3 border border-blue-200" data-new="true">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Thrust Area</label>
                        <input type="text" data-field="thrust_area" placeholder="e.g. Engineering" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Goal Title</label>
                        <input type="text" data-field="title" placeholder="e.g. Reduce API response time" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Unit of Measurement</label>
                        <select data-field="uom" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <?php foreach ($UOM_LABELS as $key => $label): ?>
                            <option value="<?= $key ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Description</label>
                        <input type="text" data-field="description" placeholder="Brief description of the goal" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Planned Target</label>
                        <input type="text" data-field="planned_target" placeholder="e.g. 200ms" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Weightage (%)</label>
                        <input type="number" data-field="weightage" min="10" max="100" value="10" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div class="flex items-end gap-2">
                        <button onclick="saveNewGoal()" class="bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded-lg text-sm transition">Add</button>
                        <button onclick="cancelNewGoal()" class="bg-gray-200 hover:bg-gray-300 text-gray-600 px-3 py-2 rounded-lg text-sm transition">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($canEdit): ?>
        <!-- Weight summary -->
        <div class="mt-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
            <div class="flex justify-between items-center">
                <span class="text-sm font-medium text-gray-600">Total Weightage</span>
                <span id="totalWeightDisplay" class="text-lg font-bold text-gray-800"><?= array_sum(array_column($goals, 'weightage')) ?>%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                <div id="weightBar" class="bg-blue-500 h-2 rounded-full transition-all duration-300" style="width: <?= min(array_sum(array_column($goals, 'weightage')), 100) ?>%"></div>
            </div>
            <p id="weightMessage" class="text-xs mt-1 <?= abs(array_sum(array_column($goals, 'weightage')) - 100) < 0.01 ? 'text-green-600' : 'text-red-600' ?>">
                <?= abs(array_sum(array_column($goals, 'weightage')) - 100) < 0.01 ? 'Weightage totals exactly 100%' : 'Must equal exactly 100%' ?>
            </p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
const basePath = '<?= BASE_PATH ?>';
const sheetId = <?= $sheet ? $sheet['id'] : 'null' ?>;
const csrfToken = '<?= csrfToken() ?>';
const currentGoalCount = <?= count($goals) ?>;
const maxGoals = <?= MAX_GOALS ?>;
const minWeight = <?= MIN_WEIGHTAGE ?>;

function updateWeightDisplay() {
    const inputs = document.querySelectorAll('.goal-row input[data-field="weightage"]');
    let total = 0;
    inputs.forEach(i => total += parseFloat(i.value) || 0);
    const display = document.getElementById('totalWeightDisplay');
    const bar = document.getElementById('weightBar');
    const msg = document.getElementById('weightMessage');
    if (display) display.textContent = total + '%';
    if (bar) bar.style.width = Math.min(total, 100) + '%';
    if (msg) {
        if (Math.abs(total - 100) < 0.01) {
            msg.textContent = 'Weightage totals exactly 100%';
            msg.className = 'text-xs mt-1 text-green-600';
        } else {
            msg.textContent = 'Must equal exactly 100% (current: ' + total + '%)';
            msg.className = 'text-xs mt-1 text-red-600';
        }
    }
}

function addGoalRow() {
    if (currentGoalCount + document.querySelectorAll('[data-new="true"]').length >= maxGoals) {
        showToast('Maximum ' + maxGoals + ' goals allowed', 'warning');
        return;
    }
    document.getElementById('emptyGoals')?.remove();
    const template = document.getElementById('newGoalTemplate').firstElementChild.cloneNode(true);
    document.getElementById('goalsContainer').appendChild(template);
}

function cancelNewGoal() {
    document.querySelectorAll('[data-new="true"]').forEach(el => el.remove());
}

async function saveNewGoal() {
    const row = document.querySelector('[data-new="true"]');
    if (!row) return;
    const data = {
        csrf_token: csrfToken,
        sheet_id: sheetId,
        thrust_area: row.querySelector('[data-field="thrust_area"]').value,
        title: row.querySelector('[data-field="title"]').value,
        uom: row.querySelector('[data-field="uom"]').value,
        description: row.querySelector('[data-field="description"]').value,
        planned_target: row.querySelector('[data-field="planned_target"]').value,
        weightage: row.querySelector('[data-field="weightage"]').value
    };
    const res = await fetch(basePath + '/backend/api/goals.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    });
    const result = await res.json();
    if (result.success) {
        showToast('Goal added successfully');
        location.reload();
    } else {
        showToast(result.error || 'Error adding goal', 'error');
    }
}

async function saveGoal(id) {
    const row = document.querySelector(`[data-id="${id}"]`);
    const data = {
        csrf_token: csrfToken,
        action: 'update',
        goal_id: id,
        thrust_area: row.querySelector('[data-field="thrust_area"]').value,
        title: row.querySelector('[data-field="title"]').value,
        uom: row.querySelector('[data-field="uom"]').value,
        description: row.querySelector('[data-field="description"]').value,
        planned_target: row.querySelector('[data-field="planned_target"]').value,
        weightage: row.querySelector('[data-field="weightage"]').value
    };
    const res = await fetch(basePath + '/backend/api/goals.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    });
    const result = await res.json();
    if (result.success) {
        showToast('Goal updated successfully');
        updateWeightDisplay();
    } else {
        showToast(result.error || 'Error updating goal', 'error');
    }
}

async function deleteGoal(id) {
    if (!confirm('Delete this goal?')) return;
    const res = await fetch(basePath + '/backend/api/goals.php', {
        method: 'DELETE',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf_token: csrfToken, goal_id: id})
    });
    const result = await res.json();
    if (result.success) {
        showToast('Goal deleted');
        location.reload();
    } else {
        showToast(result.error || 'Error deleting goal', 'error');
    }
}

async function createSheet() {
    const res = await fetch(basePath + '/backend/api/goals.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf_token: csrfToken, action: 'create_sheet'})
    });
    const result = await res.json();
    if (result.success) {
        showToast('Goal sheet created');
        location.reload();
    } else {
        showToast(result.error || 'Error creating sheet', 'error');
    }
}

async function submitSheet() {
    if (!confirm('Submit this goal sheet for approval? You cannot edit it after submission.')) return;
    const res = await fetch(basePath + '/backend/api/goals.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({csrf_token: csrfToken, action: 'submit_sheet', sheet_id: sheetId})
    });
    const result = await res.json();
    if (result.success) {
        showToast('Goal sheet submitted for approval');
        location.reload();
    } else {
        showToast(result.error || result.errors?.join(', ') || 'Error submitting sheet', 'error');
    }
}

document.addEventListener('input', (e) => {
    if (e.target.dataset.field === 'weightage') updateWeightDisplay();
});
</script>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
