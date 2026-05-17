<?php
// Atomberg Enterprise demo seeder — larger dataset for a realistic demo.
// Run via CLI: & "c:\xampp\php\php.exe" "database/seed_atomberg_enterprise.php"

require_once __DIR__ . '/../backend/config/db.php';

$pdo = Database::getInstance()->getConnection();

// Passwords (demo)
$adminHash = password_hash('admin123', PASSWORD_DEFAULT);
$managerHash = password_hash('manager123', PASSWORD_DEFAULT);
$employeeHash = password_hash('employee123', PASSWORD_DEFAULT);

// Locations (represented in display name)
$locations = [
    'Mumbai HQ','Pune Plant','Bangalore Tech','Delhi Sales','Hyderabad Support'
];

// Users: 1 admin, 5 managers, 12 employees
$users = [
    // Admin
    ['name' => 'Arindam Paul (Mumbai HQ)', 'email' => 'admin@atomberg.local', 'role' => 'admin', 'password' => $adminHash, 'manager_id' => null],
    // Managers
    ['name' => 'Rohan Iyer (Bangalore Tech)', 'email' => 'rohan@atomberg.local', 'role' => 'manager', 'password' => $managerHash, 'manager_id' => null],
    ['name' => 'Nikhil Shah (Mumbai HQ)', 'email' => 'nikhil@atomberg.local', 'role' => 'manager', 'password' => $managerHash, 'manager_id' => null],
    ['name' => 'Kavya Menon (Pune Plant)', 'email' => 'kavya@atomberg.local', 'role' => 'manager', 'password' => $managerHash, 'manager_id' => null],
    ['name' => 'Sanjay Rao (Delhi Sales)', 'email' => 'sanjay@atomberg.local', 'role' => 'manager', 'password' => $managerHash, 'manager_id' => null],
    ['name' => 'Meera Kulkarni (Hyderabad Support)', 'email' => 'meera@atomberg.local', 'role' => 'manager', 'password' => $managerHash, 'manager_id' => null],
    // Employees (12)
    ['name' => 'Sneha Rao (Mumbai HQ)', 'email' => 'sneha@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 2],
    ['name' => 'Akash Nair (Bangalore Tech)', 'email' => 'akash@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 2],
    ['name' => 'Mehul Shah (Bangalore Tech)', 'email' => 'mehul@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 2],
    ['name' => 'Ananya Deshmukh (Mumbai HQ)', 'email' => 'ananya@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 3],
    ['name' => 'Pratik Joshi (Mumbai HQ)', 'email' => 'pratik@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 3],
    ['name' => 'Tanya Kapoor (Delhi Sales)', 'email' => 'tanya@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 4],
    ['name' => 'Vivek Kulkarni (Pune Plant)', 'email' => 'vivek@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 6],
    ['name' => 'Rohit Patil (Pune Plant)', 'email' => 'rohit@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 6],
    ['name' => 'Aditya Sharma (Pune Plant)', 'email' => 'aditya@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 6],
    ['name' => 'Kiran Verma (Hyderabad Support)', 'email' => 'kiran@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 6],
    ['name' => 'Rina Gupta (Hyderabad Support)', 'email' => 'rina@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 6],
    ['name' => 'Dev Patel (Delhi Sales)', 'email' => 'dev@atomberg.local', 'role' => 'employee', 'password' => $employeeHash, 'manager_id' => 4],
];

// Cycles as requested; mark Q1 as open (current active Q1 Check-in)
$cycles = [
    ['year' => 2026, 'phase' => 'goal_setting', 'status' => 'closed', 'start_date' => '2026-05-01', 'end_date' => '2026-05-31'],
    ['year' => 2026, 'phase' => 'q1', 'status' => 'open', 'start_date' => '2026-07-01', 'end_date' => '2026-07-31'],
    ['year' => 2026, 'phase' => 'q2', 'status' => 'closed', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31'],
    ['year' => 2027, 'phase' => 'q3', 'status' => 'closed', 'start_date' => '2027-01-01', 'end_date' => '2027-01-31'],
    ['year' => 2027, 'phase' => 'q4', 'status' => 'closed', 'start_date' => '2027-03-01', 'end_date' => '2027-04-30'],
];

// Shared goals and assignments
$sharedGoals = [
    ['title' => 'Achieve 95% Dealer Order Fulfillment SLA', 'description' => 'Improve fulfillment and delivery reliability across the retail dealer network.', 'thrust_area' => 'Sales', 'uom' => 'percentage', 'planned_target' => '95', 'created_by_email' => 'nikhil@atomberg.local'],
    ['title' => 'Reduce Warehouse Dispatch Delay', 'description' => 'Cut warehouse dispatch delays through automation and process discipline.', 'thrust_area' => 'Operations', 'uom' => 'numeric_lower', 'planned_target' => '24', 'created_by_email' => 'kavya@atomberg.local'],
    ['title' => 'AtomQuest 2026 NFC Smart Door Lock', 'description' => 'Deliver NFC smart lock for hackathon demo.', 'thrust_area' => 'Product Engineering', 'uom' => 'timeline', 'planned_target' => '2026-06-30', 'created_by_email' => 'rohan@atomberg.local'],
];

// Minimal realistic goals per employee (sketches) — keep it manageable
$employeeGoals = [];
foreach ($users as $u) {
    if ($u['role'] !== 'employee') continue;
    $uid = $u['email'];
    $employeeGoals[$uid] = [];
}

// Assign some example goals to employees by email key
$employeeGoals['sneha@atomberg.local'] = [
    ['thrust_area'=>'Product','title'=>'NFC Smart Door Lock Prototype','uom'=>'timeline','planned_target'=>'2026-06-30','weightage'=>25,'actual'=>'2026-06-18','status'=>'on_track'],
    ['thrust_area'=>'Product','title'=>'AtomQuest Hackathon Submission','uom'=>'percentage','planned_target'=>'100','weightage'=>20,'actual'=>'78','status'=>'on_track'],
    ['thrust_area'=>'Connectivity','title'=>'Reduce Bluetooth Pairing Failures','uom'=>'numeric_lower','planned_target'=>'3','weightage'=>20,'actual'=>'4.1','status'=>'delayed'],
];

$employeeGoals['akash@atomberg.local'] = [
    ['thrust_area'=>'Embedded','title'=>'NFC Authentication API','uom'=>'percentage','planned_target'=>'100','weightage'=>30,'actual'=>'100','status'=>'completed'],
    ['thrust_area'=>'Embedded','title'=>'Optimize BLDC Power','uom'=>'numeric_lower','planned_target'=>'12','weightage'=>35,'actual'=>'8','status'=>'on_track'],
    ['thrust_area'=>'Testing','title'=>'Hardware Stability Testing','uom'=>'percentage','planned_target'=>'100','weightage'=>35,'actual'=>'76','status'=>'on_track'],
];

$employeeGoals['mehul@atomberg.local'] = [
    ['thrust_area'=>'QA','title'=>'Reduce Regression Defects','uom'=>'numeric_lower','planned_target'=>'5','weightage'=>40,'actual'=>'4','status'=>'on_track'],
    ['thrust_area'=>'QA','title'=>'Increase Automated Coverage','uom'=>'percentage','planned_target'=>'85','weightage'=>30,'actual'=>'71','status'=>'on_track'],
    ['thrust_area'=>'QA','title'=>'Stress Test Smart Lock','uom'=>'percentage','planned_target'=>'100','weightage'=>30,'actual'=>'64','status'=>'not_started'],
];

$employeeGoals['ananya@atomberg.local'] = [
    ['thrust_area'=>'Sales','title'=>'Increase Fan Sales (Maharashtra)','uom'=>'numeric_higher','planned_target'=>'7500000','weightage'=>30,'actual'=>'4800000','status'=>'on_track'],
    ['thrust_area'=>'Sales','title'=>'Onboard New Dealers','uom'=>'numeric_higher','planned_target'=>'30','weightage'=>20,'actual'=>'19','status'=>'on_track'],
    ['thrust_area'=>'Sales','title'=>'Improve Dealer Satisfaction','uom'=>'percentage','planned_target'=>'92','weightage'=>20,'actual'=>'89','status'=>'on_track'],
];

$employeeGoals['pratik@atomberg.local'] = [
    ['thrust_area'=>'Sales','title'=>'South Mumbai Fan Sales','uom'=>'numeric_higher','planned_target'=>'2500000','weightage'=>40,'actual'=>'1800000','status'=>'on_track'],
    ['thrust_area'=>'Channel','title'=>'Premium Dealer Expansion','uom'=>'numeric_higher','planned_target'=>'12','weightage'=>30,'actual'=>'9','status'=>'on_track'],
    ['thrust_area'=>'SLA','title'=>'Distributor SLA Compliance','uom'=>'percentage','planned_target'=>'95','weightage'=>30,'actual'=>'88','status'=>'not_started'],
];

// default filler goals for other employees if not specified
foreach ($employeeGoals as $email => $goals) {
    if (count($goals) === 0) {
        $employeeGoals[$email] = [
            ['thrust_area'=>'Ops','title'=>'Maintain Uptime','uom'=>'percentage','planned_target'=>'99.9','weightage'=>40,'actual'=>'95','status'=>'on_track'],
            ['thrust_area'=>'Ops','title'=>'Improve Dispatch Speed','uom'=>'numeric_lower','planned_target'=>'24','weightage'=>30,'actual'=>'26','status'=>'on_track'],
            ['thrust_area'=>'Ops','title'=>'Inventory Accuracy','uom'=>'percentage','planned_target'=>'98','weightage'=>30,'actual'=>'95','status'=>'on_track'],
        ];
    }
}

try {
    $pdo->beginTransaction();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    foreach (['checkin_comments','achievements','audit_logs','shared_goal_assignments','shared_goals','goals','goal_sheets','cycles','users'] as $t) {
        $pdo->exec("TRUNCATE TABLE {$t}");
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $insertUser = $pdo->prepare("INSERT INTO users (name,email,password,role,manager_id,is_active) VALUES (?, ?, ?, ?, ?, 1)");
    foreach ($users as $i => $u) {
        $insertUser->execute([$u['name'],$u['email'],$u['password'],$u['role'],$u['manager_id']]);
    }

    $insertCycle = $pdo->prepare("INSERT INTO cycles (year,phase,status,start_date,end_date) VALUES (?, ?, ?, ?, ?)");
    foreach ($cycles as $c) { $insertCycle->execute([$c['year'],$c['phase'],$c['status'],$c['start_date'],$c['end_date']]); }

    $insertShared = $pdo->prepare("INSERT INTO shared_goals (title,description,thrust_area,uom,planned_target,created_by) VALUES (?, ?, ?, ?, ?, (SELECT id FROM users WHERE email = ?))");
    foreach ($sharedGoals as $sg) { $insertShared->execute([$sg['title'],$sg['description'],$sg['thrust_area'],$sg['uom'],$sg['planned_target'],$sg['created_by_email']]); }

    // Create goal sheets and goals
    $insertSheet = $pdo->prepare("INSERT INTO goal_sheets (user_id, cycle_id, status, total_weightage) VALUES ((SELECT id FROM users WHERE email = ?), (SELECT id FROM cycles WHERE phase = 'q1' LIMIT 1), ?, ?)");
    $insertGoal = $pdo->prepare("INSERT INTO goals (goal_sheet_id, thrust_area, title, description, uom, planned_target, weightage, is_shared, shared_from_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $insertAch = $pdo->prepare("INSERT INTO achievements (goal_id, cycle_id, quarter, actual_achievement, status) VALUES (?, (SELECT id FROM cycles WHERE phase = 'q1' LIMIT 1), ?, ?, ?)");
    $insertComment = $pdo->prepare("INSERT INTO checkin_comments (achievement_id, manager_id, comment) VALUES (?, (SELECT id FROM users WHERE email = ?), ?)");

    foreach ($employeeGoals as $email => $goals) {
        // compute total weight
        $totalW = 0; foreach ($goals as $g) $totalW += $g['weightage'];
        $insertSheet->execute([$email, 'approved', $totalW]);
        $sheetId = (int) $pdo->lastInsertId();
        foreach ($goals as $gi => $g) {
            $insertGoal->execute([$sheetId,$g['thrust_area'],$g['title'],$g['description'] ?? '',$g['uom'],$g['planned_target'],$g['weightage'],0,null]);
            $goalId = (int)$pdo->lastInsertId();
            // add q1 achievement as milestone / progress
            $insertAch->execute([$goalId,'q1',$g['actual'] ?? null,$g['status'] ?? 'not_started']);
        }
    }

    // Assign shared goals to teams
    $sharedAssign = $pdo->prepare("INSERT INTO shared_goal_assignments (shared_goal_id, user_id, weightage, primary_owner_id) VALUES (?, (SELECT id FROM users WHERE email = ?), ?, (SELECT id FROM users WHERE email = ?))");
    // Sales shared goal to sales team
    $salesEmails = ['ananya@atomberg.local','pratik@atomberg.local','dev@atomberg.local','tanya@atomberg.local'];
    foreach ($salesEmails as $e) { $sharedAssign->execute([1,$e,10.00,'nikhil@atomberg.local']); }
    // Ops shared goal to ops team
    $opsEmails = ['vivek@atomberg.local','rohit@atomberg.local','aditya@atomberg.local'];
    foreach ($opsEmails as $e) { $sharedAssign->execute([2,$e,15.00,'kavya@atomberg.local']); }
    // Product shared goal to product team
    $productEmails = ['sneha@atomberg.local','akash@atomberg.local','mehul@atomberg.local'];
    foreach ($productEmails as $e) { $sharedAssign->execute([3,$e,20.00,'rohan@atomberg.local']); }

    // comments and audit logs (some realistic events)
    $insertAudit = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value) VALUES ((SELECT id FROM users WHERE email = ?), ?, ?, ?, ?, ?)");
    $events = [
        ['admin@atomberg.local','created','cycle',1,null,json_encode(['year'=>2026,'phase'=>'goal_setting'])],
        ['sneha@atomberg.local','created','goal_sheet',1,null,json_encode(['status'=>'draft'])],
        ['sneha@atomberg.local','submitted','goal_sheet',1,json_encode(['status'=>'draft']),json_encode(['status'=>'submitted'])],
        ['rohan@atomberg.local','approved','goal_sheet',1,json_encode(['status'=>'submitted']),json_encode(['status'=>'approved'])],
        ['admin@atomberg.local','locked','goal_sheet',1,null,json_encode(['locked'=>true])],
    ];
    foreach ($events as $ev) { $insertAudit->execute($ev); }

    // expand audit to a larger list for demo density
    $count = 0;
    $userEmails = array_map(fn($u) => $u['email'], $users);
    while ($count < 80) {
        $by = $userEmails[$count % count($userEmails)];
        $insertAudit->execute([$by, 'demo_activity', 'goal', $count+1, null, json_encode(['detail'=>'demo'])]);
        $count++;
    }

    $pdo->commit();
    echo "Atomberg enterprise demo seeded.\n";
    echo "Users: " . count($users) . ", Cycles: " . count($cycles) . ", Shared Goals: " . count($sharedGoals) . "\n";
    echo "Active cycle: q1 (Check-in). Logins: admin@atomberg.local/admin123, manager: manager123, employees: employee123\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Seed error: " . $e->getMessage() . "\n";
    exit(1);
}
