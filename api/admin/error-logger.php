<?php
/**
 * Central Error Logger for Match Diagnostics
 * Captures and logs all API errors for debugging
 */

function logApiError($endpoint, $error, $context = []) {
    $logFile = __DIR__ . '/../../logs/api-errors.log';
    $logDir = dirname($logFile);
    
    // Create logs directory if it doesn't exist
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'endpoint' => $endpoint,
        'error' => $error,
        'context' => $context,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];
    
    $logLine = json_encode($logEntry) . PHP_EOL;
    file_put_contents($logFile, $logLine, FILE_APPEND);
    
    return $logEntry;
}

function getRecentErrors($limit = 50) {
    $logFile = __DIR__ . '/../../logs/api-errors.log';
    
    if (!file_exists($logFile)) {
        return [];
    }
    
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $lines = array_reverse($lines);
    $lines = array_slice($lines, 0, $limit);
    
    $errors = [];
    foreach ($lines as $line) {
        $decoded = json_decode($line, true);
        if ($decoded) {
            $errors[] = $decoded;
        }
    }
    
    return $errors;
}
