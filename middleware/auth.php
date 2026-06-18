<?php
/**
 * Authentication Middleware
 * Validates user authentication and role permissions
 */

class AuthMiddleware {
    /**
     * Check if user is authenticated
     */
    public static function requireAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            if (self::isAjaxRequest()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            } else {
                header('Location: /login.php');
            }
            exit;
        }
        
        return true;
    }
    
    /**
     * Require specific role
     */
    public static function requireRole($allowedRoles) {
        self::requireAuth();
        
        $userRole = $_SESSION['user_role'] ?? 'user';
        
        if (!in_array($userRole, (array)$allowedRoles)) {
            http_response_code(403);
            if (self::isAjaxRequest()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Forbidden - Insufficient permissions']);
            } else {
                header('Location: /');
            }
            exit;
        }
        
        return true;
    }
    
    /**
     * Check if request is AJAX
     */
    private static function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
    
    /**
     * Rate limit check (simple implementation)
     */
    public static function rateLimit($key, $maxAttempts = 5, $timeWindow = 60) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $rateLimitKey = "rate_limit_{$key}";
        $attempts = $_SESSION[$rateLimitKey] ?? [];
        $now = time();
        
        // Remove old attempts outside time window
        $attempts = array_filter($attempts, function($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        });
        
        if (count($attempts) >= $maxAttempts) {
            http_response_code(429);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Too many attempts. Please try again later.',
                'retry_after' => $timeWindow
            ]);
            exit;
        }
        
        // Add current attempt
        $attempts[] = $now;
        $_SESSION[$rateLimitKey] = $attempts;
        
        return true;
    }
}
