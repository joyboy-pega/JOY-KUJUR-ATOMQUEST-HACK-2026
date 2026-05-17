<?php
require_once __DIR__ . '/../config/db.php';

function logAudit($pdo, $userId, $action, $entityType, $entityId, $oldValue = null, $newValue = null) {
    $stmt = $pdo->prepare(
        "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $userId,
        $action,
        $entityType,
        $entityId,
        $oldValue !== null ? json_encode($oldValue) : null,
        $newValue !== null ? json_encode($newValue) : null,
    ]);
}
