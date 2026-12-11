<?php
// Audit records contain actor, action and changed FIELD NAMES only.
// Never put old/new personal values in audit_events.
function sirms_audit(PDO $pdo, string $targetType, $targetId, string $action,
                     array $changedFields = [], ?string $reason = null): void {
    $stmt = $pdo->prepare("INSERT INTO audit_events
        (actor_user_id, target_type, target_id, action, changed_fields, reason)
        VALUES (:actor, :type, :target, :action, :fields, :reason)");
    $stmt->execute([
        ':actor' => $_SESSION['user_id'] ?? null,
        ':type' => $targetType,
        ':target' => (string)$targetId,
        ':action' => $action,
        ':fields' => $changedFields ? json_encode(array_values(array_unique($changedFields))) : null,
        ':reason' => $reason
    ]);
}
