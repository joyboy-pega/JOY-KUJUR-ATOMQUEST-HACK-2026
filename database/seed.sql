USE atomquest_hack;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE users;
TRUNCATE TABLE cycles;
TRUNCATE TABLE goal_sheets;
TRUNCATE TABLE goals;
TRUNCATE TABLE shared_goals;
TRUNCATE TABLE shared_goal_assignments;
TRUNCATE TABLE achievements;
TRUNCATE TABLE checkin_comments;
TRUNCATE TABLE audit_logs;
SET FOREIGN_KEY_CHECKS = 1;

-- Users
INSERT INTO users (id, name, email, password, role, manager_id, is_active) VALUES
(1, 'System Admin', 'admin@company.com', '$2y$10$Wi2Ea7mNu5ESU81ubmS6u.dmyKrVj7BlDUqFRGradrn2SgnHwHEEu', 'admin', NULL, 1),
(2, 'Sarah Manager', 'manager@company.com', '$2y$10$6pH.JXH5/icUy2Sh599jEeyz/hkGf6bFAxe5Gm.76jW7LjBIf3I4G', 'manager', NULL, 1),
(3, 'Alice Employee', 'employee@company.com', '$2y$10$OSWLJhw9EUUnFLg9bXsSv.2oVlELKcAMmTzDM.srrNqMNpRbKKCz.', 'employee', 2, 1);

-- Cycle for 2026 (Q2 Active)
INSERT INTO cycles (id, year, phase, status, start_date, end_date) VALUES
(1, 2026, 'goal_setting', 'closed', '2026-01-01', '2026-01-31'),
(2, 2026, 'q1', 'closed', '2026-02-01', '2026-03-31'),
(3, 2026, 'q2', 'open', '2026-04-01', '2026-06-30'),
(4, 2026, 'q3', 'closed', '2026-07-01', '2026-09-30'),
(5, 2026, 'q4', 'closed', '2026-10-01', '2026-12-31');

-- Goal Sheets
-- Alice Employee (id=3) has an approved goal sheet for cycle_id 3
INSERT INTO goal_sheets (id, user_id, cycle_id, status, total_weightage) VALUES
(1, 3, 3, 'approved', 100.00);

-- Shared Goals (Manager created)
INSERT INTO shared_goals (id, title, description, thrust_area, uom, planned_target, created_by) VALUES
(1, 'Reduce Customer Complaints by 20%', 'Decrease monthly customer complaint tickets through improved support processes', 'Customer Success', 'numeric_lower', '20', 2),
(2, 'Achieve 95% SLA Compliance', 'Maintain service level agreement compliance across all departments', 'Operations', 'percentage', '95', 2);

-- Goals for Alice (10 goals with varying progress to hit exactly 100% weightage)
INSERT INTO goals (id, goal_sheet_id, thrust_area, title, description, uom, planned_target, weightage, is_shared, shared_from_id) VALUES
(1, 1, 'Sales', 'Q1-Q2 Sales Targets', 'Hit quarterly sales numbers', 'percentage', '100', 10.00, 0, NULL),
(2, 1, 'Client Success', 'Client Onboarding', 'Onboard 15 new key accounts', 'numeric_higher', '15', 10.00, 0, NULL),
(3, 1, 'Development', 'Launch Feature X', 'Release new dashboard feature', 'timeline', '2026-06-15', 15.00, 0, NULL),
(4, 1, 'Development', 'Fix Critical Bugs', 'Reduce critical bugs backlog to 0', 'numeric_lower', '0', 10.00, 0, NULL),
(5, 1, 'Training', 'Complete Security Training', 'Annual compliance training', 'zero_based', '1', 5.00, 0, NULL),
(6, 1, 'Operations', 'Improve Server Uptime', 'Achieve 99.9% uptime', 'percentage', '99.9', 10.00, 0, NULL),
(7, 1, 'Marketing', 'Blog Posts', 'Publish 10 tech blog articles', 'numeric_higher', '10', 10.00, 0, NULL),
(8, 1, 'Marketing', 'Webinar Hosting', 'Host Q2 client webinars', 'numeric_higher', '3', 10.00, 0, NULL),
(9, 1, 'Customer Success', 'Reduce Customer Complaints by 20%', 'Shared Goal', 'numeric_lower', '20', 10.00, 1, 1),
(10, 1, 'Operations', 'Achieve 95% SLA Compliance', 'Shared Goal', 'percentage', '95', 10.00, 1, 2);

-- Achievements for Alice
-- Mixed statuses for Q1 and Q2
INSERT INTO achievements (id, goal_id, cycle_id, quarter, actual_achievement, status) VALUES
-- Goal 1: percentage
(1, 1, 3, 'q1', '45', 'on_track'),
(2, 1, 3, 'q2', '60', 'on_track'),
-- Goal 2: numeric_higher
(3, 2, 3, 'q1', '5', 'on_track'),
(4, 2, 3, 'q2', '15', 'completed'),
-- Goal 3: timeline
(5, 3, 3, 'q1', NULL, 'not_started'),
(6, 3, 3, 'q2', '2026-06-10', 'completed'),
-- Goal 4: numeric_lower
(7, 4, 3, 'q1', '12', 'on_track'),
(8, 4, 3, 'q2', '5', 'on_track'),
-- Goal 5: zero_based
(9, 5, 3, 'q1', '1', 'completed'),
(10, 5, 3, 'q2', '1', 'completed'),
-- Goal 6: percentage
(11, 6, 3, 'q1', '98', 'on_track'),
(12, 6, 3, 'q2', '99.5', 'on_track'),
-- Goal 7: numeric_higher
(13, 7, 3, 'q1', '2', 'on_track'),
(14, 7, 3, 'q2', '8', 'on_track'),
-- Goal 8: numeric_higher
(15, 8, 3, 'q1', '0', 'not_started'),
(16, 8, 3, 'q2', '1', 'on_track'),
-- Goal 9: numeric_lower
(17, 9, 3, 'q1', '30', 'on_track'),
(18, 9, 3, 'q2', '22', 'on_track'),
-- Goal 10: percentage
(19, 10, 3, 'q1', '90', 'on_track'),
(20, 10, 3, 'q2', '94', 'on_track');

-- Checkin Comments by Manager (Sarah)
INSERT INTO checkin_comments (id, achievement_id, manager_id, comment) VALUES
(1, 1, 2, 'Good start on Q1 sales, keep it up.'),
(2, 4, 2, 'Great job hitting the client onboarding target early!'),
(3, 10, 2, 'Training complete as required.'),
(4, 15, 2, 'Let us focus on webinars in Q2.');

-- Audit Logs
INSERT INTO audit_logs (id, user_id, action, entity_type, entity_id, old_value, new_value) VALUES
(1, 1, 'created', 'cycle', 3, NULL, '{"year":2026,"phase":"q2"}'),
(2, 2, 'approved', 'goal_sheet', 1, '{"status":"submitted"}', '{"status":"approved"}'),
(3, 3, 'updated', 'achievement', 12, '{"status":"not_started"}', '{"status":"on_track"}');
