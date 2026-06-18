<?php
/**
 * Admin Activity Logger
 * Logs all admin actions for audit trail and compliance
 */

class AdminActivityLogger {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Log an admin action
     */
    public function log($adminId, $targetUserId, $actionType, $entityType, $entityId, $description, $metadata = null) {
        try {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $stmt = $this->pdo->prepare("
                INSERT INTO admin_activity_log 
                (admin_id, target_user_id, action_type, entity_type, entity_id, description, new_value, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $adminId,
                $targetUserId,
                $actionType,
                $entityType,
                $entityId,
                $description,
                $metadata,
                $ipAddress,
                $userAgent
            ]);
            
            return true;
            
        } catch (Exception $e) {
            error_log("AdminActivityLogger::log Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get activity log for a user
     */
    public function getUserActivityLog($userId, $limit = 50) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    aal.*,
                    u.name as admin_name,
                    u.email as admin_email
                FROM admin_activity_log aal
                JOIN users u ON aal.admin_id = u.id
                WHERE aal.target_user_id = ?
                ORDER BY aal.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("AdminActivityLogger::getUserActivityLog Error: " . $e->getMessage());
            throw new Exception("Failed to fetch activity log");
        }
    }
    
    /**
     * Get activity log by admin
     */
    public function getAdminActivityLog($adminId, $limit = 100) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    aal.*,
                    u.name as target_user_name,
                    u.email as target_user_email
                FROM admin_activity_log aal
                LEFT JOIN users u ON aal.target_user_id = u.id
                WHERE aal.admin_id = ?
                ORDER BY aal.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$adminId, $limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("AdminActivityLogger::getAdminActivityLog Error: " . $e->getMessage());
            throw new Exception("Failed to fetch activity log");
        }
    }
}
