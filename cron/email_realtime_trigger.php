<?php
/**
 * Real-time Email Trigger - SILENT MODE FOR CRON
 * Processes queued emails immediately
 */

if (php_sapi_name() === 'cli') {
    // Close stdout and stderr to prevent ANY output
    ob_start();
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(0);
}

define('CRON_RUNNING', true);
define('DISABLE_SESSION', true); // Prevent config.php from starting sessions

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';

$startTime = microtime(true);
$isCLI = (php_sapi_name() === 'cli');

// Log file setup
$logDir = __DIR__ . '/../logs/cron';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
$logFile = $logDir . '/email_queue_' . date('Y-m-d') . '.log';

function cronLog($message, $logFile) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
}

cronLog("[CRON][email_queue] Started - Notifications: " . CRON_NOTIFICATION_EMAIL, $logFile);

try {
    $stmt = $pdo->prepare("
        INSERT INTO cron_monitor (job_name, last_run, status, updated_at)
        VALUES ('email_queue', NOW(), 'running', NOW())
        ON DUPLICATE KEY UPDATE status = 'running', updated_at = NOW()
    ");
    $stmt->execute();
    
    $emailService = new EmailService($pdo);
    
    $processed = $emailService->processQueue(250);
    $executionTime = (microtime(true) - $startTime) * 1000;
    
    $stmt = $pdo->prepare("
        INSERT INTO cron_monitor (job_name, last_run, run_count, status, execution_time_ms, last_error, updated_at)
        VALUES ('email_queue', NOW(), 1, 'success', ?, NULL, NOW())
        ON DUPLICATE KEY UPDATE 
            last_run = NOW(), 
            run_count = run_count + 1,
            status = 'success',
            execution_time_ms = ?,
            last_error = NULL,
            updated_at = NOW()
    ");
    $stmt->execute([$executionTime, $executionTime]);
    
    cronLog("[CRON][email_queue] SUCCESS: Processed {$processed} emails in " . round($executionTime, 2) . "ms", $logFile);
    
    if (!$isCLI) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'processed' => $processed,
            'execution_time_ms' => round($executionTime, 2),
            'timestamp' => date('Y-m-d H:i:s'),
            'notification_email' => CRON_NOTIFICATION_EMAIL
        ]);
    }
    
} catch (Exception $e) {
    $errorMsg = $e->getMessage();
    cronLog("[CRON][email_queue] ERROR: " . $errorMsg, $logFile);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO cron_monitor (job_name, last_run, status, last_error, updated_at)
            VALUES ('email_queue', NOW(), 'failed', ?, NOW())
            ON DUPLICATE KEY UPDATE 
                status = 'failed',
                last_error = ?,
                updated_at = NOW()
        ");
        $stmt->execute([$errorMsg, $errorMsg]);
    } catch (Exception $logError) {
        cronLog("[CRON][email_queue] Could not log failure: " . $logError->getMessage(), $logFile);
    }
    
    if (!$isCLI) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $errorMsg,
            'timestamp' => date('Y-m-d H:i:s'),
            'notification_email' => CRON_NOTIFICATION_EMAIL
        ]);
    }
}

if ($isCLI) {
    ob_end_clean();
}
?>
