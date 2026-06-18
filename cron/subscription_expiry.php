<?php
/**
 * Subscription Expiry Cron Job
 * Run daily: 0 0 * * * php /path/to/cron/subscription_expiry.php
 * 
 * - Sends expiry reminder emails (7 days, 3 days, 1 day before)
 * - Marks expired subscriptions
 * - Sends expired notifications
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !defined('CRON_RUNNING')) {
    http_response_code(403);
    die('This script can only be run from command line');
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';

$emailService = new EmailService($pdo);
$processed = 0;
$errors = 0;

echo "[" . date('Y-m-d H:i:s') . "] Starting subscription expiry check...\n";

try {
    // 1. Send expiry reminders (7, 3, 1 days before)
    $reminderDays = [7, 3, 1];
    
    foreach ($reminderDays as $days) {
        $targetDate = date('Y-m-d', strtotime("+{$days} days"));
        
        $stmt = $pdo->prepare("
            SELECT s.*, u.name, u.email 
            FROM subscriptions s
            JOIN users u ON s.user_id = u.id
            WHERE s.status = 'active'
            AND DATE(s.end_date) = ?
            AND s.plan IN ('standard', 'premium', 'ultimate')
            AND u.email_notifications = 1
        ");
        $stmt->execute([$targetDate]);
        $expiringUsers = $stmt->fetchAll();
        
        foreach ($expiringUsers as $user) {
            try {
                $emailService->sendSubscriptionExpiringSoon(
                    $user['email'],
                    $user['name'],
                    $user['plan'],
                    $user['end_date']
                );
                
                // Create notification
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, type, created_at)
                    VALUES (?, ?, ?, 'warning', NOW())
                ");
                $stmt->execute([
                    $user['user_id'],
                    'Subscription Expiring Soon',
                    "Your {$user['plan']} subscription expires in {$days} day(s). Renew now to avoid interruption."
                ]);
                
                $processed++;
                echo "  Sent {$days}-day reminder to {$user['email']}\n";
            } catch (Exception $e) {
                $errors++;
                error_log("Expiry reminder error for user {$user['user_id']}: " . $e->getMessage());
            }
        }
    }
    
    // 2. Mark expired subscriptions
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'expired' 
        WHERE status = 'active' 
        AND end_date IS NOT NULL 
        AND end_date < CURDATE()
    ");
    $stmt->execute();
    $expiredCount = $stmt->rowCount();
    
    if ($expiredCount > 0) {
        echo "  Marked {$expiredCount} subscriptions as expired\n";
        
        // Get newly expired subscriptions to send notifications
        $stmt = $pdo->prepare("
            SELECT s.*, u.name, u.email 
            FROM subscriptions s
            JOIN users u ON s.user_id = u.id
            WHERE s.status = 'expired'
            AND DATE(s.end_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
        ");
        $stmt->execute();
        $justExpired = $stmt->fetchAll();
        
        foreach ($justExpired as $user) {
            try {
                $emailService->sendSubscriptionExpired($user['email'], $user['name'], $user['plan']);
                
                // Update user's plan to free
                $stmt = $pdo->prepare("
                    UPDATE users SET selected_package = 'free', subscription_plan = 'free' 
                    WHERE id = ?
                ");
                $stmt->execute([$user['user_id']]);
                
                $processed++;
            } catch (Exception $e) {
                $errors++;
                error_log("Expiry notification error: " . $e->getMessage());
            }
        }
    }
    
    // 3. Process email queue
    $queueProcessed = $emailService->processQueue(100);
    echo "  Processed {$queueProcessed} queued emails\n";
    
} catch (Exception $e) {
    error_log("Subscription expiry cron error: " . $e->getMessage());
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "[" . date('Y-m-d H:i:s') . "] Completed. Processed: {$processed}, Errors: {$errors}\n";
