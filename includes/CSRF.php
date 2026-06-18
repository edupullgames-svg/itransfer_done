<?php
/**
 * Enhanced CSRF Protection System
 * Generates and validates CSRF tokens with additional security features
 */

class CSRF {
    private static $tokenName = 'csrf_token';
    private static $tokenExpiry = 3600; // 1 hour
    
    /**
     * Generate a new CSRF token
     */
    public static function generate() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Generate new token
        $token = bin2hex(random_bytes(32));
        $timestamp = time();
        
        $_SESSION[self::$tokenName] = [
            'token' => $token,
            'timestamp' => $timestamp
        ];
        
        return $token;
    }
    
    /**
     * Get current CSRF token (or generate if none exists)
     */
    public static function getToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (empty($_SESSION[self::$tokenName]) || self::isExpired()) {
            return self::generate();
        }
        
        return $_SESSION[self::$tokenName]['token'];
    }
    
    /**
     * Check if current token is expired
     */
    private static function isExpired() {
        if (empty($_SESSION[self::$tokenName]['timestamp'])) {
            return true;
        }
        
        return (time() - $_SESSION[self::$tokenName]['timestamp']) > self::$tokenExpiry;
    }
    
    /**
     * Validate CSRF token
     */
    public static function validate($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (empty($_SESSION[self::$tokenName]) || empty($token)) {
            return false;
        }
        
        if (self::isExpired()) {
            return false;
        }
        
        return hash_equals($_SESSION[self::$tokenName]['token'], $token);
    }
    
    /**
     * Verify token from POST request (dies on failure)
     */
    public static function verifyPost() {
        $token = $_POST[self::$tokenName] ?? '';
        
        if (!self::validate($token)) {
            http_response_code(403);
            if (self::isAjaxRequest()) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false, 
                    'message' => 'Invalid or expired CSRF token. Please refresh the page.'
                ]);
            } else {
                echo '<!DOCTYPE html><html><head><title>Security Error</title></head><body>';
                echo '<h1>Security Error</h1>';
                echo '<p>Invalid or expired CSRF token. Please <a href="javascript:history.back()">go back</a> and try again.</p>';
                echo '</body></html>';
            }
            exit;
        }
        
        return true;
    }
    
    /**
     * Verify token from JSON request body
     */
    public static function verifyJson() {
        $input = json_decode(file_get_contents('php://input'), true);
        $token = $input[self::$tokenName] ?? '';
        
        if (!self::validate($token)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid or expired CSRF token. Please refresh the page.'
            ]);
            exit;
        }
        
        return true;
    }
    
    /**
     * Get HTML input field for CSRF token
     */
    public static function input() {
        $token = self::getToken();
        return '<input type="hidden" name="' . self::$tokenName . '" value="' . htmlspecialchars($token) . '">';
    }
    
    /**
     * Get token for JavaScript usage
     */
    public static function getTokenForJs() {
        return self::getToken();
    }
    
    /**
     * Check if request is AJAX
     */
    private static function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Regenerate token (call after successful form submission)
     */
    public static function regenerate() {
        return self::generate();
    }
    
    /**
     * Backward compatibility alias for validate()
     */
    public static function validateToken($token) {
        return self::validate($token);
    }
    
    /**
     * Backward compatibility alias for input()
     */
    public static function getTokenField() {
        return self::input();
    }
}
?>
