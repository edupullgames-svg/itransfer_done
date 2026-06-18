<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

header('Content-Type: application/json');

ErrorHandler::wrapAPI(function($pdo) {
    if (!Auth::check()) {
        ErrorHandler::jsonResponse(false, 'Unauthorized', [], 401);
    }

    $user = Auth::user();
    if (!in_array($user['role'], ['admin', 'super_admin'])) {
        ErrorHandler::jsonResponse(false, 'Forbidden', [], 403);
    }

    $logFiles = [
        __DIR__ . '/../../logs/api_errors.log',
        __DIR__ . '/../../logs/error_display.log',
        __DIR__ . '/../../logs/php_errors.log',
        __DIR__ . '/../../logs/debug_trace.log'
    ];
    
    $clearedCount = 0;
    foreach ($logFiles as $logFile) {
        if (file_exists($logFile)) {
            file_put_contents($logFile, '');
            $clearedCount++;
        }
    }
    
    // Clear database logs
    try {
        $stmt = $pdo->prepare("DELETE FROM system_logs WHERE log_type = 'api_error'");
        $stmt->execute();
    } catch (Exception $e) {
        // Ignore if table doesn't exist
    }

    ErrorHandler::jsonResponse(true, "Error logs cleared successfully ($clearedCount files cleared)");
});
