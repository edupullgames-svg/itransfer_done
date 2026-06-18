<?php
/**
 * RateLimiter - Production-ready rate limiting for API endpoints
 * Uses database-backed tracking for distributed systems
 */

class RateLimiter {
    private $pdo;
    
    public function __construct($pdo = null) {
        global $pdo as $globalPdo;
        $this->pdo = $pdo ?? $globalPdo;
    }
    
    /**
     * Check if request should be rate limited
     * @param string $key Unique identifier (user_id, IP, etc.)
     * @param int $maxAttempts Maximum attempts allowed
     * @param int $decaySeconds Time window in seconds
     * @param string $action Action name for logging
     * @return bool True if rate limit exceeded
     */
    public function tooManyAttempts($key, $maxAttempts = 60, $decaySeconds = 60, $action = 'api_call') {
        $this->cleanup();
        
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as attempts 
            FROM rate_limits 
            WHERE rate_key = ? 
            AND expires_at > NOW()
        ");
        $stmt->execute([$key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $attempts = $result['attempts'] ?? 0;
        
        if ($attempts >= $maxAttempts) {
            // Log rate limit violation
            $this->logViolation($key, $action, $attempts);
            return true;
        }
        
        // Record this attempt
        $this->hit($key, $decaySeconds);
        return false;
    }
    
    /**
     * Record a rate limit hit
     */
    private function hit($key, $decaySeconds) {
        $expiresAt = date('Y-m-d H:i:s', time() + $decaySeconds);
        
        $stmt = $this->pdo->prepare("
            INSERT INTO rate_limits (rate_key, expires_at, created_at) 
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$key, $expiresAt]);
    }
    
    /**
     * Get remaining attempts for a key
     */
    public function remaining($key, $maxAttempts = 60) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as attempts 
            FROM rate_limits 
            WHERE rate_key = ? 
            AND expires_at > NOW()
        ");
        $stmt->execute([$key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $attempts = $result['attempts'] ?? 0;
        return max(0, $maxAttempts - $attempts);
    }
    
    /**
     * Clear rate limit for a key
     */
    public function clear($key) {
        $stmt = $this->pdo->prepare("DELETE FROM rate_limits WHERE rate_key = ?");
        $stmt->execute([$key]);
    }
    
    /**
     * Clean up expired entries
     */
    private function cleanup() {
        // Run cleanup only 1% of the time to reduce overhead
        if (rand(1, 100) > 1) return;
        
        $stmt = $this->pdo->prepare("DELETE FROM rate_limits WHERE expires_at < NOW()");
        $stmt->execute();
    }
    
    /**
     * Log rate limit violation
     */
    private function logViolation($key, $action, $attempts) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO audit_logs (action, details, ip_address, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([
                'rate_limit_exceeded',
                json_encode(['key' => $key, 'action' => $action, 'attempts' => $attempts]),
                $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            error_log("Failed to log rate limit violation: " . $e->getMessage());
        }
    }
}
