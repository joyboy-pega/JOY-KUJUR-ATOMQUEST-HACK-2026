<?php
// Application constants
define('MAX_GOALS', 8);
define('MIN_WEIGHTAGE', 10);
define('REQUIRED_TOTAL_WEIGHT', 100);
define('BASE_PATH', '/JOY-KUJUR-ATOMQUEST-HACK-2026');

// UoM labels
$UOM_LABELS = [
    'numeric_higher' => 'Numeric (Higher is Better)',
    'numeric_lower' => 'Numeric (Lower is Better)',
    'percentage' => 'Percentage',
    'timeline' => 'Timeline',
    'zero_based' => 'Zero-based',
];

// Status labels
$STATUS_LABELS = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'approved' => 'Approved',
    'locked' => 'Locked',
    'rework' => 'Needs Rework',
];

// Phase labels
$PHASE_LABELS = [
    'goal_setting' => 'Goal Setting',
    'q1' => 'Q1 Check-in',
    'q2' => 'Q2 Check-in',
    'q3' => 'Q3 Check-in',
    'q4' => 'Q4 Final',
];

// Achievement status labels
$ACHIEVEMENT_STATUS = [
    'not_started' => 'Not Started',
    'on_track' => 'On Track',
    'completed' => 'Completed',
];
