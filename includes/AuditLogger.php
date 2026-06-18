<?php
/**
 * Comprehensive Audit Trail Logger
 * Tracks all critical admin actions for compliance and security
 */

class AuditLogger {
    private $pdo;
    private $adminUser;
    
    const ACTION_CREATE = 'create';
    const ACTION_UPDATE = 'update';
    const ACTION_DELETE = 'delete';
    const ACTION_APPROVE = 'approve';
    const ACTION_REJECT = 'reject';
    const ACTION_LOGIN = 'login';
    const ACTION_LOGOUT = 'logout';
    const ACTION_EXPORT = 'export';
    const ACTION_PAYMENT_APPROVE = 'payment_approve';
    const ACTION_PAYMENT_REJECT = 'payment_reject';
    
    public function __construct($pdo, $adminUser) {
        $this->pdo = $pdo;
        $this->adminUser = $adminUser;
    }
    
    /**
     * Log an admin action with full context
     * 
     * @param string $action Action type (use constants)
     * @param string $resource Resource type (user, transfer, payment, etc.)
     * @param int $resourceId ID of the affected resource
     * @param array $metadata Additional contextual data
     * @param string|null $description Human-readable description
     */
    public function log($action, $resource, $resourceId, $metadata = [], $description = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO admin_audit_log (
                    admin_id,
                    admin_name,
                    admin_role,
                    action,
                    resource_type,
                    resource_id,
                    metadata,
                    description,
                    ip_address,
                    user_agent,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $this->adminUser['id'],
                $this->adminUser['name'],
                $this->adminUser['role'],
                $action,
                $resource,
                $resourceId,
                json_encode($metadata),
                $description,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
            
            return true;
        } catch (Exception $e) {
            error_log("Audit log error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get recent audit logs with filtering
     */
    public static function getLogs($pdo, $filters = [], $limit = 100, $offset = 0) {
        $whereConditions = ["1=1"];
        $params = [];
        
        if (!empty($filters['admin_id'])) {
            $whereConditions[] = "admin_id = ?";
            $params[] = $filters['admin_id'];
        }
        
        if (!empty($filters['action'])) {
            $whereConditions[] = "action = ?";
            $params[] = $filters['action'];
        }
        
        if (!empty($filters['resource_type'])) {
            $whereConditions[] = "resource_type = ?";
            $params[] = $filters['resource_type'];
        }
        
        if (!empty($filters['date_from'])) {
            $whereConditions[] = "created_at >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereConditions[] = "created_at <= ?";
            $params[] = $filters['date_to'];
        }
        
        $whereSQL = implode(' AND ', $whereConditions);
        
        $stmt = $pdo->prepare("
            SELECT * FROM admin_audit_log
            WHERE $whereSQL
            ORDER BY created_at DESC
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute(array_merge($params, [$limit, $offset]));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
