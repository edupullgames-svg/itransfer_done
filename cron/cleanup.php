<?php
/**
 * Database Cleanup Cron Job
 * Run weekly: 0 3 * * 0 php /path/to/cron/cleanup.php
 * 
 * - Cleans old logs
 * - Removes expired password reset tokens
 * - Archives old notifications
 */

if (php_sapi_name() !== 'cli' && !defined('CRON_RUNNING')) {
    http_response_code(403);
    die('This script can only be run from command line');
}

require_once __DIR__ . '/../config.php';

echo "[" . date('Y-m-d H:i:s') . "] Starting cleanup...\n";

try {
    // 1. Delete old password reset tokens (older than 24 hours)
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "  Deleted {$deleted} expired password reset tokens\n";
    
    // 2. Clean old email queue entries (processed more than 30 days ago)
    $stmt = $pdo->prepare("DELETE FROM email_queue WHERE status IN ('sent', 'failed') AND processed_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "  Cleaned {$deleted} old email queue entries\n";
    
    // 3. Archive old notifications (older than 90 days and read)
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE is_read = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "  Archived {$deleted} old notifications\n";
    
    // 4. Clean old error logs (older than 30 days)
    $stmt = $pdo->prepare("DELETE FROM error_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "  Cleaned {$deleted} old error log entries\n";
    
    // 5. Clean old activity logs (older than 90 days)
    $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "  Cleaned {$deleted} old activity log entries\n";
    
    // 6. Clean AI match cache (expired entries)
    try {
        $stmt = $pdo->prepare("DELETE FROM ai_match_cache WHERE expires_at < NOW()");
        $stmt->execute();
        $deleted = $stmt->rowCount();
        echo "  Cleaned {$deleted} expired AI cache entries\n";
    } catch (PDOException $e) {
        // Table might not exist
    }
    
    // 7. Rotate log files if they're too large
    $logDir = __DIR__ . '/../logs';
    if (is_dir($logDir)) {
        $logFiles = glob($logDir . '/*.log');
        foreach ($logFiles as $logFile) {
            $size = filesize($logFile);
            if ($size > 10 * 1024 * 1024) { // 10MB
                $archiveName = $logFile . '.' . date('Y-m-d') . '.old';
                rename($logFile, $archiveName);
                touch($logFile);
                echo "  Rotated log file: " . basename($logFile) . "\n";
            }
        }
    }
    
    echo "[" . date('Y-m-d H:i:s') . "] Cleanup completed successfully\n";
    
} catch (Exception $e) {
    error_log("Cleanup cron error: " . $e->getMessage());
    echo "ERROR: " . $e->getMessage() . "\n";
}
