<?php
/**
 * Admin Process Email Queue API
 * Sends pending emails from the queue
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

header('Content-Type: application/json');

requireLogin();
$currentUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get pending emails (batch of 50)
    $stmt = $pdo->prepare("
        SELECT * FROM email_queue 
        WHERE status = 'pending' 
        ORDER BY created_at ASC 
        LIMIT 50
    ");
    $stmt->execute();
    $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($emails)) {
        echo json_encode(['success' => true, 'message' => 'No pending emails to process', 'sent' => 0]);
        exit;
    }
    
    $emailService = class_exists('EmailService') ? new EmailService($pdo) : null;
    $sent = 0;
    $failed = 0;
    
    foreach ($emails as $email) {
        try {
            if ($emailService) {
                $emailService->sendEmail($email['recipient_email'], $email['subject'], $email['body']);
            }
            
            // Mark as sent
            $stmt = $pdo->prepare("UPDATE email_queue SET status = 'sent', sent_at = NOW() WHERE id = ?");
            $stmt->execute([$email['id']]);
            $sent++;
        } catch (Exception $e) {
            // Mark as failed
            $stmt = $pdo->prepare("UPDATE email_queue SET status = 'failed', error_message = ? WHERE id = ?");
            $stmt->execute([$e->getMessage(), $email['id']]);
            $failed++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Processed: $sent sent, $failed failed",
        'sent' => $sent,
        'failed' => $failed
    ]);
    
} catch (Exception $e) {
    error_log("Process queue error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
