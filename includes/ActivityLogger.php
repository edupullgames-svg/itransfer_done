<?php
/**
 * Enhanced Activity Logger for Admin Audit Trail
 * PHASE 2: Added support for old_value/new_value tracking
 */

class ActivityLogger {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public static function log($pdo, $adminId, $action, $entityType, $entityId, $oldValue = null, $newValue = null) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO audit_logs (admin_id, action, entity_type, entity_id, old_value, new_value, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([
                $adminId,
                $action,
                $entityType,
                $entityId,
                $oldValue,
                $newValue,
                $_SERVER['REMOTE_ADDR'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);

            return true;
        } catch (PDOException $e) {
            error_log("ActivityLogger: Failed to log audit: " . $e->getMessage());
            return false;
        }
    }

    public function logActivity($userId, $action, $description = null, $entityType = null, $entityId = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description, entity_type, entity_id, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $descriptionText = is_array($description) ? json_encode($description) : $description;

            $stmt->execute([
                $userId,
                $action,
                $descriptionText,
                $entityType,
                $entityId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);

            return true;
        } catch (PDOException $e) {
            error_log("ActivityLogger: Failed to log activity: " . $e->getMessage());
            return false;
        }
    }

    public function getUserActivities($userId, $limit = 50) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    action as action_type,
                    description as action_description,
                    entity_type,
                    entity_id,
                    ip_address,
                    user_agent,
                    created_at,
                    description as details
                FROM activity_logs
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, (int)$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ActivityLogger: Failed to retrieve user activities: " . $e->getMessage());
            return [];
        }
    }

    public function logLogin($userId, $userName) {
        return $this->logActivity($userId, 'login', "User {$userName} logged in");
    }

    public function logLogout($userId, $userName) {
        return $this->logActivity($userId, 'logout', "User {$userName} logged out");
    }

    public function logRegistration($userId, $userName) {
        return $this->logActivity($userId, 'register', "New user {$userName} registered", 'user', $userId);
    }

    public function logTransferRequest($userId, $requestId) {
        return $this->logActivity($userId, 'create_request', "Created transfer request", 'transfer_request', $requestId);
    }

    public function logPayment($userId, $amount, $type) {
        return $this->logActivity($userId, 'payment', "Payment of N\${$amount} submitted for {$type}", 'payment', null);
    }

    public function logApproval($adminId, $userId, $type) {
        return $this->logActivity($adminId, 'approve_user', "Admin approved {$type} user", 'user', $userId);
    }
    
    public function logSettingsChange($adminId, $settingKey, $newValue) {
        return $this->logActivity($adminId, 'update_setting', "Changed setting {$settingKey}", 'setting', null);
    }

    public static function logPaymentApproval($pdo, $adminId, $paymentId, $oldStatus, $newStatus) {
        return self::log(
            $pdo, 
            $adminId, 
            'payment_approve', 
            'payment', 
            $paymentId, 
            json_encode(['status' => $oldStatus]),
            json_encode(['status' => $newStatus])
        );
    }

    public static function logPaymentRejection($pdo, $adminId, $paymentId, $oldStatus, $reason) {
        return self::log(
            $pdo, 
            $adminId, 
            'payment_reject', 
            'payment', 
            $paymentId, 
            json_encode(['status' => $oldStatus]),
            json_encode(['status' => 'rejected', 'reason' => $reason])
        );
    }

    public static function logUserDeletion($pdo, $adminId, $userId, $userDetails) {
        return self::log(
            $pdo, 
            $adminId, 
            'user_delete', 
            'user', 
            $userId, 
            $userDetails,
            json_encode(['deleted' => true])
        );
    }

    public static function getAuditLogs($pdo, $filters = [], $limit = 100, $offset = 0) {
        try {
            $where = ['1=1'];
            $params = [];

            if (!empty($filters['admin_id'])) {
                $where[] = 'admin_id = ?';
                $params[] = $filters['admin_id'];
            }

            if (!empty($filters['entity_type'])) {
                $where[] = 'entity_type = ?';
                $params[] = $filters['entity_type'];
            }

            if (!empty($filters['entity_id'])) {
                $where[] = 'entity_id = ?';
                $params[] = $filters['entity_id'];
            }

            if (!empty($filters['action'])) {
                $where[] = 'action = ?';
                $params[] = $filters['action'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = 'created_at >= ?';
                $params[] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = 'created_at <= ?';
                $params[] = $filters['date_to'];
            }

            $whereClause = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT al.*, u.name as admin_name, u.email as admin_email
                FROM audit_logs al
                LEFT JOIN users u ON al.admin_id = u.id
                WHERE {$whereClause}
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?
            ");

            $params[] = $limit;
            $params[] = $offset;

            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("ActivityLogger: Failed to retrieve audit logs: " . $e->getMessage());
            return [];
        }
    }
}
?>
