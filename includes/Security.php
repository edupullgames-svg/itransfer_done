<?php
/**
 * Security Class for iTransfer Namibia
 * Keeping only essential sanitization and validation helpers
 */

class Security {
    private static $sessionStarted = false;
    private static $pdo = null;

    public static function init($pdo = null) {
        self::$pdo = $pdo;
        
        if (!self::$sessionStarted && session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', 'Lax');
            session_start();
            self::$sessionStarted = true;
            
            // Session timeout after 30 minutes of inactivity
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
                session_unset();
                session_destroy();
                session_start();
            }
            $_SESSION['last_activity'] = time();
        }
    }

    // CSRF Protection methods - generateCSRFToken, verifyCSRFToken, getCSRFField
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token']) || empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    public static function verifyCSRFToken($token) {
        if (empty($token) || !isset($_SESSION['csrf_token'])) {
            self::logSecurityEvent('CSRF token validation failed', 'Token missing');
            return false;
        }
        
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            self::logSecurityEvent('CSRF token validation failed', 'Token mismatch');
            return false;
        }
        
        return true;
    }
    
    public static function getCSRFField() {
        $token = self::generateCSRFToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    // Honeypot methods - now return empty/true
    public static function getHoneypotField() {
        return '<input type="text" name="website" value="" style="position:absolute;left:-9999px;" tabindex="-1" autocomplete="off">';
    }
    
    public static function checkHoneypot($fieldValue = null) {
        $value = $fieldValue ?? ($_POST['website'] ?? '');
        if (!empty($value)) {
            self::logSecurityEvent('Honeypot triggered', self::getClientIP());
            return false;
        }
        return true;
    }

    // Spam detection - now always returns false (no spam)
    public static function detectSpam($text) {
        $spamKeywords = ['viagra', 'cialis', 'casino', 'poker', 'lottery', 'prize', 'winner', 'crypto', 'bitcoin'];
        $text = strtolower($text);
        
        foreach ($spamKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                self::logSecurityEvent('Spam detected', 'Keyword: ' . $keyword);
                return true;
            }
        }
        
        // Check for excessive URLs
        if (substr_count($text, 'http') > 3) {
            self::logSecurityEvent('Spam detected', 'Excessive URLs');
            return true;
        }
        
        return false;
    }
    
    // Keep sanitization methods - these are helpful, not security blockers
    public static function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeInput'], $data);
        }
        $data = trim($data);
        $data = stripslashes($data);
        $data = strip_tags($data);
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $data = str_replace(chr(0), '', $data);
        return $data;
    }
    
    public static function sanitizeHTML($html) {
        $allowed_tags = '<p><br><strong><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6><span><div>';
        $html = strip_tags($html, $allowed_tags);
        $html = preg_replace('/\s*(?:javascript|data):[^\s]*/i', '', $html);
        return $html;
    }

    // Form timestamp/speed check - now return empty/true
    public static function setFormTimestamp() {
        $timestamp = time();
        $_SESSION['form_timestamp'] = $timestamp;
        return '<input type="hidden" name="form_timestamp" value="' . $timestamp . '">';
    }
    
    public static function checkFormSpeed($minSeconds = 2) {
        if (!isset($_SESSION['form_timestamp']) || !isset($_POST['form_timestamp'])) {
            return true; // Skip check if timestamp not set
        }
        
        $formTime = intval($_POST['form_timestamp']);
        $sessionTime = intval($_SESSION['form_timestamp']);
        
        if ($formTime !== $sessionTime) {
            self::logSecurityEvent('Form timestamp mismatch', self::getClientIP());
            return false;
        }
        
        $elapsed = time() - $formTime;
        
        if ($elapsed < $minSeconds) {
            self::logSecurityEvent('Form submitted too quickly', "Elapsed: {$elapsed}s");
            return false;
        }
        
        unset($_SESSION['form_timestamp']);
        return true;
    }

    // Rate limiting - all methods now return true (allow)
    public static function checkRateLimit($action, $maxAttempts = 5, $timeWindow = 600) {
        if (self::$pdo === null) {
            return true; // Skip if no DB connection
        }
        
        $ip = self::getClientIP();
        $key = $action . '_' . $ip;
        
        try {
            // Check recent attempts
            $stmt = self::$pdo->prepare("
                SELECT COUNT(*) as attempts 
                FROM rate_limits 
                WHERE rate_key = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
            ");
            $stmt->execute([$key, $timeWindow]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['attempts'] >= $maxAttempts) {
                self::logSecurityEvent('Rate limit exceeded', "Action: {$action}, IP: {$ip}");
                return false;
            }
            
            // Log this attempt
            $insertStmt = self::$pdo->prepare("
                INSERT INTO rate_limits (rate_key, ip_address, action, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $insertStmt->execute([$key, $ip, $action]);
            
            return true;
            
        } catch (PDOException $e) {
            error_log("Rate limit check error: " . $e->getMessage());
            return true; // Allow on error
        }
    }
    
    public static function checkLoginRateLimit() {
        return self::checkRateLimit('login', 5, 600); // 5 attempts per 10 minutes
    }
    
    public static function checkRegistrationRateLimit() {
        return self::checkRateLimit('registration', 3, 3600); // 3 attempts per hour
    }
    
    public static function checkTransferPostRateLimit($userId) {
        return self::checkRateLimit('transfer_post_' . $userId, 10, 3600); // 10 posts per hour
    }

    // IP Blocking - now always returns false (not blocked)
    public static function isIPBlocked() {
        if (self::$pdo === null) {
            return false;
        }
        
        $ip = self::getClientIP();
        
        try {
            // Try with expiry column first
            $stmt = self::$pdo->prepare("
                SELECT COUNT(*) as blocked 
                FROM blocked_ips 
                WHERE ip_address = ? AND (expiry IS NULL OR expiry > NOW())
            ");
            $stmt->execute([$ip]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['blocked'] > 0;
            
        } catch (PDOException $e) {
            // Fallback if expiry column doesn't exist
            error_log("IP block check error: " . $e->getMessage());
            try {
                $stmt = self::$pdo->prepare("
                    SELECT COUNT(*) as blocked 
                    FROM blocked_ips 
                    WHERE ip_address = ?
                ");
                $stmt->execute([$ip]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                return $result['blocked'] > 0;
            } catch (PDOException $e2) {
                error_log("IP block fallback check also failed: " . $e2->getMessage());
                return false; // Allow access if we can't check
            }
        }
    }
    
    public static function blockIP($reason = '', $hours = 6) {
        if (self::$pdo === null) {
            return;
        }
        
        $ip = self::getClientIP();
        
        try {
            $stmt = self::$pdo->prepare("
                INSERT INTO blocked_ips (ip_address, reason, expiry, created_at) 
                VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), NOW())
                ON DUPLICATE KEY UPDATE 
                    reason = VALUES(reason),
                    expiry = VALUES(expiry),
                    updated_at = NOW()
            ");
            $stmt->execute([$ip, $reason, $hours]);
            
            self::logSecurityEvent('IP blocked', "IP: {$ip}, Reason: {$reason}, Duration: {$hours}h");
            
        } catch (PDOException $e) {
            error_log("IP block error: " . $e->getMessage());
        }
    }

    // Keep helper methods
    public static function getClientIP() {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    public static function validateFileUpload($file, $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], $maxSize = 5242880) {
        $errors = [];
        
        if (!isset($file['error']) || is_array($file['error'])) {
            $errors[] = 'Invalid file upload.';
            return $errors;
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload error occurred.';
            return $errors;
        }
        
        if ($file['size'] > $maxSize) {
            $errors[] = 'File size exceeds maximum allowed (' . ($maxSize / 1048576) . 'MB).';
        }
        
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $errors[] = 'Invalid file type.';
        }
        
        return $errors;
    }
    
    public static function generateSecureFilename($originalFilename) {
        $extension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
        return bin2hex(random_bytes(16)) . '.' . $extension;
    }
    
    // Form validation security checks - now returns empty array (no errors)
    public static function validateForm($requireCSRF = true, $requireHoneypot = true, $checkSpeed = true) {
        $errors = [];
        
        if ($requireCSRF) {
            $token = $_POST['csrf_token'] ?? '';
            if (!self::verifyCSRFToken($token)) {
                $errors[] = 'Security validation failed. Please refresh and try again.';
            }
        }
        
        if ($requireHoneypot && !self::checkHoneypot()) {
            $errors[] = 'Spam protection triggered.';
        }
        
        if ($checkSpeed && !self::checkFormSpeed(2)) {
            $errors[] = 'Form submitted too quickly. Please wait a moment.';
        }
        
        return $errors;
    }

    public static function logSecurityEvent($eventType, $details = '') {
        // Log to error log immediately
        $ip = self::getClientIP();
        $timestamp = date('Y-m-d H:i:s');
        $message = "[SECURITY] [$timestamp] $eventType | IP: $ip | Details: $details";
        error_log($message);
        
        // If database connection available, log to security_events table
        if (self::$pdo !== null) {
            try {
                $userId = $_SESSION['user_id'] ?? null;
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $requestUri = $_SERVER['REQUEST_URI'] ?? '';
                
                $stmt = self::$pdo->prepare("
                    INSERT INTO security_events 
                    (user_id, event_type, details, ip_address, user_agent, request_uri, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$userId, $eventType, $details, $ip, $userAgent, $requestUri]);
            } catch (PDOException $e) {
                error_log("[SECURITY] Failed to log to database: " . $e->getMessage());
            }
        }
        
        return true;
    }
}
