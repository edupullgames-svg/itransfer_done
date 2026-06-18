<?php

class ErrorLogger {
    private $pdo;

    const ERROR_CODES = [
        // Authentication Errors (AUTH_xxx)
        'AUTH_001' => 'Login failed - Invalid credentials',
        'AUTH_002' => 'Login failed - Account banned',
        'AUTH_003' => 'Login failed - Account pending approval',
        'AUTH_004' => 'Login failed - Account rejected',
        'AUTH_005' => 'Login failed - User not found',
        'AUTH_006' => 'Login failed - Incorrect password',
        'AUTH_007' => 'Session expired',
        'AUTH_008' => 'Unauthorized access attempt',
        
        // Registration Errors (REG_xxx)
        'REG_001' => 'Registration failed - Email already exists',
        'REG_002' => 'Registration failed - Invalid role',
        'REG_003' => 'Registration failed - Missing required fields',
        'REG_004' => 'Registration failed - Password too weak',
        'REG_005' => 'Registration failed - Database error',
        
        // Payment Errors (PAY_xxx)
        'PAY_001' => 'Payment processing failed',
        'PAY_002' => 'Payment verification failed',
        'PAY_003' => 'Invalid payment method',
        'PAY_004' => 'Payment proof upload failed',
        'PAY_005' => 'Insufficient payment amount',
        
        // Database Errors (DB_xxx)
        'DB_001' => 'Database connection failed',
        'DB_002' => 'Query execution failed',
        'DB_003' => 'Foreign key constraint violation',
        'DB_004' => 'Duplicate entry',
        'DB_005' => 'Transaction rollback',
        
        // API Errors (API_xxx)
        'API_001' => 'API endpoint not found',
        'API_002' => 'Invalid request method',
        'API_003' => 'Missing required parameters',
        'API_004' => 'Rate limit exceeded',
        'API_005' => 'API authentication failed',
        
        // System Errors (SYS_xxx)
        'SYS_001' => 'File upload failed',
        'SYS_002' => 'Email sending failed',
        'SYS_003' => 'Configuration error',
        'SYS_004' => 'Server error',
        'SYS_005' => 'Service unavailable'
    ];

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function log($errorType, $errorMessage, $userId = null, $additionalData = []) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO error_logs (
                    user_id, error_type, error_message, error_code, 
                    file, line, request_url, request_method, request_data,
                    ip_address, user_agent
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $errorCode = $additionalData['error_code'] ?? null;
            $fullMessage = $errorCode ? (self::ERROR_CODES[$errorCode] ?? $errorMessage) : $errorMessage;

            $stmt->execute([
                $userId,
                $errorType,
                $fullMessage,
                $errorCode,
                $additionalData['file'] ?? $_SERVER['SCRIPT_FILENAME'] ?? null,
                $additionalData['line'] ?? null,
                $_SERVER['REQUEST_URI'] ?? null,
                $_SERVER['REQUEST_METHOD'] ?? null,
                isset($additionalData['request_data']) ? json_encode($additionalData['request_data']) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);

            return true;
        } catch (PDOException $e) {
            error_log("ErrorLogger: Failed to log error: " . $e->getMessage());
            return false;
        }
    }

    public function logLoginFailed($email, $reason, $errorCode = 'AUTH_001') {
        $userId = $this->getUserIdByEmail($email);
        return $this->log('login_failed', $reason, $userId, [
            'error_code' => $errorCode,
            'request_data' => ['email' => $email, 'reason' => $reason]
        ]);
    }

    private function getUserIdByEmail($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            return $user ? $user['id'] : null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function logRegistrationFailed($data, $reason, $errorCode = 'REG_001') {
        return $this->log('registration_failed', $reason, null, [
            'error_code' => $errorCode,
            'request_data' => $data
        ]);
    }

    public function logPaymentFailed($userId, $reason, $errorCode = 'PAY_001') {
        return $this->log('payment_failed', $reason, $userId, [
            'error_code' => $errorCode
        ]);
    }

    public function logDatabaseError($errorMessage, $userId = null, $errorCode = 'DB_001') {
        return $this->log('database_error', $errorMessage, $userId, [
            'error_code' => $errorCode
        ]);
    }

    public function logApiError($endpoint, $errorMessage, $userId = null, $errorCode = 'API_001') {
        return $this->log('api_error', "API error at {$endpoint}: {$errorMessage}", $userId, [
            'error_code' => $errorCode
        ]);
    }

    public function logSystemError($errorMessage, $userId = null, $errorCode = 'SYS_001') {
        return $this->log('system_error', $errorMessage, $userId, [
            'error_code' => $errorCode
        ]);
    }

    public function getRecentErrors($limit = 100) {
        $stmt = $this->pdo->prepare("
            SELECT el.*, u.name as user_name, u.email as user_email
            FROM error_logs el
            LEFT JOIN users u ON el.user_id = u.id
            ORDER BY el.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserErrors($userId, $limit = 50) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM error_logs 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getErrorsByType($errorType, $limit = 100) {
        $stmt = $this->pdo->prepare("
            SELECT el.*, u.name as user_name, u.email as user_email
            FROM error_logs el
            LEFT JOIN users u ON el.user_id = u.id
            WHERE el.error_type = ?
            ORDER BY el.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$errorType, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getErrorStats() {
        $stmt = $this->pdo->query("
            SELECT 
                error_type,
                COUNT(*) as count,
                MAX(created_at) as last_occurrence
            FROM error_logs
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY error_type
            ORDER BY count DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
