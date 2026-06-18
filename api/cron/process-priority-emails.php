<?php
/**
 * Priority Email Processor
 * Processes critical and high priority emails immediately
 * 
 * Can be called:
 * 1. Via cron every minute: * * * * * php /path/to/api/cron/process-priority-emails.php
 * 2. Via webhook after important events
 * 3. Manually for testing
 */

// Allow both CLI and authenticated web access
if (php_sapi_name() !== 'cli') {
    // Validate cron key for web access
    $cronKey = $_GET['cron_key'] ?? $_SERVER['HTTP_X_CRON_KEY'] ?? '';
    $validKey = 'itransfer_priority_email_2025'; // Change this to a secure key
    
    if ($cronKey !== $validKey) {
        http_response_code(403);
        die(json_encode(['error' => 'Invalid cron key']));
    }
    
    header('Content-Type: application/json');
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/EmailService.php';

$startTime = microtime(true);
$results = [
    'processed' => 0,
    'sent' => 0,
    'failed' => 0,
    'execution_time' => 0
];

try {
    $emailService = new EmailService($pdo);
    
    // Process critical emails first (unlimited)
    $stmt = $pdo->prepare("
        SELECT * FROM email_queue 
        WHERE status = 'pending' 
        AND priority = 'critical'
        AND attempts < 5
        ORDER BY created_at ASC
    ");
    $stmt->execute();
    $criticalEmails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Then process high priority (max 20)
    $stmt = $pdo->prepare("
        SELECT * FROM email_queue 
        WHERE status = 'pending' 
        AND priority = 'high'
        AND attempts < 3
        ORDER BY created_at ASC
        LIMIT 20
    ");
    $stmt->execute();
    $highEmails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $allEmails = array_merge($criticalEmails, $highEmails);
    $results['processed'] = count($allEmails);
    
    foreach ($allEmails as $email) {
        try {
            $data = json_decode($email['data'] ?? '{}', true) ?: [];
            
            // Mark as sending
            $pdo->prepare("UPDATE email_queue SET status = 'sending' WHERE id = ?")->execute([$email['id']]);
            
            $sent = $emailService->send(
                $email['to_email'],
                $email['subject'],
                $email['template'],
                $data
            );
            
            if ($sent) {
                $pdo->prepare("
                    UPDATE email_queue 
                    SET status = 'sent', sent_at = NOW(), attempts = attempts + 1
                    WHERE id = ?
                ")->execute([$email['id']]);
                $results['sent']++;
            } else {
                throw new Exception('Send returned false');
            }
            
        } catch (Exception $e) {
            $maxAttempts = $email['priority'] === 'critical' ? 5 : 3;
            $newAttempts = ($email['attempts'] ?? 0) + 1;
            $newStatus = $newAttempts >= $maxAttempts ? 'failed' : 'pending';
            
            $pdo->prepare("
                UPDATE email_queue 
                SET status = ?, attempts = ?, error_message = ?
                WHERE id = ?
            ")->execute([$newStatus, $newAttempts, $e->getMessage(), $email['id']]);
            
            $results['failed']++;
            error_log("[PriorityEmail] Failed for {$email['to_email']}: " . $e->getMessage());
        }
        
        // Small delay between emails
        usleep(100000); // 100ms
    }
    
} catch (Exception $e) {
    error_log("[PriorityEmail] Fatal error: " . $e->getMessage());
    $results['error'] = $e->getMessage();
}

$results['execution_time'] = round(microtime(true) - $startTime, 3);

if (php_sapi_name() === 'cli') {
    echo "[" . date('Y-m-d H:i:s') . "] Priority emails processed: {$results['processed']}, Sent: {$results['sent']}, Failed: {$results['failed']}\n";
} else {
    echo json_encode($results);
}
