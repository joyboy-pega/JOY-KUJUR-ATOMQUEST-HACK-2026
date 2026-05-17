<?php
function calculateProgress($uom, $target, $achievement) {
    if ($achievement === null || $achievement === '' || $target === null || $target === '') {
        return 0;
    }

    $target = floatval($target);
    $achievement = floatval($achievement);

    if ($target == 0 && $uom !== 'zero_based') {
        return 0;
    }

    switch ($uom) {
        case 'numeric_higher':
            return min(round(($achievement / $target) * 100, 2), 100);

        case 'numeric_lower':
            if ($achievement == 0) return 100;
            return min(round(($target / $achievement) * 100, 2), 100);

        case 'percentage':
            return min($achievement, 100);

        case 'timeline':
            $deadline = strtotime($target);
            $today = time();
            if ($deadline === false) return 0;
            if ($today >= $deadline) return $achievement ? 100 : 0;
            $totalDays = max(1, round(($deadline - strtotime(date('Y-m-01'))) / 86400));
            $elapsedDays = max(0, round(($today - strtotime(date('Y-m-01'))) / 86400));
            return min(round(($elapsedDays / $totalDays) * 100, 2), 100);

        case 'zero_based':
            return $achievement == 0 ? 100 : 0;

        default:
            return 0;
    }
}

function getProgressColor($progress) {
    if ($progress >= 80) return 'text-green-600';
    if ($progress >= 50) return 'text-yellow-600';
    if ($progress >= 25) return 'text-orange-600';
    return 'text-red-600';
}

function getProgressBg($progress) {
    if ($progress >= 80) return 'bg-green-500';
    if ($progress >= 50) return 'bg-yellow-500';
    if ($progress >= 25) return 'bg-orange-500';
    return 'bg-red-500';
}
