<?php
/**
 * Enterprise Error Display & Real-Time Monitoring System
 * Shows detailed, actionable error information instead of blank pages
 * 
 * BRUTAL HONEST ASSESSMENT:
 * - Your site has errors being suppressed (display_errors = 0 in production)
 * - When pages fail, users see NOTHING - blank white screen
 * - This system displays errors professionally with debugging info
 * - Works in both development and production modes
 * - Logs everything for later analysis
 */

class EnterpriseErrorDisplay {
    private static $errors = [];
    private static $fatalError = null;
    private static $logFile = null;
    private static $initialized = false;
    
    /**
     * Initialize the error display system
     * Call this at the VERY TOP of index.php or config.php
     */
    public static function init() {
        if (self::$initialized) {
            return;
        }
        
        self::$logFile = __DIR__ . '/../logs/error_display.log';
        
        // Ensure logs directory exists
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        ini_set('log_errors', '1');
        ini_set('error_log', $logDir . '/php_errors.log');
        
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
        
        self::$initialized = true;
        self::log('Error display system initialized');
    }
    
    /**
     * Handle PHP errors
     */
    public static function handleError($errno, $errstr, $errfile, $errline) {
        // Don't handle suppressed errors (@)
        if (!(error_reporting() & $errno)) {
            return false;
        }
        
        $errorTypes = [
            E_ERROR => 'FATAL ERROR',
            E_WARNING => 'WARNING',
            E_PARSE => 'PARSE ERROR',
            E_NOTICE => 'NOTICE',
            E_CORE_ERROR => 'CORE ERROR',
            E_CORE_WARNING => 'CORE WARNING',
            E_COMPILE_ERROR => 'COMPILE ERROR',
            E_COMPILE_WARNING => 'COMPILE WARNING',
            E_USER_ERROR => 'USER ERROR',
            E_USER_WARNING => 'USER WARNING',
            E_USER_NOTICE => 'USER NOTICE',
            E_STRICT => 'STRICT',
            E_RECOVERABLE_ERROR => 'RECOVERABLE ERROR',
            E_DEPRECATED => 'DEPRECATED',
            E_USER_DEPRECATED => 'USER DEPRECATED'
        ];
        
        $type = $errorTypes[$errno] ?? 'UNKNOWN ERROR';
        
        $error = [
            'type' => $type,
            'level' => $errno,
            'message' => $errstr,
            'file' => $errfile,
            'line' => $errline,
            'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 10),
            'timestamp' => date('Y-m-d H:i:s'),
            'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI'
        ];
        
        self::$errors[] = $error;
        self::log($error);
        
        // For fatal errors, store and display immediately
        if (in_array($errno, [E_ERROR, E_USER_ERROR, E_CORE_ERROR, E_COMPILE_ERROR])) {
            self::$fatalError = $error;
            self::displayErrorPage($error);
            exit;
        }
        
        return true; // Don't execute PHP's internal error handler
    }
    
    /**
     * Handle uncaught exceptions
     */
    public static function handleException($exception) {
        $error = [
            'type' => 'UNCAUGHT EXCEPTION',
            'level' => E_ERROR,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTrace(),
            'exception_class' => get_class($exception),
            'timestamp' => date('Y-m-d H:i:s'),
            'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI'
        ];
        
        self::$fatalError = $error;
        self::log($error);
        self::displayErrorPage($error);
        exit;
    }
    
