<?php
/**
 * Cron Job: Run Scheduled Broadcasts
 * Run every minute: * * * * * php /path/to/admin/cron/run-scheduled-broadcasts.php
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !defined('CRON_RUN')) {
    die('This script can only be run from command line');
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/EmailService.php';

echo "[" . date('Y-m-d H:i:s') . "] Checking for scheduled broadcasts...\n";

try {
    // Get pending scheduled broadcasts that are due
    $stmt = $pdo->prepare("
        SELECT * FROM scheduled_broadcasts 
        WHERE status = 'pending' AND scheduled_at <= NOW()
        ORDER BY scheduled_at ASC
        LIMIT 5
    ");
    $stmt->execute();
    $broadcasts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($broadcasts)) {
        echo "No scheduled broadcasts due.\n";
        exit(0);
    }
    
    echo "Found " . count($broadcasts) . " broadcasts to process.\n";
    
    $emailService = new EmailService($pdo);
    
    foreach ($broadcasts as $broadcast) {
        echo "\nProcessing broadcast: {$broadcast['title']}\n";
        
        // Mark as processing to prevent duplicate runs
        $pdo->prepare("UPDATE scheduled_broadcasts SET status = 'processing' WHERE id = :id")
            ->execute([':id' => $broadcast['id']]);
        
        try {
            // Get target users
            $targetRole = $broadcast['target_role'];
            $query = "SELECT id, email, name FROM users WHERE status = 'active'";
            
            if ($targetRole !== 'all') {
                $query .= " AND (subscription_plan = :role OR selected_package = :role)";
                $userStmt = $pdo->prepare($query);
                $userStmt->execute([':role' => $targetRole]);
            } else {
                $userStmt = $pdo->query($query);
            }
            $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "Target users: " . count($users) . "\n";
            
            $notificationsSent = 0;
            $emailsSent = 0;
            $errors = [];
            
            foreach ($users as $user) {
                // Send in-app notification
                try {
                    $notifStmt = $pdo->prepare("
                        INSERT INTO notifications (user_id, type, title, message, created_at)
                        VALUES (:user_id, 'admin_broadcast', :title, :message, NOW())
                    ");
                    $notifStmt->execute([
                        ':user_id' => $user['id'],
                        ':title' => $broadcast['title'],
                        ':message' => $broadcast['message']
                    ]);
                    $notificationsSent++;
                } catch (Exception $e) {
                    $errors[] = "Notification failed for user {$user['id']}: " . $e->getMessage();
                }
                
                // Send email if enabled
                if ($broadcast['send_email'] && !empty($user['email'])) {
                    try {
                        $sent = $emailService->sendBroadcast(
                            $user['email'],
                            $user['name'] ?? 'User',
                            $broadcast['title'],
                            $broadcast['message']
                        );
                        if ($sent) {
                            $emailsSent++;
                        }
                    } catch (Exception $e) {
                        $errors[] = "Email failed for {$user['email']}: " . $e->getMessage();
                    }
                }
            }
            
            // Update broadcast status
            $updateStmt = $pdo->prepare("
                UPDATE scheduled_broadcasts 
                SET status = 'sent', 
                    sent_at = NOW(),
                    notifications_sent = :notifs,
                    emails_sent = :emails,
                    error_message = :errors,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':id' => $broadcast['id'],
                ':notifs' => $notificationsSent,
                ':emails' => $emailsSent,
                ':errors' => empty($errors) ? null : implode('; ', array_slice($errors, 0, 5))
            ]);
            
            echo "Notifications sent: $notificationsSent\n";
            echo "Emails sent: $emailsSent\n";
            if (!empty($errors)) {
                echo "Errors: " . count($errors) . "\n";
            }
            
        } catch (Exception $e) {
            // Mark as failed
            $pdo->prepare("
                UPDATE scheduled_broadcasts 
                SET status = 'failed', error_message = :error, updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':id' => $broadcast['id'],
                ':error' => $e->getMessage()
            ]);
            
            echo "FAILED: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n[" . date('Y-m-d H:i:s') . "] Scheduled broadcasts processing complete.\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
