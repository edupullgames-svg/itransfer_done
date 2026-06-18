<?php
/**
 * Process Advert Notifications Queue
 * Run this script via CRON every hour: 0 * * * *
 * 
 * Usage: php cron/process-advert-notifications.php
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';

$logFile = __DIR__ . '/../logs/advert-notifications.log';

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
    echo "[{$timestamp}] {$message}\n";
}

try {
    logMessage("Starting advert notification processor...");
    
    $emailService = new EmailService();
    $processedCount = 0;
    $errorCount = 0;
    
    // Get pending notifications
    $stmt = $pdo->query("
        SELECT n.*, a.title as advert_title, a.company_name, a.contact_email, a.end_date, a.duration_days
        FROM advert_notifications n
        INNER JOIN adverts a ON n.advert_id = a.id
        WHERE n.status = 'pending' 
        AND n.scheduled_for <= NOW()
        ORDER BY n.scheduled_for ASC
        LIMIT 100
    ");
    
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    logMessage("Found " . count($notifications) . " pending notifications");
    
    foreach ($notifications as $notification) {
        try {
            $sent = false;
            $errorMessage = null;
            
            switch ($notification['notification_type']) {
                case 'expiring_soon':
                    $daysUntilExpiry = floor((strtotime($notification['end_date']) - time()) / 86400);
                    $emailData = [
                        'company_name' => $notification['company_name'],
                        'advert_title' => $notification['advert_title'],
                        'end_date' => date('F j, Y', strtotime($notification['end_date'])),
                        'days_remaining' => $daysUntilExpiry,
                        'renewal_link' => BASE_PATH . '/campaigns/renew?id=' . $notification['advert_id']
                    ];
                    
                    $sent = $emailService->sendExpiryWarning(
                        $notification['contact_email'],
                        $notification['company_name'],
                        $emailData
                    );
                    break;
                    
                case 'expired':
                    $emailData = [
                        'company_name' => $notification['company_name'],
                        'advert_title' => $notification['advert_title'],
                        'end_date' => date('F j, Y', strtotime($notification['end_date'])),
                        'renewal_link' => BASE_PATH . '/campaigns/renew?id=' . $notification['advert_id']
                    ];
                    
                    $sent = $emailService->sendExpiryNotification(
                        $notification['contact_email'],
                        $notification['company_name'],
                        $emailData
                    );
                    break;
                    
                case 'approved':
                    $emailData = [
                        'company_name' => $notification['company_name'],
                        'advert_title' => $notification['advert_title']
                    ];
                    
                    $sent = $emailService->sendApprovalNotification(
                        $notification['contact_email'],
                        $notification['company_name'],
                        $emailData
                    );
                    break;
                    
                case 'rejected':
                    $emailData = [
                        'company_name' => $notification['company_name'],
                        'advert_title' => $notification['advert_title'],
                        'reason' => $notification['message'] ?? 'Does not meet platform guidelines'
                    ];
                    
                    $sent = $emailService->sendRejectionNotification(
                        $notification['contact_email'],
                        $notification['company_name'],
                        $emailData
                    );
                    break;
                    
                case 'payment_received':
                    $emailData = [
                        'company_name' => $notification['company_name'],
                        'advert_title' => $notification['advert_title'],
                        'amount' => $notification['message'] ?? 'N$0.00'
                    ];
                    
                    $sent = $emailService->sendPaymentConfirmation(
                        $notification['contact_email'],
                        $notification['company_name'],
                        $emailData
                    );
                    break;
                    
                default:
                    $errorMessage = "Unknown notification type: " . $notification['notification_type'];
                    logMessage("Skipping notification #{$notification['id']}: {$errorMessage}");
                    continue 2;
            }
            
            if ($sent) {
                $updateStmt = $pdo->prepare("
                    UPDATE advert_notifications 
                    SET status = 'sent', sent_at = NOW(), attempts = attempts + 1
                    WHERE id = ?
                ");
                $updateStmt->execute([$notification['id']]);
                
                logMessage("Sent {$notification['notification_type']} notification #{$notification['id']} to {$notification['contact_email']}");
                $processedCount++;
            } else {
                throw new Exception("Email service returned false");
            }
            
        } catch (Exception $e) {
            $errorCount++;
            $errorMessage = $e->getMessage();
            logMessage("Error processing notification #{$notification['id']}: {$errorMessage}");
            
            $attempts = (int)$notification['attempts'] + 1;
            $maxAttempts = 3;
            
            if ($attempts >= $maxAttempts) {
                $updateStmt = $pdo->prepare("
                    UPDATE advert_notifications 
                    SET status = 'failed', attempts = ?, error_message = ?
                    WHERE id = ?
                ");
                $updateStmt->execute([$attempts, $errorMessage, $notification['id']]);
                logMessage("Notification #{$notification['id']} marked as failed after {$attempts} attempts");
            } else {
                $updateStmt = $pdo->prepare("
                    UPDATE advert_notifications 
                    SET attempts = ?, error_message = ?, scheduled_for = DATE_ADD(NOW(), INTERVAL 1 HOUR)
                    WHERE id = ?
                ");
                $updateStmt->execute([$attempts, $errorMessage, $notification['id']]);
                logMessage("Notification #{$notification['id']} rescheduled (attempt {$attempts}/{$maxAttempts})");
            }
        }
    }
    
    logMessage("Notification processing complete. Sent: {$processedCount}, Errors: {$errorCount}");
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage());
    exit(1);
}
