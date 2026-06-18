<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/NotificationService.php';
require_once __DIR__ . '/../includes/EmailService.php';

// Run only from CLI or with secret token
if (php_sapi_name() !== 'cli') {
    if (!isset($_GET['token']) || $_GET['token'] !== getenv('CRON_SECRET_TOKEN')) {
        http_response_code(403);
        die('Unauthorized');
    }
}

echo "Starting scheduled broadcasts check...\n";

try {
    // Find broadcasts that should be sent
    $stmt = $pdo->prepare("
        SELECT * FROM scheduled_broadcasts 
        WHERE status = 'pending' 
        AND scheduled_at <= NOW()
        ORDER BY scheduled_at ASC
        LIMIT 10
    ");
    $stmt->execute();
    $broadcasts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($broadcasts) . " broadcasts to send\n";
    
    foreach ($broadcasts as $broadcast) {
        echo "Processing broadcast ID: {$broadcast['id']}\n";
        
        try {
            $pdo->beginTransaction();
            
            // Update status to sending
            $stmt = $pdo->prepare("UPDATE scheduled_broadcasts SET status = 'sending' WHERE id = ?");
            $stmt->execute([$broadcast['id']]);
            
            // Get target users
            $sql = "SELECT id, name, email FROM users WHERE 1=1";
            
            if ($broadcast['target_role'] !== 'all') {
                if ($broadcast['target_role'] === 'premium') {
                    $sql .= " AND subscription_plan = 'premium'";
                } elseif ($broadcast['target_role'] === 'standard') {
                    $sql .= " AND subscription_plan = 'standard'";
                } elseif ($broadcast['target_role'] === 'free') {
                    $sql .= " AND subscription_plan = 'free'";
                } elseif ($broadcast['target_role'] === 'pending') {
                    $sql .= " AND approval_status = 'pending'";
                } else {
                    $sql .= " AND role = ?";
                }
            }
            
            $stmt = $pdo->prepare($sql);
            if ($broadcast['target_role'] !== 'all' && !in_array($broadcast['target_role'], ['premium', 'standard', 'free', 'pending'])) {
                $stmt->execute([$broadcast['target_role']]);
            } else {
                $stmt->execute();
            }
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $notificationsSent = 0;
            $emailsSent = 0;
            
            // Send notifications
            foreach ($users as $user) {
                try {
                    // Create in-app notification
                    $stmt = $pdo->prepare("
                        INSERT INTO notifications (user_id, type, title, message, created_at)
                        VALUES (?, 'broadcast', ?, ?, NOW())
                    ");
                    $stmt->execute([$user['id'], $broadcast['title'], $broadcast['message']]);
                    $notificationsSent++;
                    
                    // Send email if enabled
                    if ($broadcast['send_email']) {
                        $emailService = new EmailService();
                        if ($emailService->sendBroadcastEmail($user['email'], $user['name'], $broadcast['title'], $broadcast['message'])) {
                            $emailsSent++;
                        }
                    }
                } catch (Exception $e) {
                    error_log("Failed to send to user {$user['id']}: " . $e->getMessage());
                }
            }
            
            // Update broadcast status
            $stmt = $pdo->prepare("
                UPDATE scheduled_broadcasts 
                SET status = 'sent', 
                    sent_at = NOW(), 
                    notifications_sent = ?,
                    emails_sent = ?
                WHERE id = ?
            ");
            $stmt->execute([$notificationsSent, $emailsSent, $broadcast['id']]);
            
            $pdo->commit();
            
            echo "Sent {$notificationsSent} notifications and {$emailsSent} emails\n";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            
            // Update broadcast with error
            $stmt = $pdo->prepare("
                UPDATE scheduled_broadcasts 
                SET status = 'failed', error_message = ? 
                WHERE id = ?
            ");
            $stmt->execute([$e->getMessage(), $broadcast['id']]);
            
            error_log("Broadcast {$broadcast['id']} failed: " . $e->getMessage());
            echo "FAILED: " . $e->getMessage() . "\n";
        }
    }
    
    echo "Scheduled broadcasts check completed\n";
    
} catch (Exception $e) {
    error_log("Scheduled broadcasts cron error: " . $e->getMessage());
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
