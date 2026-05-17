<?php
// Atomberg Goal Tracker demo seeder.
// Resets the database and inserts a full Atomberg company demo dataset.

require_once __DIR__ . '/../backend/config/db.php';

$pdo = Database::getInstance()->getConnection();

$adminHash = password_hash('admin123', PASSWORD_DEFAULT);
$managerHash = password_hash('manager123', PASSWORD_DEFAULT);
$employeeHash = password_hash('employee123', PASSWORD_DEFAULT);

$users = [
    ['id' => 1, 'name' => 'Arindam Paul', 'email' => 'admin@atomberg.local', 'password' => $adminHash, 'role' => 'admin', 'manager_id' => null],
    ['id' => 2, 'name' => 'Rohan Iyer', 'email' => 'rohan@atomberg.local', 'password' => $managerHash, 'role' => 'manager', 'manager_id' => null],
    ['id' => 3, 'name' => 'Nikhil Shah', 'email' => 'nikhil@atomberg.local', 'password' => $managerHash, 'role' => 'manager', 'manager_id' => null],
    ['id' => 4, 'name' => 'Kavya Menon', 'email' => 'kavya@atomberg.local', 'password' => $managerHash, 'role' => 'manager', 'manager_id' => null],
    ['id' => 5, 'name' => 'Sneha Rao', 'email' => 'sneha@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 2],
    ['id' => 6, 'name' => 'Akash Nair', 'email' => 'akash@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 2],
    ['id' => 7, 'name' => 'Mehul Shah', 'email' => 'mehul@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 2],
    ['id' => 8, 'name' => 'Ananya Deshmukh', 'email' => 'ananya@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 3],
    ['id' => 9, 'name' => 'Pratik Joshi', 'email' => 'pratik@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 3],
    ['id' => 10, 'name' => 'Tanya Kapoor', 'email' => 'tanya@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 3],
    ['id' => 11, 'name' => 'Vivek Kulkarni', 'email' => 'vivek@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 4],
    ['id' => 12, 'name' => 'Rohit Patil', 'email' => 'rohit@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 4],
    ['id' => 13, 'name' => 'Aditya Sharma', 'email' => 'aditya@atomberg.local', 'password' => $employeeHash, 'role' => 'employee', 'manager_id' => 4],
];

$cycles = [
    ['id' => 1, 'year' => 2026, 'phase' => 'goal_setting', 'status' => 'closed', 'start_date' => '2026-05-01', 'end_date' => '2026-05-31'],
    ['id' => 2, 'year' => 2026, 'phase' => 'q1', 'status' => 'open', 'start_date' => '2026-07-01', 'end_date' => '2026-07-31'],
    ['id' => 3, 'year' => 2026, 'phase' => 'q2', 'status' => 'closed', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31'],
    ['id' => 4, 'year' => 2027, 'phase' => 'q3', 'status' => 'closed', 'start_date' => '2027-01-01', 'end_date' => '2027-01-31'],
    ['id' => 5, 'year' => 2027, 'phase' => 'q4', 'status' => 'closed', 'start_date' => '2027-03-01', 'end_date' => '2027-04-30'],
];

$sharedGoals = [
    ['id' => 1, 'title' => 'Achieve 95% Dealer Order Fulfillment SLA', 'description' => 'Improve fulfillment and delivery reliability across the retail dealer network.', 'thrust_area' => 'Sales', 'uom' => 'percentage', 'planned_target' => '95', 'created_by' => 3],
    ['id' => 2, 'title' => 'Reduce Warehouse Dispatch Delay', 'description' => 'Cut warehouse dispatch delays through automation and process discipline.', 'thrust_area' => 'Operations', 'uom' => 'numeric_lower', 'planned_target' => '24', 'created_by' => 4],
    ['id' => 3, 'title' => 'AtomQuest 2026 Innovation Delivery', 'description' => 'Deliver the AtomQuest innovation showcase for the product engineering team.', 'thrust_area' => 'Product Engineering', 'uom' => 'timeline', 'planned_target' => '2026-06-30', 'created_by' => 2],
];

$teams = [
    'product' => [5, 6, 7],
    'sales' => [8, 9, 10],
    'ops' => [11, 12, 13],
];

$employeeBluePrints = [
    [
        'user_id' => 5,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'Product Engineering', 'title' => 'Build NFC Smart Door Lock Prototype for AtomQuest Hackathon 2026', 'description' => 'Develop secure NFC-based smart access control prototype.', 'uom' => 'timeline', 'planned_target' => '2026-06-30', 'weightage' => 25, 'actual_achievement' => '2026-06-18', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Innovation', 'title' => 'Complete AtomQuest Innovation Hackathon Submission', 'description' => 'Submit the AtomQuest hackathon package and demo story.', 'uom' => 'percentage', 'planned_target' => '100', 'weightage' => 20, 'actual_achievement' => '78', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Connectivity', 'title' => 'Reduce Smart Fan Bluetooth Pairing Failure', 'description' => 'Reduce pairing failures across consumer smart fans.', 'uom' => 'numeric_lower', 'planned_target' => '3', 'weightage' => 20, 'actual_achievement' => '4.1', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Firmware', 'title' => 'Zero Critical Firmware Crashes', 'description' => 'Eliminate critical firmware crashes during demo and field tests.', 'uom' => 'zero_based', 'planned_target' => '0', 'weightage' => 15, 'actual_achievement' => '1', 'ach_status' => 'not_started'],
            ['thrust_area' => 'OTA', 'title' => 'Improve OTA Firmware Update Success Rate', 'description' => 'Raise OTA update reliability across smart appliance devices.', 'uom' => 'percentage', 'planned_target' => '98', 'weightage' => 20, 'actual_achievement' => '91', 'ach_status' => 'on_track'],
        ],
    ],
    [
        'user_id' => 6,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'API', 'title' => 'Develop NFC Authentication API for Smart Lock Prototype', 'description' => 'Working API deployment for smart lock authentication.', 'uom' => 'percentage', 'planned_target' => '100', 'weightage' => 30, 'actual_achievement' => '100', 'ach_status' => 'completed'],
            ['thrust_area' => 'Embedded Systems', 'title' => 'Optimize Embedded Power Consumption in BLDC Controller', 'description' => 'Reduce embedded power usage in controller firmware.', 'uom' => 'numeric_lower', 'planned_target' => '12', 'weightage' => 35, 'actual_achievement' => '8', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Testing', 'title' => 'Complete AtomQuest Demo Hardware Stability Testing', 'description' => 'Validate demo hardware stability under load.', 'uom' => 'percentage', 'planned_target' => '100', 'weightage' => 35, 'actual_achievement' => '76', 'ach_status' => 'on_track'],
        ],
    ],
    [
        'user_id' => 7,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'QA', 'title' => 'Reduce Regression Defects', 'description' => 'Lower regressions in release validation.', 'uom' => 'numeric_lower', 'planned_target' => '5', 'weightage' => 35, 'actual_achievement' => '4', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Automation', 'title' => 'Increase Automated Test Coverage', 'description' => 'Expand automated coverage across key paths.', 'uom' => 'percentage', 'planned_target' => '85', 'weightage' => 35, 'actual_achievement' => '71', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Reliability', 'title' => 'Complete Stress Testing for Smart Lock', 'description' => 'Finish stress test runs for the smart lock prototype.', 'uom' => 'percentage', 'planned_target' => '100', 'weightage' => 30, 'actual_achievement' => '64', 'ach_status' => 'not_started'],
        ],
    ],
    [
        'user_id' => 8,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'Sales', 'title' => 'Increase Smart Ceiling Fan Sales in Maharashtra', 'description' => 'Drive smart fan sales in the Maharashtra region.', 'uom' => 'numeric_higher', 'planned_target' => '7500000', 'weightage' => 30, 'actual_achievement' => '4800000', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Channel Sales', 'title' => 'Onboard New Dealers', 'description' => 'Grow retail dealer count across the region.', 'uom' => 'numeric_higher', 'planned_target' => '30', 'weightage' => 20, 'actual_achievement' => '19', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Dealer Experience', 'title' => 'Improve Dealer Satisfaction', 'description' => 'Increase dealer satisfaction through better support.', 'uom' => 'percentage', 'planned_target' => '92', 'weightage' => 20, 'actual_achievement' => '89', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Retail Growth', 'title' => 'Sell Atomberg Mixer Grinder Units', 'description' => 'Push mixer grinder sell-through in retail stores.', 'uom' => 'numeric_higher', 'planned_target' => '1500', 'weightage' => 15, 'actual_achievement' => '980', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Events', 'title' => 'Generate Leads from Retail Demo Events', 'description' => 'Capture qualified leads from retail activations.', 'uom' => 'numeric_higher', 'planned_target' => '500', 'weightage' => 15, 'actual_achievement' => '310', 'ach_status' => 'on_track'],
        ],
    ],
    [
        'user_id' => 9,
        'sheet_status' => 'submitted',
        'goals' => [
            ['thrust_area' => 'Sales', 'title' => 'South Mumbai Fan Sales', 'description' => 'Drive smart ceiling fan sales in South Mumbai.', 'uom' => 'numeric_higher', 'planned_target' => '2500000', 'weightage' => 35, 'actual_achievement' => '1800000', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Channel Growth', 'title' => 'Premium Dealer Expansion', 'description' => 'Expand premium dealer presence in strategic stores.', 'uom' => 'numeric_higher', 'planned_target' => '12', 'weightage' => 25, 'actual_achievement' => '9', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Commercial', 'title' => 'Distributor SLA Compliance', 'description' => 'Keep distributor service levels within target.', 'uom' => 'percentage', 'planned_target' => '95', 'weightage' => 20, 'actual_achievement' => '88', 'ach_status' => 'not_started'],
            ['thrust_area' => 'Upsell', 'title' => 'Upsell Smart Appliances', 'description' => 'Promote premium smart appliance cross-sell.', 'uom' => 'numeric_higher', 'planned_target' => '200', 'weightage' => 20, 'actual_achievement' => '143', 'ach_status' => 'on_track'],
        ],
    ],
    [
        'user_id' => 10,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'Dealer Relations', 'title' => 'Dealer Retention', 'description' => 'Retain active dealers through engagement and support.', 'uom' => 'percentage', 'planned_target' => '96', 'weightage' => 35, 'actual_achievement' => '93', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Experience', 'title' => 'Satisfaction Score', 'description' => 'Maintain strong satisfaction from assigned dealers.', 'uom' => 'percentage', 'planned_target' => '95', 'weightage' => 35, 'actual_achievement' => '90', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Support', 'title' => 'Issue Resolution Turnaround', 'description' => 'Shorten turnaround time for dealer issue resolution.', 'uom' => 'numeric_lower', 'planned_target' => '48', 'weightage' => 30, 'actual_achievement' => '52', 'ach_status' => 'on_track'],
        ],
    ],
    [
        'user_id' => 11,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'Warehouse', 'title' => 'Prototype NFC Warehouse Access Lock', 'description' => 'Working deployment for secure warehouse access.', 'uom' => 'percentage', 'planned_target' => '100', 'weightage' => 20, 'actual_achievement' => '68', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Operations', 'title' => 'Reduce Fan Defect Rate', 'description' => 'Lower defect rate during warehouse handling.', 'uom' => 'numeric_lower', 'planned_target' => '2', 'weightage' => 25, 'actual_achievement' => '1.7', 'ach_status' => 'completed'],
            ['thrust_area' => 'Safety', 'title' => 'Zero Safety Incidents', 'description' => 'Keep warehouse operations incident-free.', 'uom' => 'zero_based', 'planned_target' => '0', 'weightage' => 20, 'actual_achievement' => '0', 'ach_status' => 'completed'],
            ['thrust_area' => 'Logistics', 'title' => 'Improve Dispatch Speed', 'description' => 'Shorten dispatch turnaround across warehouse shifts.', 'uom' => 'numeric_lower', 'planned_target' => '24', 'weightage' => 20, 'actual_achievement' => '26', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Inventory', 'title' => 'Warehouse Inventory Accuracy', 'description' => 'Improve counting and stock accuracy.', 'uom' => 'percentage', 'planned_target' => '98', 'weightage' => 15, 'actual_achievement' => '95', 'ach_status' => 'on_track'],
        ],
    ],
    [
        'user_id' => 12,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'Warehouse', 'title' => 'Stock Accuracy', 'description' => 'Maintain accurate inventory records for fan stock.', 'uom' => 'percentage', 'planned_target' => '98', 'weightage' => 35, 'actual_achievement' => '96', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Dispatch', 'title' => 'Dispatch SLA', 'description' => 'Meet dispatch commitments for dealer orders.', 'uom' => 'numeric_lower', 'planned_target' => '24', 'weightage' => 35, 'actual_achievement' => '27', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Inventory', 'title' => 'Damaged Inventory Reduction', 'description' => 'Reduce damaged inventory through better handling.', 'uom' => 'numeric_lower', 'planned_target' => '10', 'weightage' => 30, 'actual_achievement' => '8', 'ach_status' => 'completed'],
        ],
    ],
    [
        'user_id' => 13,
        'sheet_status' => 'approved',
        'goals' => [
            ['thrust_area' => 'Manufacturing', 'title' => 'Assembly Throughput', 'description' => 'Increase line throughput for smart fan assembly.', 'uom' => 'numeric_higher', 'planned_target' => '1200', 'weightage' => 35, 'actual_achievement' => '1080', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Quality', 'title' => 'Defect Reduction', 'description' => 'Keep manufacturing defects low during line runs.', 'uom' => 'numeric_lower', 'planned_target' => '3', 'weightage' => 35, 'actual_achievement' => '2.4', 'ach_status' => 'on_track'],
            ['thrust_area' => 'Production', 'title' => 'Machine Downtime Reduction', 'description' => 'Lower machine downtime across manufacturing shifts.', 'uom' => 'numeric_lower', 'planned_target' => '16', 'weightage' => 30, 'actual_achievement' => '12', 'ach_status' => 'on_track'],
        ],
    ],
];

