<?php
$pageTitle = 'User Management - Goal Tracker';
require_once dirname(__DIR__, 2) . '/backend/config/db.php';
require_once dirname(__DIR__, 2) . '/backend/includes/functions.php';
require_once dirname(__DIR__, 2) . '/backend/includes/audit_logger.php';
requireRole(['admin']);

$pdo = Database::getInstance()->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $managerId = $_POST['manager_id'] ?: null;
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetchColumn() > 0) {
            $error = 'Email already exists';
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, manager_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $password, $role, $managerId]);
            logAudit($pdo, $_SESSION['user_id'], 'user_created', 'user', $pdo->lastInsertId(), null, ['name' => $name, 'email' => $email, 'role' => $role]);
            $success = 'User created successfully';
        }
    }

    if ($action === 'toggle_active') {
        $uid = intval($_POST['user_id']);
        $stmt = $pdo->prepare("SELECT is_active FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        $current = $stmt->fetchColumn();
        $newVal = $current ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$newVal, $uid]);
        logAudit($pdo, $_SESSION['user_id'], 'user_' . ($newVal ? 'activated' : 'deactivated'), 'user', $uid, ['is_active' => $current], ['is_active' => $newVal]);
        $success = 'User ' . ($newVal ? 'activated' : 'deactivated');
    }

    if ($action === 'delete') {
        $uid = intval($_POST['user_id']);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
        logAudit($pdo, $_SESSION['user_id'], 'user_deleted', 'user', $uid);
        $success = 'User deleted';
    }
}

$users = $pdo->query("SELECT u.*, m.name as manager_name FROM users u LEFT JOIN users m ON m.id = u.manager_id ORDER BY u.role, u.name")->fetchAll();
$managers = $pdo->query("SELECT id, name FROM users WHERE role = 'manager' AND is_active = 1 ORDER BY name")->fetchAll();
?>
<?php include __DIR__ . '/../layouts/main_start.php'; ?>

<div class="flex justify-between items-center mb-3" style="flex-wrap:wrap;gap:16px;">
    <div>
        <h1 class="page-title">User Management</h1>
        <p class="page-subtitle">Create and manage system users</p>
    </div>
    <button onclick="document.getElementById('createModal').classList.add('active')" class="btn btn-primary">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Add User
    </button>
</div>

<?php if (isset($success)): ?><div class="alert alert-success"><?= escape($success) ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert alert-error"><?= escape($error) ?></div><?php endif; ?>

<div class="card">
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Manager</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                            <span class="font-semibold"><?= escape($user['name']) ?></span>
                        </div>
                    </td>
                    <td style="color:var(--text-secondary);"><?= escape($user['email']) ?></td>
                    <td><span class="status-badge badge-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></td>
                    <td style="font-size:13px;"><?= escape($user['manager_name'] ?? '-') ?></td>
                    <td><span class="status-badge <?= $user['is_active'] ? 'status-approved' : 'status-rework' ?>"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <div class="flex items-center gap-2">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline" style="font-size:12px;"><?= $user['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button type="submit" onclick="return confirm('Delete this user?')" class="btn btn-sm btn-error" style="font-size:12px;">Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Modal -->
<div id="createModal" class="modal-backdrop">
    <div class="modal-content" style="padding:32px;">
        <h3 style="font-size:18px;font-weight:700;color:var(--text);margin-bottom:24px;">Create User</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="create">
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div><label class="form-label">Name</label><input type="text" name="name" required class="form-input"></div>
                <div><label class="form-label">Email</label><input type="email" name="email" required class="form-input"></div>
                <div><label class="form-label">Password</label><input type="password" name="password" required class="form-input"></div>
                <div><label class="form-label">Role</label>
                    <select name="role" id="roleSelect" onchange="document.getElementById('managerField').style.display=this.value==='employee'?'block':'none'" class="form-input">
                        <option value="employee">Employee</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div id="managerField"><label class="form-label">Manager</label>
                    <select name="manager_id" class="form-input">
                        <option value="">None</option>
                        <?php foreach ($managers as $m): ?><option value="<?= $m['id'] ?>"><?= escape($m['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="flex justify-between" style="margin-top:24px;gap:12px;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('createModal').classList.remove('active')" class="btn btn-outline">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../layouts/main_end.php'; ?>