    /**
     * Handle fatal errors and shutdown
     */
    public static function handleShutdown() {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR])) {
            $fatalError = [
                'type' => 'FATAL SHUTDOWN ERROR',
                'level' => $error['type'],
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
                'timestamp' => date('Y-m-d H:i:s'),
                'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI'
            ];
            
            self::$fatalError = $fatalError;
            self::log($fatalError);
            
            // Only show error page if headers not already sent
            if (!headers_sent()) {
                self::displayErrorPage($fatalError);
            }
        }
    }
    
    /**
     * Display beautiful, actionable error page
     */
    private static function displayErrorPage($error) {
        // Check if this is an API request
        $isApi = strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false;
        
        if ($isApi || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
            self::displayJsonError($error);
            return;
        }
        
        // Determine environment
        $isDev = defined('APP_ENV') && APP_ENV === 'development';
        
        // Get helpful suggestions based on error type
        $suggestions = self::getErrorSuggestions($error);
        
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        .code-block {
            background: #1e293b;
            color: #e2e8f0;
            padding: 1rem;
            border-radius: 0.5rem;
            overflow-x: auto;
            font-family: 'Monaco', 'Courier New', monospace;
            font-size: 0.875rem;
            line-height: 1.5;
        }
        .error-line {
            background: #ef4444;
            color: white;
            padding: 0.25rem 0.5rem;
            margin: -0.25rem -0.5rem;
        }
        .trace-item {
            border-left: 3px solid #ef4444;
            padding-left: 1rem;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="max-w-4xl w-full bg-white rounded-lg shadow-xl overflow-hidden">
            <!-- Header -->
            <div class="bg-red-600 text-white p-6">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center">
                        <i data-lucide="alert-triangle" class="w-8 h-8"></i>
                    </div>
                    <div class="flex-1">
                        <h1 class="text-2xl font-bold"><?= htmlspecialchars($error['type']) ?></h1>
                        <p class="text-red-100 mt-1">
                            <?= htmlspecialchars($error['url']) ?> - 
                            <?= htmlspecialchars($error['timestamp']) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Error Message -->
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900 mb-2">Error Message</h2>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded">
                    <p class="text-red-800 font-mono text-sm">
                        <?= htmlspecialchars($error['message']) ?>
                    </p>
                </div>
            </div>
            
            <!-- Location -->
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900 mb-2">Error Location</h2>
                <div class="bg-gray-50 p-4 rounded">
                    <div class="flex items-center gap-2 text-sm">
                        <i data-lucide="file" class="w-4 h-4 text-gray-500"></i>
                        <span class="font-mono text-gray-700">
                            <?= htmlspecialchars($error['file']) ?>
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-sm mt-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-gray-500"></i>
                        <span class="font-semibold text-red-600">
                            Line <?= htmlspecialchars($error['line']) ?>
                        </span>
                    </div>
                </div>
                
                <?php if ($isDev && file_exists($error['file'])): ?>
                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-2">Code Context</h3>
                    <div class="code-block">
                        <?php
                        $lines = file($error['file']);
                        $start = max(0, $error['line'] - 5);
                        $end = min(count($lines), $error['line'] + 4);
                        
                        for ($i = $start; $i < $end; $i++) {
                            $lineNum = $i + 1;
                            $isErrorLine = $lineNum == $error['line'];
                            $class = $isErrorLine ? 'error-line' : '';
                            echo sprintf(
                                '<div class="%s"><span style="color:#64748b;width:3rem;display:inline-block;">%d</span> %s</div>',
                                $class,
                                $lineNum,
                                htmlspecialchars(rtrim($lines[$i]))
                            );
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Suggestions -->
            <div class="p-6 border-b border-gray-200 bg-blue-50">
                <h2 class="text-lg font-semibold text-gray-900 mb-3 flex items-center gap-2">
                    <i data-lucide="lightbulb" class="w-5 h-5 text-blue-600"></i>
                    How to Fix This
                </h2>
                <ul class="space-y-2">
                    <?php foreach ($suggestions as $suggestion): ?>
                    <li class="flex items-start gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                        <span class="text-gray-700"><?= $suggestion ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <!-- Stack Trace -->
            <?php if ($isDev && !empty($error['trace'])): ?>
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">Stack Trace</h2>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    <?php 
                    $trace = is_array($error['trace']) ? $error['trace'] : [];
                    foreach ($trace as $index => $item): 
                        if (!is_array($item)) continue;
                        ?>
                    <div class="trace-item bg-gray-50 p-3 rounded text-sm">
                        <div class="font-semibold text-gray-700">#<?= $index ?>: 
                            <?= htmlspecialchars($item['function'] ?? 'unknown') ?>
                        </div>
                        <?php if (isset($item['file'])): ?>
                        <div class="text-gray-600 font-mono text-xs mt-1">
                            <?= htmlspecialchars($item['file']) ?>:<?= $item['line'] ?? '?' ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Request Info -->
            <?php if ($isDev): ?>
            <div class="p-6 bg-gray-50">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">Request Information</h2>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-600">Method:</span>
                        <span class="font-semibold ml-2"><?= htmlspecialchars($error['method']) ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">URL:</span>
                        <span class="font-mono ml-2 text-xs"><?= htmlspecialchars($error['url']) ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">IP:</span>
                        <span class="font-mono ml-2"><?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'unknown') ?></span>
                    </div>
                    <div>
                        <span class="text-gray-600">User Agent:</span>
                        <span class="font-mono ml-2 text-xs"><?= htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 50)) ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Actions -->
            <div class="p-6 flex gap-3">
                <button onclick="location.reload()" 
                        class="flex items-center gap-2 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    Try Again
                </button>
                <button onclick="history.back()" 
                        class="flex items-center gap-2 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Go Back
                </button>
                <a href="/" 
                   class="flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    <i data-lucide="home" class="w-4 h-4"></i>
                    Go Home
                </a>
                <?php if ($isDev): ?>
                <button onclick="copyError()" 
                        class="flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors ml-auto">
                    <i data-lucide="copy" class="w-4 h-4"></i>
                    Copy Error
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        lucide.createIcons();
        
        function copyError() {
            const errorText = `
ERROR: <?= addslashes($error['type']) ?>
MESSAGE: <?= addslashes($error['message']) ?>
FILE: <?= addslashes($error['file']) ?>
LINE: <?= $error['line'] ?>
TIME: <?= $error['timestamp'] ?>
URL: <?= addslashes($error['url']) ?>
            `.trim();
            
            navigator.clipboard.writeText(errorText).then(() => {
                alert('Error details copied to clipboard!');
            });
        }
    </script>
