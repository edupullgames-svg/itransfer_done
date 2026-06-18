<?php
/**
 * Cleanup Expired Requests - SILENT MODE FOR CRON
 * Removes old expired transfer requests
 */

if (php_sapi_name() === 'cli') {
    ob_start();
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(0);
}

define('CRON_RUNNING', true);
define('DISABLE_SESSION', true); // Prevent session from starting

require_once __DIR__ . '/../config.php';

$startTime = microtime(true);
$isCLI = (php_sapi_name() === 'cli'); // Store CLI status

$logDir = __DIR__ . '/../logs/cron';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
$logFile = $logDir . '/cleanup_' . date('Y-m-d') . '.log';

function cronLog($message, $logFile) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
}

cronLog("[CRON][cleanup_expired] Started - Notifications: " . CRON_NOTIFICATION_EMAIL, $logFile);

try {
    $stmt = $pdo->prepare("
        INSERT INTO cron_monitor (job_name, last_run, status, updated_at)
        VALUES ('cleanup_expired', NOW(), 'running', NOW())
        ON DUPLICATE KEY UPDATE status = 'running', updated_at = NOW()
    ");
    $stmt->execute();
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'transfer_requests'");
    if ($stmt->rowCount() === 0) {
        throw new Exception('transfer_requests table does not exist');
    }
    
    $stmt = $pdo->prepare("
        DELETE FROM transfer_requests
        WHERE status = 'expired'
        AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stmt->execute();
    $deletedCount = $stmt->rowCount();
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'email_queue'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("
            DELETE FROM email_queue
            WHERE status IN ('sent', 'failed')
            AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
        ");
        $stmt->execute();
        $deletedEmails = $stmt->rowCount();
    } else {
        $deletedEmails = 0;
    }
    
    $executionTime = (microtime(true) - $startTime) * 1000;
    
    $stmt = $pdo->prepare("
        INSERT INTO cron_monitor (job_name, last_run, run_count, status, execution_time_ms, updated_at)
        VALUES ('cleanup_expired', NOW(), 1, 'success', ?, NOW())
        ON DUPLICATE KEY UPDATE 
            last_run = NOW(),
            run_count = run_count + 1,
            status = 'success',
            execution_time_ms = ?,
            updated_at = NOW()
    ");
    $stmt->execute([$executionTime, $executionTime]);
    
    cronLog("[CRON][cleanup_expired] SUCCESS: deleted {$deletedCount} requests, {$deletedEmails} emails", $logFile);
    
    if (!$isCLI) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'deleted_requests' => $deletedCount,
            'deleted_emails' => $deletedEmails,
            'execution_time_ms' => round($executionTime, 2),
            'notification_email' => CRON_NOTIFICATION_EMAIL
        ]);
    }
    
} catch (Exception $e) {
    cronLog("[CRON][cleanup_expired] ERROR: " . $e->getMessage(), $logFile);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO cron_monitor (job_name, last_run, status, last_error, updated_at)
            VALUES ('cleanup_expired', NOW(), 'failed', ?, NOW())
            ON DUPLICATE KEY UPDATE status = 'failed', last_error = ?, updated_at = NOW()
        ");
        $stmt->execute([$e->getMessage(), $e->getMessage()]);
    } catch (Exception $logError) {
        // Silent fail
    }
    
    if (!$isCLI) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'notification_email' => CRON_NOTIFICATION_EMAIL
        ]);
    }
}

if ($isCLI) {
    ob_end_clean();
}
?>
