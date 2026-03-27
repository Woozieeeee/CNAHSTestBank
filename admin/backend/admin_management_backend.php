<?php
// admin/backend/admin_management_backend.php

if (!function_exists('logAudit')) {
    /**
     * Log an administrative action.
     * 
     * @param PDO $pdo
     * @param int|null $userId
     * @param string $action
     * @param string $model (target_type)
     * @param int|null $modelId (target_id)
     * @param string|null $details
     */
    function logAudit(PDO $pdo, ?int $userId, string $action, string $model, ?int $modelId, ?string $details = null): void {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO audit_logs (
                    user_id, 
                    action, 
                    model, 
                    model_id, 
                    target_type,
                    target_id,
                    details, 
                    ip_address, 
                    user_agent, 
                    created_at
                ) VALUES (
                    :user_id, 
                    :action, 
                    :model, 
                    :model_id, 
                    :target_type,
                    :target_id,
                    :details, 
                    :ip_address, 
                    :user_agent, 
                    NOW()
                )
            ");
            
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':model' => $model,
                ':model_id' => $modelId,
                ':target_type' => $model, // redundancy for schema compatibility
                ':target_id' => $modelId, // redundancy for schema compatibility
                ':details' => $details,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
        } catch (Throwable $e) {
            // Silently fail logging to avoid breaking the main operation
            error_log("Audit logging failed: " . $e->getMessage());
        }
    }
}
