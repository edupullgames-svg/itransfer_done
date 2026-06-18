<?php
/**
 * Cron Job: Process Email Queue
 * Run every 5 minutes: */5 * * * * php /path/to/admin/cron/process-email-queue.php
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !defined('CRON_RUN')) {
    die('This script can only be run from command line');
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/EmailService.php';

echo "[" . date('Y-m-d H:i:s') . "] Starting email queue processor...\n";

try {
    // Get pending emails from priority queue (max 50 per run to avoid timeout)
    $stmt = $pdo->prepare("
        SELECT * FROM email_priority_queue 
        WHERE status = 'pending' AND attempts < 3
        ORDER BY priority DESC, created_at ASC
        LIMIT 50
    ");
    $stmt->execute();
    $queue = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($queue)) {
        echo "No pending emails in queue.\n";
        exit(0);
    }
    
    echo "Found " . count($queue) . " pending emails.\n";
    
    $emailService = new EmailService($pdo);
    $sent = 0;
    $failed = 0;
    
    foreach ($queue as $item) {
        echo "Processing email to {$item['recipient_email']}... ";
        
        try {
            // Send email using sendRaw for HTML content
            $success = $emailService->sendRaw(
                $item['recipient_email'], 
                $item['subject'], 
                $item['body_html']
            );
            
            if ($success) {
                // Update queue status
                $updateStmt = $pdo->prepare("
                    UPDATE email_priority_queue 
                    SET status = 'sent', sent_at = NOW(), attempts = attempts + 1
                    WHERE id = :id
                ");
                $updateStmt->execute([':id' => $item['id']]);
                
                // Update campaign recipient if exists
                if (!empty($item['campaign_id'])) {
                    $recipientStmt = $pdo->prepare("
                        UPDATE email_recipients 
                        SET sent_at = NOW(), status = 'sent'
                        WHERE campaign_id = :campaign_id AND email = :email
                    ");
                    $recipientStmt->execute([
                        ':campaign_id' => $item['campaign_id'],
                        ':email' => $item['recipient_email']
                    ]);
                }
                
                $sent++;
                echo "SENT\n";
            } else {
                throw new Exception('EmailService returned false');
            }
            
        } catch (Exception $e) {
            // Update with error
            $updateStmt = $pdo->prepare("
                UPDATE email_priority_queue 
                SET attempts = attempts + 1, 
                    error_message = :error,
                    status = CASE WHEN attempts >= 2 THEN 'failed' ELSE 'pending' END,
                    next_retry_at = DATE_ADD(NOW(), INTERVAL (attempts + 1) * 5 MINUTE)
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':id' => $item['id'],
                ':error' => $e->getMessage()
            ]);
            
            $failed++;
            echo "FAILED: " . $e->getMessage() . "\n";
        }
        
        // Small delay to avoid overwhelming mail server
        usleep(100000); // 0.1 second
    }
    
    echo "\n[" . date('Y-m-d H:i:s') . "] Completed. Sent: $sent, Failed: $failed\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
