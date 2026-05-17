<?php
require_once __DIR__ . '/../config/constants.php';

function validateGoalSheet($goals) {
    $errors = [];

    if (empty($goals)) {
        $errors[] = 'At least one goal is required';
        return $errors;
    }

    if (count($goals) > MAX_GOALS) {
        $errors[] = 'Maximum ' . MAX_GOALS . ' goals allowed';
    }

    $totalWeight = 0;

    foreach ($goals as $i => $goal) {
        $num = $i + 1;

        if (empty(trim($goal['thrust_area'] ?? ''))) {
            $errors[] = "Goal {$num}: Thrust area is required";
        }
        if (empty(trim($goal['title'] ?? ''))) {
            $errors[] = "Goal {$num}: Title is required";
        }
        if (empty(trim($goal['planned_target'] ?? ''))) {
            $errors[] = "Goal {$num}: Target is required";
        }
        if (empty($goal['uom']) || !in_array($goal['uom'], ['numeric_higher', 'numeric_lower', 'percentage', 'timeline', 'zero_based'])) {
            $errors[] = "Goal {$num}: Valid unit of measurement is required";
        }

        $weight = floatval($goal['weightage'] ?? 0);
        if ($weight < MIN_WEIGHTAGE) {
            $errors[] = "Goal {$num}: Minimum weightage is " . MIN_WEIGHTAGE . "%";
        }
        $totalWeight += $weight;
    }

    if (abs($totalWeight - REQUIRED_TOTAL_WEIGHT) > 0.01) {
        $errors[] = 'Total weightage must equal exactly ' . REQUIRED_TOTAL_WEIGHT . '% (current: ' . $totalWeight . '%)';
    }

    return $errors;
}