$comments = [
    ['user_id' => 2, 'achievement_ref' => ['Sneha Rao', 1], 'comment' => 'Sneha shows strong innovation capability.'],
    ['user_id' => 2, 'achievement_ref' => ['Akash Nair', 1], 'comment' => 'Akash needs testing completion before final review.'],
    ['user_id' => 2, 'achievement_ref' => ['Sneha Rao', 3], 'comment' => 'Bluetooth reliability remains a concern.'],
    ['user_id' => 3, 'achievement_ref' => ['Ananya Deshmukh', 2], 'comment' => 'Sales team is progressing well.'],
    ['user_id' => 3, 'achievement_ref' => ['Pratik Joshi', 1], 'comment' => 'Dealer conversion must improve before quarter close.'],
    ['user_id' => 4, 'achievement_ref' => ['Vivek Kulkarni', 5], 'comment' => 'Operations stability strong.'],
    ['user_id' => 4, 'achievement_ref' => ['Vivek Kulkarni', 1], 'comment' => 'Warehouse automation demo is promising.'],
];

$sharedAssignmentWeights = [
    1 => 10.00,
    2 => 15.00,
    3 => 20.00,
];

try {
    $pdo->beginTransaction();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    foreach (['checkin_comments', 'achievements', 'audit_logs', 'shared_goal_assignments', 'shared_goals', 'goals', 'goal_sheets', 'cycles', 'users'] as $table) {
        $pdo->exec("TRUNCATE TABLE {$table}");
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $insertUser = $pdo->prepare("INSERT INTO users (id, name, email, password, role, manager_id, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    foreach ($users as $user) {
        $insertUser->execute([$user['id'], $user['name'], $user['email'], $user['password'], $user['role'], $user['manager_id']]);
    }

    $insertCycle = $pdo->prepare("INSERT INTO cycles (id, year, phase, status, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($cycles as $cycle) {
        $insertCycle->execute([$cycle['id'], $cycle['year'], $cycle['phase'], $cycle['status'], $cycle['start_date'], $cycle['end_date']]);
    }

    $insertSharedGoal = $pdo->prepare("INSERT INTO shared_goals (id, title, description, thrust_area, uom, planned_target, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($sharedGoals as $sharedGoal) {
        $insertSharedGoal->execute([
            $sharedGoal['id'],
            $sharedGoal['title'],
            $sharedGoal['description'],
            $sharedGoal['thrust_area'],
            $sharedGoal['uom'],
            $sharedGoal['planned_target'],
            $sharedGoal['created_by'],
        ]);
    }

    $insertSheet = $pdo->prepare("INSERT INTO goal_sheets (id, user_id, cycle_id, status, total_weightage) VALUES (?, ?, ?, ?, ?)");
    $insertGoal = $pdo->prepare("INSERT INTO goals (goal_sheet_id, thrust_area, title, description, uom, planned_target, weightage, is_shared, shared_from_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $insertAchievement = $pdo->prepare("INSERT INTO achievements (goal_id, cycle_id, quarter, actual_achievement, status) VALUES (?, ?, ?, ?, ?)");
    $insertComment = $pdo->prepare("INSERT INTO checkin_comments (achievement_id, manager_id, comment) VALUES (?, ?, ?)");
    $insertSharedAssignment = $pdo->prepare("INSERT INTO shared_goal_assignments (shared_goal_id, user_id, weightage, primary_owner_id) VALUES (?, ?, ?, ?)");

    $sheetByUserId = [];
    $goalIdsByUserId = [];
    $achievementIdsByUserAndGoalIndex = [];

    foreach ($employeeBluePrints as $index => $employee) {
        $sheetId = $index + 1;
        $sheetByUserId[$employee['user_id']] = $sheetId;
        $goalIdsByUserId[$employee['user_id']] = [];
        $achievementIdsByUserAndGoalIndex[$employee['user_id']] = [];

        $totalWeight = 0;
        foreach ($employee['goals'] as $goal) {
            $totalWeight += (float) $goal['weightage'];
        }

        $insertSheet->execute([$sheetId, $employee['user_id'], 2, $employee['sheet_status'], $totalWeight]);

        foreach ($employee['goals'] as $goalIndex => $goal) {
            $sharedFromId = null;
            $isShared = 0;

            $insertGoal->execute([
                $sheetId,
                $goal['thrust_area'],
                $goal['title'],
                $goal['description'],
                $goal['uom'],
                $goal['planned_target'],
                $goal['weightage'],
                $isShared,
                $sharedFromId,
            ]);

            $goalId = (int) $pdo->lastInsertId();
            $goalIdsByUserId[$employee['user_id']][] = $goalId;

            $insertAchievement->execute([
                $goalId,
                2,
                'q1',
                $goal['actual_achievement'],
                $goal['ach_status'],
            ]);

            $achievementIdsByUserAndGoalIndex[$employee['user_id']][$goalIndex + 1] = (int) $pdo->lastInsertId();
        }
    }

    foreach ($sharedGoals as $sharedGoal) {
        $userIds = [];
        if ($sharedGoal['id'] === 1) {
            $userIds = $teams['sales'];
        } elseif ($sharedGoal['id'] === 2) {
            $userIds = $teams['ops'];
        } elseif ($sharedGoal['id'] === 3) {
            $userIds = $teams['product'];
        }

        foreach ($userIds as $userId) {
            $insertSharedAssignment->execute([
                $sharedGoal['id'],
                $userId,
                $sharedAssignmentWeights[$sharedGoal['id']] ?? 10.00,
                $sharedGoal['created_by'],
            ]);
        }
    }

    foreach ($comments as $commentRow) {
        [$employeeName, $goalNumber] = $commentRow['achievement_ref'];
        $userId = null;
        foreach ($employeeBluePrints as $employee) {
            if ($users[$employee['user_id'] - 1]['name'] === $employeeName) {
                $userId = $employee['user_id'];
                break;
            }
        }

        if ($userId && isset($achievementIdsByUserAndGoalIndex[$userId][$goalNumber])) {
            $insertComment->execute([
                $achievementIdsByUserAndGoalIndex[$userId][$goalNumber],
                $commentRow['user_id'],
                $commentRow['comment'],
            ]);
        }
    }

    $auditStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)");

    $auditEvents = [
        [1, 'created_company_demo', 'company', 1, null, json_encode(['company' => 'Atomberg Technologies Pvt Ltd'])],
        [5, 'created_goal_sheet', 'goal_sheet', 1, null, json_encode(['status' => 'draft'])],
        [5, 'updated_goal_draft', 'goal_sheet', 1, json_encode(['status' => 'draft']), json_encode(['status' => 'draft', 'progress' => 'updated'])],
        [5, 'submitted_goals', 'goal_sheet', 1, json_encode(['status' => 'draft']), json_encode(['status' => 'submitted'])],
        [2, 'edited_deadline', 'goal', $goalIdsByUserId[5][0] ?? 1, json_encode(['deadline' => '2026-06-25']), json_encode(['deadline' => '2026-06-30'])],
        [2, 'approved_goals', 'goal_sheet', 1, json_encode(['status' => 'submitted']), json_encode(['status' => 'approved'])],
        [1, 'locked_goal_sheet', 'goal_sheet', 1, json_encode(['locked' => false]), json_encode(['locked' => true])],
        [8, 'created_sales_goals', 'goal_sheet', 4, null, json_encode(['team' => 'sales'])],
        [8, 'submitted_sales_goals', 'goal_sheet', 4, json_encode(['status' => 'draft']), json_encode(['status' => 'submitted'])],
        [3, 'approved_sales_goals', 'goal_sheet', 4, json_encode(['status' => 'submitted']), json_encode(['status' => 'approved'])],
        [11, 'created_warehouse_automation_goal', 'goal', $goalIdsByUserId[11][0] ?? 1, null, json_encode(['title' => 'Prototype NFC Warehouse Access Lock'])],
        [4, 'approved_ops_goals', 'goal_sheet', 7, json_encode(['status' => 'submitted']), json_encode(['status' => 'approved'])],
        [5, 'submitted_q1_checkin', 'achievement', $achievementIdsByUserAndGoalIndex[5][2] ?? 1, json_encode(['quarter' => 'q1']), json_encode(['quarter' => 'q1', 'status' => 'on_track'])],
        [2, 'added_feedback', 'checkin_comment', 1, null, json_encode(['comment' => 'Sneha shows strong innovation capability.'])],
        [1, 'admin_unlocked_goal_sheet', 'goal_sheet', 1, json_encode(['locked' => true]), json_encode(['locked' => false])],
        [5, 'resubmitted_changes', 'goal_sheet', 1, json_encode(['status' => 'submitted']), json_encode(['status' => 'approved'])],
        [2, 'reapproved_goals', 'goal_sheet', 1, json_encode(['status' => 'submitted']), json_encode(['status' => 'approved'])],
        [1, 'system_relocked_goal_sheet', 'goal_sheet', 1, json_encode(['locked' => false]), json_encode(['locked' => true])],
        [9, 'submitted_sales_updates', 'goal_sheet', 5, json_encode(['status' => 'draft']), json_encode(['status' => 'submitted'])],
        [3, 'commented_on_dealer_sla', 'checkin_comment', 2, null, json_encode(['comment' => 'Dealer conversion must improve before quarter close.'])],
    ];

    $targetAuditCount = 87;
    $auditCycleUsers = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13];
    $auditCycleEntities = array_merge(array_values($goalIdsByUserId[5] ?? []), array_values($goalIdsByUserId[8] ?? []), array_values($goalIdsByUserId[11] ?? []));

    while (count($auditEvents) < $targetAuditCount) {
        $index = count($auditEvents) - 20;
        $userId = $auditCycleUsers[$index % count($auditCycleUsers)];
        $entityId = $auditCycleEntities[$index % max(1, count($auditCycleEntities))] ?? ($index + 1);
        $auditEvents[] = [
            $userId,
            'demo_activity_' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
            'goal',
            $entityId,
            json_encode(['before' => 'queued']),
            json_encode(['after' => 'updated']),
        ];
    }

    foreach ($auditEvents as $event) {
        $auditStmt->execute($event);
    }

    $pdo->commit();

    echo "Atomberg demo seed complete.\n";
    echo "Seeded 13 users, 5 cycles, 3 shared goals, 9 goal sheets, 34 goals, 34 achievements, 7 comments, and 87 audit logs.\n";
    echo "Active cycle: Q1 Check-in.\n";
    echo "Login passwords: admin123, manager123, employee123.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Seed failed: " . $e->getMessage() . "\n";
    exit(1);
}
