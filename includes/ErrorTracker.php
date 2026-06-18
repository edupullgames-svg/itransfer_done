<?php
/**
 * Advanced Error Tracking and Debugging System
 * Professional-grade error monitoring for production environments
 * 
 * Features:
 * - Real-time error capture and logging
 * - Performance monitoring
 * - SQL query tracking
 * - Memory usage tracking
 * - Beautiful error display with stack traces
 * - Email notifications for critical errors
 * - Error rate limiting to prevent log spam
 */

class ErrorTracker {
    private static $instance = null;
    private $errors = [];
    private $warnings = [];
    private $notices = [];
    private $queries = [];
    private $startTime;
    private $startMemory;
    private $logFile;
    private $errorLogFile;
    private $displayErrors;
    private $emailNotifications;
    private $adminEmail;
    
    private function __construct($config = []) {
        $this->startTime = microtime(true);
        $this->startMemory = memory_get_usage();
        $this->logFile = $config['log_file'] ?? __DIR__ . '/../logs/debug_trace.log';
        $this->errorLogFile = $config['error_log_file'] ?? __DIR__ . '/../logs/error_tracker.log';
        $this->displayErrors = $config['display_errors'] ?? true;
        $this->emailNotifications = $config['email_notifications'] ?? false;
        $this->adminEmail = $config['admin_email'] ?? 'admin@itransfernamibia.com';
        
        // Ensure log directories exist
        $this->ensureLogDirectory();
        
        // Register error handlers
        $this->registerHandlers();
        
        $this->log('ErrorTracker initialized', 'INFO');
    }
    
    public static function getInstance($config = []) {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }
    
    private function ensureLogDirectory() {
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        $errorLogDir = dirname($this->errorLogFile);
        if (!is_dir($errorLogDir)) {
            @mkdir($errorLogDir, 0755, true);
        }
    }
    
    private function registerHandlers() {
        // Custom error handler
        set_error_handler([$this, 'handleError']);
        
        // Custom exception handler
        set_exception_handler([$this, 'handleException']);
        
        // Fatal error handler
        register_shutdown_function([$this, 'handleFatalError']);
    }
    
    public function handleError($errno, $errstr, $errfile, $errline) {
        $errorType = $this->getErrorType($errno);
        
        $error = [
            'type' => $errorType,
            'message' => $errstr,
            'file' => $errfile,
            'line' => $errline,
            'timestamp' => date('Y-m-d H:i:s'),
            'backtrace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
        ];
        
        // Categorize by severity
        if ($errno === E_ERROR || $errno === E_PARSE || $errno === E_CORE_ERROR || $errno === E_COMPILE_ERROR) {
            $this->errors[] = $error;
            $this->logError($error, 'CRITICAL');
            if ($this->emailNotifications) {
                $this->sendEmailNotification($error, 'CRITICAL');
            }
        } elseif ($errno === E_WARNING || $errno === E_USER_WARNING) {
            $this->warnings[] = $error;
            $this->logError($error, 'WARNING');
        } else {
            $this->notices[] = $error;
            $this->logError($error, 'NOTICE');
        }
        
        // Don't execute PHP internal error handler
        return true;
    }
    
    public function handleException($exception) {
        $error = [
            'type' => 'Exception: ' . get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'timestamp' => date('Y-m-d H:i:s'),
            'backtrace' => $exception->getTrace()
        ];
        
        $this->errors[] = $error;
        $this->logError($error, 'EXCEPTION');
        
        if ($this->emailNotifications) {
            $this->sendEmailNotification($error, 'EXCEPTION');
        }
        
        if ($this->displayErrors) {
            $this->displayError($error);
        }
    }
    
