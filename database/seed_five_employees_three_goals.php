<?php
// Demo seeder: reset goal tracker demo data while keeping existing users intact.
// Run from browser or CLI after configuring the database connection.

require_once __DIR__ . '/../backend/config/db.php';

$pdo = Database::getInstance()->getConnection();

$adminUser = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetch();
$managerUser = $pdo->query("SELECT id FROM users WHERE role = 'manager' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetch();
$employeeStmt = $pdo->query("SELECT id, name, email FROM users WHERE role = 'employee' AND is_active = 1 ORDER BY id ASC LIMIT 5");
$employees = $employeeStmt->fetchAll();

if (!$adminUser || !$managerUser || count($employees) < 5) {
    echo "Seed failed: need 1 active admin, 1 active manager, and at least 5 active employees already in users table.\n";
    exit(1);
}

$adminId = (int) $adminUser['id'];
$managerId = (int) $managerUser['id'];

$employeeGoals = [
    [
        ['thrust_area' => 'Operations', 'title' => 'Improve SLA Compliance', 'description' => 'Keep support response times within target', 'uom' => 'percentage', 'planned_target' => '95', 'weightage' => 40],
        ['thrust_area' => 'Customer Success', 'title' => 'Reduce Complaints', 'description' => 'Lower complaint volume through faster resolution', 'uom' => 'numeric_lower', 'planned_target' => '20', 'weightage' => 30],
        ['thrust_area' => 'Quality', 'title' => 'Zero Critical Bugs', 'description' => 'Keep critical production defects at zero', 'uom' => 'zero_based', 'planned_target' => '0', 'weightage' => 30],
    ],
    [
        ['thrust_area' => 'Sales', 'title' => 'Grow New Accounts', 'description' => 'Increase monthly new account wins', 'uom' => 'numeric_higher', 'planned_target' => '12', 'weightage' => 40],
        ['thrust_area' => 'Marketing', 'title' => 'Publish Blog Content', 'description' => 'Share product and industry articles', 'uom' => 'numeric_higher', 'planned_target' => '8', 'weightage' => 30],
        ['thrust_area' => 'Training', 'title' => 'Complete Skill Training', 'description' => 'Finish required training modules', 'uom' => 'zero_based', 'planned_target' => '1', 'weightage' => 30],
    ],
    [
        ['thrust_area' => 'Engineering', 'title' => 'Release Feature Improvements', 'description' => 'Ship planned product upgrades', 'uom' => 'timeline', 'planned_target' => '2026-06-30', 'weightage' => 40],
        ['thrust_area' => 'Support', 'title' => 'Close Tickets Faster', 'description' => 'Reduce average ticket resolution time', 'uom' => 'numeric_lower', 'planned_target' => '24', 'weightage' => 30],
        ['thrust_area' => 'Planning', 'title' => 'Keep Sprint Delivery On Track', 'description' => 'Meet sprint commitment with high predictability', 'uom' => 'percentage', 'planned_target' => '90', 'weightage' => 30],
    ],
    [
        ['thrust_area' => 'Operations', 'title' => 'Maintain Uptime', 'description' => 'Protect service availability', 'uom' => 'percentage', 'planned_target' => '99.9', 'weightage' => 40],
        ['thrust_area' => 'People', 'title' => 'Run Team Check-ins', 'description' => 'Complete regular manager check-ins', 'uom' => 'numeric_higher', 'planned_target' => '12', 'weightage' => 30],
        ['thrust_area' => 'Process', 'title' => 'Document SOPs', 'description' => 'Write and update operational procedures', 'uom' => 'numeric_higher', 'planned_target' => '6', 'weightage' => 30],
    ],
    [
        ['thrust_area' => 'Learning', 'title' => 'Complete Certifications', 'description' => 'Finish agreed learning path', 'uom' => 'zero_based', 'planned_target' => '2', 'weightage' => 40],
        ['thrust_area' => 'Performance', 'title' => 'Hit Quarterly Targets', 'description' => 'Deliver expected quarterly output', 'uom' => 'percentage', 'planned_target' => '100', 'weightage' => 30],
        ['thrust_area' => 'Collaboration', 'title' => 'Lead Team Workshops', 'description' => 'Host knowledge-sharing sessions', 'uom' => 'numeric_higher', 'planned_target' => '4', 'weightage' => 30],
    ],
];

$demoProgress = [
    [
        ['quarter' => 'q1', 'actual' => '70', 'status' => 'on_track'],
        ['quarter' => 'q2', 'actual' => '92', 'status' => 'on_track'],
    ],
    [
        ['quarter' => 'q1', 'actual' => '6', 'status' => 'on_track'],
        ['quarter' => 'q2', 'actual' => '10', 'status' => 'completed'],
    ],
    [
        ['quarter' => 'q1', 'actual' => NULL, 'status' => 'not_started'],
        ['quarter' => 'q2', 'actual' => '2026-06-25', 'status' => 'on_track'],
    ],
];

try {
    $pdo->beginTransaction();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    foreach (['checkin_comments', 'achievements', 'audit_logs', 'goals', 'goal_sheets', 'shared_goal_assignments', 'shared_goals', 'cycles'] as $table) {
        $pdo->exec("TRUNCATE TABLE {$table}");
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $pdo->prepare("UPDATE users SET manager_id = ? WHERE role = 'employee' AND is_active = 1")->execute([$managerId]);

    $insertCycle = $pdo->prepare("INSERT INTO cycles (id, year, phase, status, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)");
    $cycles = [
        [1, 2026, 'goal_setting', 'closed', '2026-01-01', '2026-01-31'],
        [2, 2026, 'q1', 'closed', '2026-02-01', '2026-03-31'],
        [3, 2026, 'q2', 'open', '2026-04-01', '2026-06-30'],
        [4, 2026, 'q3', 'closed', '2026-07-01', '2026-09-30'],
        [5, 2026, 'q4', 'closed', '2026-10-01', '2026-12-31'],
    ];
    foreach ($cycles as $cycle) {
        $insertCycle->execute($cycle);
    }

    $insertSheet = $pdo->prepare("INSERT INTO goal_sheets (id, user_id, cycle_id, status, total_weightage) VALUES (?, ?, ?, ?, ?)");
    $insertGoal = $pdo->prepare(
        "INSERT INTO goals (goal_sheet_id, thrust_area, title, description, uom, planned_target, weightage, is_shared, shared_from_id) VALUES (?, ?, ?, ?, ?, ?, ?, 0, NULL)"
    );
    $insertAchievement = $pdo->prepare(
        "INSERT INTO achievements (goal_id, cycle_id, quarter, actual_achievement, status) VALUES (?, ?, ?, ?, ?)"
    );
    $insertComment = $pdo->prepare(
        "INSERT INTO checkin_comments (achievement_id, manager_id, comment) VALUES (?, ?, ?)"
    );

    $goalIdsByEmployee = [];
    $employeeIds = array_map(static fn ($employee) => (int) $employee['id'], $employees);

    foreach ($employeeIds as $index => $userId) {
        $sheetId = $index + 1;
        $insertSheet->execute([$sheetId, $userId, 3, 'approved', 100.00]);
        $goalIdsByEmployee[$userId] = [];

        foreach ($employeeGoals[$index] as $goal) {
            $insertGoal->execute([
                $sheetId,
                $goal['thrust_area'],
                $goal['title'],
                $goal['description'],
                $goal['uom'],
                $goal['planned_target'],
                $goal['weightage'],
            ]);

            $goalIdsByEmployee[$userId][] = (int) $pdo->lastInsertId();
        }
    }

    foreach ($goalIdsByEmployee as $index => $goalIds) {
        foreach ($goalIds as $goalOffset => $goalId) {
            $goalProgress = $demoProgress[$goalOffset] ?? $demoProgress[0];

            foreach ($goalProgress as $progressRow) {
                $insertAchievement->execute([
                    $goalId,
                    3,
                    $progressRow['quarter'],
                    $progressRow['actual'],
                    $progressRow['status'],
                ]);
            }
        }
    }

    // Add a few manager comments so the dashboard/review pages show recent activity.
    $commentTargets = [
        ['achievement_id' => 1, 'comment' => 'Great progress on the first goal. Keep the momentum.'],
        ['achievement_id' => 4, 'comment' => 'Nice improvement. You are on track for Q2.'],
        ['achievement_id' => 7, 'comment' => 'Please keep monitoring delivery closely.'],
        ['achievement_id' => 10, 'comment' => 'Solid quarter so far. Nice work.'],
        ['achievement_id' => 13, 'comment' => 'Good visibility on this goal. Continue updating weekly.'],
    ];

    foreach ($commentTargets as $target) {
        $insertComment->execute([$target['achievement_id'], $managerId, $target['comment']]);
    }

    $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([$adminId, 'demo_progress_seeded', 'seed', 1, null, json_encode(['employees' => 5, 'goals_per_employee' => 3])]);

    $pdo->commit();

    echo "Demo seed complete.\n";
    echo "Kept existing users and reset dependent demo data.\n";
    echo "Seeded 5 active employees with 3 goals each.\n";
    echo "Added demo achievements, manager comments, and audit activity.\n";
    echo "Current cycle set to 2026 Q2 (open).\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Seed failed: " . $e->getMessage() . "\n";
    exit(1);
}
