<?php
$pageTitle = 'Team Goals - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/progress.php';
requireRole(['manager']);

$pdo = Database::getInstance()->getConnection();
$managerId = $_SESSION['user_id'];
$currentCycle = getCurrentCycle($pdo);
$filterUser = isset($_GET['user']) ? intval($_GET['user']) : null;

$teamStmt = $pdo->prepare("SELECT id, name, email FROM users WHERE manager_id = ? AND is_active = 1 ORDER BY name");
$teamStmt->execute([$managerId]);
$teamMembers = $teamStmt->fetchAll();
$teamIds = array_column($teamMembers, 'id');

$conditions = "gs.cycle_id = ? AND gs.status IN ('submitted', 'approved', 'locked', 'rework')";
$params = [$currentCycle['id'] ?? 0];

if ($filterUser && in_array($filterUser, $teamIds)) {
    $conditions .= " AND gs.user_id = ?";
    $params[] = $filterUser;
} else {
    $conditions .= " AND gs.user_id IN (" . implode(',', array_fill(0, count($teamIds), '?')) . ")";
    $params = array_merge([$currentCycle['id'] ?? 0], $teamIds);
}

$sheetsStmt = $pdo->prepare("
    SELECT gs.*, u.name as user_name, u.email as user_email,
           (SELECT COUNT(*) FROM goals WHERE goal_sheet_id = gs.id) as goal_count
    FROM goal_sheets gs
    JOIN users u ON u.id = gs.user_id
    WHERE $conditions
    ORDER BY gs.status ASC, gs.updated_at DESC
");
$sheetsStmt->execute($params);
$sheets = $sheetsStmt->fetchAll();
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="flex justify-between items-center mb-3" style="flex-wrap:wrap;gap:16px;">
    <div>
        <h1 class="page-title">Team Goals Review</h1>
        <p class="page-subtitle">Review and approve team goal submissions</p>
    </div>
    <select onchange="location.href='team_goals.php?user='+this.value" class="form-input" style="width:auto;min-width:180px;">
        <option value="0">All Team Members</option>
        <?php foreach ($teamMembers as $m): ?>
        <option value="<?= $m['id'] ?>" <?= $filterUser == $m['id'] ? 'selected' : '' ?>><?= escape($m['name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<?php if (!empty($sheets)): ?>
<div style="display:flex;flex-direction:column;gap:16px;">
<?php foreach ($sheets as $sheet): ?>
<div class="card" style="overflow:hidden;">
    <div class="card-body" style="border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
        <div class="flex items-center gap-3">
            <div class="user-avatar"><?= strtoupper(substr($sheet['user_name'], 0, 1)) ?></div>
            <div>
                <div class="font-semibold" style="color:var(--text);"><?= escape($sheet['user_name']) ?></div>
                <div style="font-size:12px;color:var(--text-tertiary);"><?= escape($sheet['user_email']) ?></div>
            </div>
        </div>
        <span class="status-badge status-<?= $sheet['status'] ?>"><?= $STATUS_LABELS[$sheet['status']] ?? $sheet['status'] ?></span>
    </div>
    <div class="card-body">
        <?php
        $goalsStmt = $pdo->prepare("SELECT * FROM goals WHERE goal_sheet_id = ? ORDER BY id ASC");
        $goalsStmt->execute([$sheet['id']]);
        $goals = $goalsStmt->fetchAll();
        ?>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Thrust Area</th><th>Goal</th><th>UoM</th><th>Target</th><th>Weight</th>
                        <?php if (in_array($sheet['status'], ['submitted', 'rework'])): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($goals as $goal): ?>
                    <tr>
                        <td style="font-size:13px;"><?= escape($goal['thrust_area']) ?></td>
                        <td>
                            <div class="font-semibold" style="font-size:13px;"><?= escape($goal['title']) ?></div>
                            <?php if ($goal['description']): ?><div style="font-size:12px;color:var(--text-tertiary);"><?= escape($goal['description']) ?></div><?php endif; ?>
                        </td>
                        <td style="font-size:13px;"><?= $UOM_LABELS[$goal['uom']] ?? $goal['uom'] ?></td>
                        <td class="font-semibold" style="font-size:13px;"><?= escape($goal['planned_target']) ?></td>
                        <td style="font-size:13px;"><?= $goal['weightage'] ?>%</td>
                        <?php if (in_array($sheet['status'], ['submitted', 'rework'])): ?>
                        <td><button onclick="editGoalInline(<?= $goal['id'] ?>)" class="link" style="font-size:12px;">Edit</button></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (in_array($sheet['status'], ['submitted', 'rework'])): ?>
        <div class="flex gap-2" style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
            <button onclick="approveSheet(<?= $sheet['id'] ?>)" class="btn btn-success btn-sm">Approve</button>
            <button onclick="reworkSheet(<?= $sheet['id'] ?>)" class="btn btn-outline btn-sm" style="color:var(--warning);border-color:var(--warning);">Send for Rework</button>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php else: ?>
<div class="card">
    <div class="empty-state">
        <svg width="64" height="64" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <h3>No submissions to review</h3>
        <p>Goal sheets will appear here when team members submit them</p>
    </div>
</div>
<?php endif; ?>

<!-- Edit Modal -->
<div id="editModal" class="modal-backdrop">
    <div class="modal-content" style="padding:32px;">
        <h3 style="font-size:18px;font-weight:700;color:var(--text);margin-bottom:24px;">Edit Goal</h3>
        <div style="display:flex;flex-direction:column;gap:16px;">
            <div><label class="form-label">Target</label><input type="text" id="editTarget" class="form-input"></div>
            <div><label class="form-label">Weightage (%)</label><input type="number" id="editWeight" min="10" max="100" class="form-input"></div>
        </div>
        <div class="flex" style="margin-top:24px;gap:12px;justify-content:flex-end;">
            <button onclick="closeEditModal()" class="btn btn-outline">Cancel</button>
            <button onclick="saveInlineEdit()" class="btn btn-primary">Save Changes</button>
        </div>
    </div>
</div>

<script>
const basePath = '<?= BASE_PATH ?>';
const csrfToken = '<?= csrfToken() ?>';
let editingGoalId = null;

function editGoalInline(id) {
    editingGoalId = id;
    const row = document.querySelector(`button[onclick="editGoalInline(${id})"]`).closest('tr');
    document.getElementById('editTarget').value = row.querySelector('td:nth-child(4)').textContent.trim();
    document.getElementById('editWeight').value = row.querySelector('td:nth-child(5)').textContent.replace('%', '');
    document.getElementById('editModal').classList.add('active');
}

function closeEditModal() { document.getElementById('editModal').classList.remove('active'); editingGoalId = null; }

async function saveInlineEdit() {
    const res = await fetch(basePath + '/backend/api/approvals.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({csrf_token: csrfToken, action: 'edit_goal', goal_id: editingGoalId, planned_target: document.getElementById('editTarget').value, weightage: document.getElementById('editWeight').value}) });
    const result = await res.json();
    if (result.success) { showToast('Goal updated'); closeEditModal(); location.reload(); } else { showToast(result.error || 'Error', 'error'); }
}

async function approveSheet(sheetId) {
    if (!confirm('Approve this goal sheet? Goals will be locked.')) return;
    const res = await fetch(basePath + '/backend/api/approvals.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({csrf_token: csrfToken, action: 'approve', sheet_id: sheetId}) });
    const result = await res.json();
    if (result.success) { showToast('Goal sheet approved'); location.reload(); } else { showToast(result.error || 'Error', 'error'); }
}

async function reworkSheet(sheetId) {
    if (!confirm('Send this goal sheet back for rework?')) return;
    const res = await fetch(basePath + '/backend/api/approvals.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({csrf_token: csrfToken, action: 'rework', sheet_id: sheetId}) });
    const result = await res.json();
    if (result.success) { showToast('Sent for rework'); location.reload(); } else { showToast(result.error || 'Error', 'error'); }
}
</script>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
