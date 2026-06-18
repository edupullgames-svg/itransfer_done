<?php
/**
 * Email Queue Processor Cron Job
 * Processes queued emails that failed to send immediately
 * 
 * Setup Instructions:
 * Add to crontab to run every 5 minutes:
 * */5 * * * * /usr/bin/php /path/to/itransfer/scripts/cron_email_queue.php
 * 
 * Or run manually:
 * php scripts/cron_email_queue.php
 * 
 * Or via browser with secret key:
 * https://yourdomain.com/scripts/cron_email_queue.php?cron_key=itransfer_email_cron_2025
 */

if (php_sapi_name() !== 'cli' && !isset($_GET['cron_key'])) {
    die('Access denied. This script can only be run via cron job or with valid cron_key.');
}

$CRON_SECRET_KEY = 'itransfer_email_cron_2025';
if (isset($_GET['cron_key']) && $_GET['cron_key'] !== $CRON_SECRET_KEY) {
    die('Invalid cron key.');
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';

$start_time = microtime(true);
$log_messages = [];

try {
    echo "Starting email queue processing...\n";
    
    $emailService = new EmailService($pdo);
    
    $processed = $emailService->processQueue(50);
    
    $log_messages[] = "Processed {$processed} queued email(s)";
    echo "Processed {$processed} queued email(s)\n";
    
    try {
        $stmt = $pdo->prepare("DELETE FROM email_delivery_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $cleaned = $stmt->rowCount();
        $log_messages[] = "Cleaned up {$cleaned} old log entries";
    } catch (Exception $e) {
        $log_messages[] = "Log cleanup skipped: " . $e->getMessage();
    }
    
    try {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
        FROM email_priority_queue");
        $stats = $stmt->fetch();
        $log_messages[] = "Queue stats - Total: {$stats['total']}, Pending: {$stats['pending']}, Sent: {$stats['sent']}, Failed: {$stats['failed']}";
    } catch (Exception $e) {
        // Queue table may not exist yet
    }
    
    $execution_time = round(microtime(true) - $start_time, 2);
    $log_messages[] = "Execution time: {$execution_time} seconds";
    
    $log_output = date('Y-m-d H:i:s') . " - Email queue processing completed:\n";
    foreach ($log_messages as $message) {
        $log_output .= "  - {$message}\n";
    }
    
    $log_file = __DIR__ . '/../logs/cron_email_queue.log';
    $log_dir = dirname($log_file);
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    file_put_contents($log_file, $log_output, FILE_APPEND);
    
    echo $log_output;
    
} catch (Exception $e) {
    $error_message = date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    
    $log_file = __DIR__ . '/../logs/cron_email_queue.log';
    $log_dir = dirname($log_file);
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    file_put_contents($log_file, $error_message, FILE_APPEND);
    
    echo $error_message;
    exit(1);
}