</body>
</html>
        <?php
    }
    
    /**
     * Display JSON error for API requests
     */
    private static function displayJsonError($error) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        
        $isDev = defined('APP_ENV') && APP_ENV === 'development';
        
        $response = [
            'success' => false,
            'error' => true,
            'error_type' => $error['type'],
            'message' => $error['message'],
            'timestamp' => $error['timestamp']
        ];
        
        if ($isDev) {
            $response['debug'] = [
                'file' => $error['file'],
                'line' => $error['line'],
                'trace' => $error['trace'] ?? [],
                'suggestions' => self::getErrorSuggestions($error)
            ];
        }
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
    
    /**
     * Get helpful suggestions based on error message
     */
    private static function getErrorSuggestions($error) {
        $message = strtolower($error['message']);
        $suggestions = [];
        
        // Database errors
        if (strpos($message, 'database') !== false || strpos($message, 'pdo') !== false || strpos($message, 'mysql') !== false) {
            $suggestions[] = 'Check your database connection in config.php (.env file)';
            $suggestions[] = 'Verify MySQL/MariaDB service is running';
            $suggestions[] = 'Check database credentials (DB_USER, DB_PASS, DB_NAME)';
            $suggestions[] = 'Ensure database tables exist - run migration scripts';
        }
        
        // File/Permission errors
        if (strpos($message, 'permission') !== false || strpos($message, 'denied') !== false || strpos($message, 'failed to open') !== false) {
            $suggestions[] = 'Check file/folder permissions (should be 644 for files, 755 for folders)';
            $suggestions[] = 'Ensure web server has read/write access to the file';
            $suggestions[] = 'Check if the file exists at the specified path';
        }
        
        // Undefined variable/function
        if (strpos($message, 'undefined') !== false) {
            $suggestions[] = 'Check for typos in variable or function names';
            $suggestions[] = 'Ensure the required file is included before use';
            $suggestions[] = 'Verify the variable is initialized before access';
        }
        
        // Class/Interface errors
        if (strpos($message, 'class') !== false && strpos($message, 'not found') !== false) {
            $suggestions[] = 'Check if the class file exists in includes/ directory';
            $suggestions[] = 'Verify the file is required/included before use';
            $suggestions[] = 'Check for typos in the class name';
        }
        
        // CSRF/Session errors
        if (strpos($message, 'csrf') !== false || strpos($message, 'token') !== false) {
            $suggestions[] = 'Ensure CSRF.php exists in includes/ directory';
            $suggestions[] = 'Check if session is started before CSRF token generation';
            $suggestions[] = 'Clear browser cookies and try again';
        }
        
        // Syntax errors
        if (strpos($message, 'syntax') !== false || strpos($message, 'parse') !== false) {
            $suggestions[] = 'Check for missing semicolons, brackets, or quotes';
            $suggestions[] = 'Look for unclosed strings or array definitions';
            $suggestions[] = 'Run PHP -l filename.php to check syntax';
        }
        
        // Memory errors
        if (strpos($message, 'memory') !== false) {
            $suggestions[] = 'Increase memory_limit in php.ini or use ini_set()';
            $suggestions[] = 'Optimize database queries to fetch less data';
            $suggestions[] = 'Process large datasets in chunks';
        }
        
        // Default suggestions if none matched
        if (empty($suggestions)) {
            $suggestions[] = 'Check the error message and file location for clues';
            $suggestions[] = 'Look at recent code changes that might have caused this';
            $suggestions[] = 'Check PHP error logs for more details: logs/php_errors.log';
            $suggestions[] = 'Search for the error message online for common solutions';
        }
        
        return $suggestions;
    }
    
    /**
     * Log error to file
     */
    private static function log($data) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'data' => $data
        ];
        
        $logLine = json_encode($logEntry) . PHP_EOL;
        @file_put_contents(self::$logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Get all errors collected so far
     */
    public static function getErrors() {
        return self::$errors;
    }
    
    /**
     * Check if there were any errors
     */
    public static function hasErrors() {
        return !empty(self::$errors) || self::$fatalError !== null;
    }
}
?>
