<?php
/**
 * Emergency Error Display System
 * Shows real-time errors when all pages are blank
 * Place this at the TOP of any page to diagnose issues
 */

// Force error display regardless of environment
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set up error logging
$errorLogFile = __DIR__ . '/logs/emergency_errors.log';
if (!is_dir(__DIR__ . '/logs')) {
    @mkdir(__DIR__ . '/logs', 0755, true);
}

// Custom error display function
function displayError($type, $message, $file, $line, $trace = '') {
    $html = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error Diagnostic - iTransfer</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { 
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; 
                background: #0f172a; 
                color: #e2e8f0; 
                padding: 20px;
                line-height: 1.6;
            }
            .error-container {
                max-width: 1200px;
                margin: 0 auto;
                background: #1e293b;
                border-radius: 12px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.5);
                overflow: hidden;
            }
            .error-header {
                background: linear-gradient(135deg, #dc2626, #991b1b);
                padding: 30px;
                border-bottom: 3px solid #b91c1c;
            }
            .error-header h1 {
                font-size: 28px;
                margin-bottom: 10px;
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .error-icon {
                width: 40px;
                height: 40px;
                background: rgba(255,255,255,0.2);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
            }
            .error-type {
                display: inline-block;
                padding: 6px 12px;
                background: rgba(255,255,255,0.2);
                border-radius: 6px;
                font-size: 14px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            .error-body {
                padding: 30px;
            }
            .error-section {
                margin-bottom: 30px;
                background: #334155;
                padding: 20px;
                border-radius: 8px;
                border-left: 4px solid #dc2626;
            }
            .error-section h2 {
                font-size: 18px;
                margin-bottom: 12px;
                color: #f87171;
            }
            .error-message {
                font-size: 16px;
                font-family: "Monaco", "Courier New", monospace;
                background: #0f172a;
                padding: 15px;
                border-radius: 6px;
                overflow-x: auto;
                white-space: pre-wrap;
                word-break: break-word;
            }
            .file-location {
                margin-top: 10px;
                padding: 10px;
                background: #0f172a;
                border-radius: 6px;
                font-size: 14px;
            }
            .file-location strong {
                color: #60a5fa;
            }
            .stack-trace {
                background: #0f172a;
                padding: 15px;
                border-radius: 6px;
                overflow-x: auto;
                max-height: 400px;
                overflow-y: auto;
            }
            .stack-trace pre {
                font-family: "Monaco", "Courier New", monospace;
                font-size: 13px;
                line-height: 1.8;
            }
            .suggestions {
                background: #1e40af;
                border-left-color: #3b82f6;
            }
            .suggestions h2 {
                color: #93c5fd;
            }
            .suggestions ul {
                list-style: none;
                margin-top: 10px;
            }
            .suggestions li {
                padding: 8px 0;
                padding-left: 24px;
                position: relative;
            }
            .suggestions li:before {
                content: "→";
                position: absolute;
                left: 0;
                color: #60a5fa;
                font-weight: bold;
            }
            .timestamp {
                text-align: center;
                padding: 20px;
                color: #64748b;
                font-size: 14px;
                border-top: 1px solid #334155;
            }
            .action-buttons {
                display: flex;
                gap: 10px;
                margin-top: 20px;
            }
            .btn {
                padding: 10px 20px;
                border-radius: 6px;
                text-decoration: none;
                font-weight: 600;
                transition: all 0.2s;
                border: none;
                cursor: pointer;
                font-size: 14px;
            }
            .btn-primary {
                background: #2563eb;
                color: white;
            }
            .btn-primary:hover {
                background: #1d4ed8;
            }
            .btn-secondary {
                background: #475569;
                color: white;
            }
            .btn-secondary:hover {
                background: #334155;
            }
            code {
                background: #0f172a;
                padding: 2px 6px;
                border-radius: 4px;
                font-family: "Monaco", "Courier New", monospace;
                color: #fbbf24;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-header">
                <h1>
                    <span class="error-icon">⚠️</span>
                    <div>
                        <div class="error-type">' . htmlspecialchars($type) . '</div>
                        <div style="font-size: 14px; margin-top: 5px; opacity: 0.9;">iTransfer Platform Error</div>
                    </div>
                </h1>
            </div>
            
            <div class="error-body">
                <div class="error-section">
                    <h2>Error Message</h2>
                    <div class="error-message">' . htmlspecialchars($message) . '</div>
                    
                    <div class="file-location">
                        <strong>File:</strong> ' . htmlspecialchars($file) . '<br>
                        <strong>Line:</strong> ' . htmlspecialchars($line) . '
                    </div>
                </div>';
    
    if ($trace) {
        $html .= '
                <div class="error-section">
                    <h2>Stack Trace</h2>
                    <div class="stack-trace">
                        <pre>' . htmlspecialchars($trace) . '</pre>
                    </div>
                </div>';
    }
    
    $html .= '
                <div class="error-section suggestions">
                    <h2>Troubleshooting Steps</h2>
                    <ul>
                        <li>Check that all required PHP files exist in the <code>includes/</code> directory</li>
                        <li>Verify database connection in <code>config.php</code></li>
                        <li>Ensure <code>.env</code> file exists with correct credentials</li>
                        <li>Check file permissions (files: 644, directories: 755)</li>
                        <li>Review error log: <code>/logs/emergency_errors.log</code></li>
                        <li>Clear any OPCache: <code>opcache_reset()</code></li>
                    </ul>
                    
                    <div class="action-buttons">
                        <a href="javascript:location.reload()" class="btn btn-primary">Reload Page</a>
                        <a href="' . htmlspecialchars($_SERVER['PHP_SELF']) . '?clear_cache=1" class="btn btn-secondary">Clear Cache & Reload</a>
                    </div>
                </div>
            </div>
            
            <div class="timestamp">
                Error occurred at: ' . date('Y-m-d H:i:s') . ' | 
                PHP Version: ' . PHP_VERSION . ' | 
                Server: ' . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . '
            </div>
        </div>
    </body>
    </html>';
    
    return $html;
}

// Set up error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) use ($errorLogFile) {
    $logMessage = date('[Y-m-d H:i:s]') . " [$errno] $errstr in $errfile on line $errline\n";
    @file_put_contents($errorLogFile, $logMessage, FILE_APPEND);
    
    echo displayError("PHP Error ($errno)", $errstr, $errfile, $errline);
    return true;
});

// Set up exception handler
set_exception_handler(function($e) use ($errorLogFile) {
    $logMessage = date('[Y-m-d H:i:s]') . " Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . "\n";
    $logMessage .= "Stack trace:\n" . $e->getTraceAsString() . "\n\n";
    @file_put_contents($errorLogFile, $logMessage, FILE_APPEND);
    
    echo displayError("Uncaught Exception", $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());
});

// Set up fatal error handler
register_shutdown_function(function() use ($errorLogFile) {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR])) {
        $logMessage = date('[Y-m-d H:i:s]') . " FATAL: {$error['message']} in {$error['file']} on line {$error['line']}\n\n";
        @file_put_contents($errorLogFile, $logMessage, FILE_APPEND);
        
        echo displayError("Fatal Error", $error['message'], $error['file'], $error['line']);
    }
});

// Log that error handler is active
@file_put_contents($errorLogFile, date('[Y-m-d H:i:s]') . " === Emergency Error Handler Activated ===\n", FILE_APPEND);
?>