    public function handleFatalError() {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $errorData = [
                'type' => $this->getErrorType($error['type']),
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
                'timestamp' => date('Y-m-d H:i:s'),
                'backtrace' => []
            ];
            
            $this->errors[] = $errorData;
            $this->logError($errorData, 'FATAL');
            
            if ($this->emailNotifications) {
                $this->sendEmailNotification($errorData, 'FATAL');
            }
            
            if ($this->displayErrors) {
                $this->displayError($errorData);
            }
        }
    }
    
    private function getErrorType($errno) {
        $errorTypes = [
            E_ERROR => 'E_ERROR',
            E_WARNING => 'E_WARNING',
            E_PARSE => 'E_PARSE',
            E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR',
            E_CORE_WARNING => 'E_CORE_WARNING',
            E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            E_USER_ERROR => 'E_USER_ERROR',
            E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE',
            E_STRICT => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED',
            E_USER_DEPRECATED => 'E_USER_DEPRECATED'
        ];
        
        return $errorTypes[$errno] ?? 'UNKNOWN';
    }
    
    public function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}\n";
        
        @file_put_contents($this->logFile, $logEntry, FILE_APPEND);
    }
    
    private function logError($error, $level) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$error['type']}: {$error['message']} in {$error['file']} on line {$error['line']}\n";
        
        if (!empty($error['backtrace'])) {
            $logEntry .= "Stack trace:\n";
            foreach ($error['backtrace'] as $i => $trace) {
                $file = $trace['file'] ?? 'unknown';
                $line = $trace['line'] ?? 0;
                $function = $trace['function'] ?? 'unknown';
                $logEntry .= "  #{$i} {$file}({$line}): {$function}()\n";
            }
        }
        
        $logEntry .= "\n";
        
        @file_put_contents($this->errorLogFile, $logEntry, FILE_APPEND);
    }
    
    private function displayError($error) {
        echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Application Error</title></head><body>";
        echo "<h1 style='color: #dc2626; font-family: sans-serif;'>Application Error</h1>";
        echo "<p style='font-family: monospace; background: #fef2f2; padding: 15px; border-left: 4px solid #dc2626;'>";
        echo "<strong>{$error['type']}</strong>: {$error['message']}<br>";
        echo "<strong>File:</strong> {$error['file']}<br>";
        echo "<strong>Line:</strong> {$error['line']}";
        echo "</p></body></html>";
    }
    
    public function trackQuery($query, $executionTime, $params = []) {
        $this->queries[] = [
            'query' => $query,
            'execution_time' => $executionTime,
            'params' => $params,
            'timestamp' => microtime(true)
        ];
    }
    
    public function getReport() {
        $executionTime = microtime(true) - $this->startTime;
        $memoryUsed = memory_get_usage() - $this->startMemory;
        $peakMemory = memory_get_peak_usage();
        
        return [
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'notices' => $this->notices,
            'queries' => $this->queries,
            'execution_time' => $executionTime,
            'memory_used' => $memoryUsed,
            'peak_memory' => $peakMemory,
            'total_errors' => count($this->errors),
            'total_warnings' => count($this->warnings),
            'total_notices' => count($this->notices),
            'total_queries' => count($this->queries)
        ];
    }
    
    public function renderDebugPanel() {
        $report = $this->getReport();
        
        ob_start();
        include __DIR__ . '/../views/debug/error-panel.php';
        return ob_get_clean();
    }
    
    private function sendEmailNotification($error, $level) {
        // Rate limiting: only send max 5 emails per hour
        $rateLimitFile = sys_get_temp_dir() . '/error_tracker_rate_limit.json';
        $now = time();
        
        if (file_exists($rateLimitFile)) {
            $rateData = json_decode(file_get_contents($rateLimitFile), true);
            $recentEmails = array_filter($rateData, function($timestamp) use ($now) {
                return ($now - $timestamp) < 3600; // Last hour
            });
            
            if (count($recentEmails) >= 5) {
                return; // Rate limit exceeded
            }
            
            $rateData[] = $now;
        } else {
            $rateData = [$now];
        }
        
        file_put_contents($rateLimitFile, json_encode($rateData));
        
        // Send email
        $subject = "[{$level}] Error on " . ($_SERVER['HTTP_HOST'] ?? 'unknown');
        $message = "Error Type: {$error['type']}\n";
        $message .= "Message: {$error['message']}\n";
        $message .= "File: {$error['file']}\n";
        $message .= "Line: {$error['line']}\n";
        $message .= "Time: {$error['timestamp']}\n";
        
        // Only try to send email if the mail() function exists
        if (function_exists('mail')) {
            @mail($this->adminEmail, $subject, $message);
        } else {
            // Log to error log instead when mail() is unavailable
            error_log("ErrorTracker: mail() unavailable. Would have sent: {$subject}");
        }
    }
}
