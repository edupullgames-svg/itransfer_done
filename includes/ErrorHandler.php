<?php
/**
 * Global Error Handler for iTransfer Platform
 * Provides consistent error handling and logging across all API endpoints
 */

class ErrorHandler {
    private static $logFile = null;
    
    public static function init() {
        self::$logFile = __DIR__ . '/../logs/api_errors.log';
        
        // Ensure logs directory exists
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        // Set custom error and exception handlers
        set_exception_handler([self::class, 'handleException']);
        set_error_handler([self::class, 'handleError']);
    }
    
    public static function setCorsHeaders() {
        // Allow requests from the same domain
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowedOrigins = [
            'https://www.itransfernamibia.com',
            'https://itransfernamibia.com',
            'http://localhost',
            'http://127.0.0.1'
        ];
        
        // Check if origin is in allowed list or is same domain
        if (in_array($origin, $allowedOrigins) || empty($origin)) {
            header('Access-Control-Allow-Origin: ' . ($origin ?: '*'));
        } else {
            header('Access-Control-Allow-Origin: *');
        }
        
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400'); // Cache preflight for 24 hours
        
        // Handle preflight OPTIONS request
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
    
    public static function handleException($exception) {
        self::logError([
            'type' => 'EXCEPTION',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ]);
        
        self::jsonResponse(false, 'An error occurred: ' . $exception->getMessage(), [
            'error_code' => 'EXCEPTION_' . $exception->getCode(),
            'error_type' => get_class($exception)
        ], 500);
    }
    
    public static function handleError($errno, $errstr, $errfile, $errline) {
        // Don't handle suppressed errors
        if (!(error_reporting() & $errno)) {
            return false;
        }
        
        $errorTypes = [
            E_ERROR => 'ERROR',
            E_WARNING => 'WARNING',
            E_PARSE => 'PARSE_ERROR',
            E_NOTICE => 'NOTICE',
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_USER_NOTICE => 'USER_NOTICE',
        ];
        
        $type = $errorTypes[$errno] ?? 'UNKNOWN';
        
        self::logError([
            'type' => $type,
            'message' => $errstr,
            'file' => $errfile,
            'line' => $errline
        ]);
        
        // For critical errors, send JSON response
        if (in_array($errno, [E_ERROR, E_USER_ERROR, E_PARSE])) {
            self::jsonResponse(false, "Error: $errstr", [
                'error_code' => $type,
                'error_file' => basename($errfile),
                'error_line' => $errline
            ], 500);
        }
        
        return true;
    }
    
    public static function wrapAPI($callback) {
        self::setCorsHeaders();
        
        try {
            // Check database connection
            global $pdo;
            if (!isset($pdo) || !$pdo) {
                throw new Exception("Database connection not available");
            }
            
            // Execute the API logic
            return $callback($pdo);
            
        } catch (PDOException $e) {
            self::logError([
                'type' => 'DATABASE',
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'sql_state' => $e->errorInfo[0] ?? null,
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            self::jsonResponse(false, 'Database error occurred', [
                'error_code' => 'DB_' . ($e->getCode() ?? 'UNKNOWN'),
                'error_type' => 'DATABASE',
                'error_details' => defined('APP_ENV') && APP_ENV === 'development' ? $e->getMessage() : 'Contact administrator'
            ], 500);
            
        } catch (Exception $e) {
            self::logError([
                'type' => 'GENERAL',
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            self::jsonResponse(false, $e->getMessage(), [
                'error_code' => 'ERR_' . ($e->getCode() ?? 'UNKNOWN'),
                'error_type' => 'GENERAL'
            ], 500);
        }
    }
    
    public static function logError($data) {
        $timestamp = date('Y-m-d H:i:s');
        $url = $_SERVER['REQUEST_URI'] ?? 'CLI';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'localhost';
        
        $logEntry = [
            'timestamp' => $timestamp,
            'ip' => $ip,
            'method' => $method,
            'url' => $url,
            'error' => $data
        ];
        
        $logLine = json_encode($logEntry) . PHP_EOL;
        
        // Write to file
        @file_put_contents(self::$logFile, $logLine, FILE_APPEND | LOCK_EX);
        
        $type = $data['type'] ?? 'UNKNOWN';
        $message = $data['message'] ?? 'No message';
        $file = $data['file'] ?? $data['error_file'] ?? 'unknown';
        $line = $data['line'] ?? $data['error_line'] ?? 0;
        
        error_log("[iTransfer] [{$type}] {$message} in {$file}:{$line}");

        // Store in database if possible
        try {
            global $pdo;
            if (isset($pdo) && $pdo) {
                $stmt = $pdo->prepare("
                    INSERT INTO system_logs (log_type, severity, message, context, ip_address, created_at) 
                    VALUES ('api_error', 'error', :message, :context, :ip, NOW())
                ");
                $stmt->execute([
                    'message' => $message,
                    'context' => json_encode($data),
                    'ip' => $ip
                ]);
            }
        } catch (Exception $e) {
            // Silent fail for logging to database
        }
    }
    
    public static function jsonResponse($success, $message, $data = [], $code = 200) {
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        if (!headers_sent()) {
            http_response_code($code);
            header('Content-Type: application/json; charset=utf-8');
        }
        
        $response = array_merge([
            'success' => $success,
            'message' => $message,
            'timestamp' => date('c')
        ], $data);
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    
    public static function getRecentErrors($limit = 50) {
        if (!file_exists(self::$logFile)) {
            return [];
        }
        
        $lines = file(self::$logFile);
        $recent = array_slice($lines, -$limit);
        
        $errors = [];
        foreach ($recent as $line) {
            $decoded = json_decode(trim($line), true);
            if ($decoded) {
                $errors[] = $decoded;
            }
        }
        
        return array_reverse($errors);
    }
}

// Initialize error handler
ErrorHandler::init();
