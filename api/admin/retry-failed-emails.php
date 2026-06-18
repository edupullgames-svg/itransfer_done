<?php
/**
 * Retry Failed Emails API
 * Handles bulk retry, single retry, and cleanup operations
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

header('Content-Type: application/json');

try {
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not authenticated']);
        exit;
    }
    
    $user = getCurrentUser();
    if (!in_array($user['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Insufficient permissions']);
        exit;
    }
    
    global $pdo;
    $emailService = new EmailService($pdo);
    
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'retry_all':
            // Reset all failed emails to pending and reset attempts
            $stmt = $pdo->prepare("
                UPDATE email_queue 
                SET status = 'pending', attempts = 0, error_message = NULL 
                WHERE status = 'failed'
            ");
            $stmt->execute();
            $retried = $stmt->rowCount();
            
            echo json_encode([
                'success' => true,
                'retried' => $retried,
                'message' => "Reset $retried failed emails to pending. They will be processed by the cron job."
            ]);
            break;
            
        case 'retry_timeouts':
            // Retry only timeout errors
            $stmt = $pdo->prepare("
                UPDATE email_queue 
                SET status = 'pending', attempts = 0, error_message = NULL 
                WHERE status = 'failed' 
                AND (error_message LIKE '%timeout%' OR error_message LIKE '%timed out%')
            ");
            $stmt->execute();
            $retried = $stmt->rowCount();
            
            echo json_encode([
                'success' => true,
                'retried' => $retried,
                'message' => "Reset $retried timeout errors to pending"
            ]);
            break;
            
        case 'reset_attempts':
            // Reset attempt counters
            $stmt = $pdo->prepare("
                UPDATE email_queue 
                SET attempts = 0 
                WHERE status = 'failed'
            ");
            $stmt->execute();
            $updated = $stmt->rowCount();
            
            echo json_encode([
                'success' => true,
                'updated' => $updated,
                'message' => "Reset attempt counters for $updated failed emails"
            ]);
            break;
            
        case 'clear_old':
            // Delete failed emails older than 30 days
            $stmt = $pdo->prepare("
                DELETE FROM email_queue 
                WHERE status = 'failed' 
                AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
            $stmt->execute();
            $deleted = $stmt->rowCount();
            
            echo json_encode([
                'success' => true,
                'deleted' => $deleted,
                'message' => "Deleted $deleted old failed emails"
            ]);
            break;
            
        case 'retry_single':
            // Retry a single email immediately
            $emailId = $input['email_id'] ?? 0;
            
            $stmt = $pdo->prepare("
                SELECT * FROM email_queue WHERE id = ?
            ");
            $stmt->execute([$emailId]);
            $email = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$email) {
                throw new Exception('Email not found');
            }
            
            $data = json_decode($email['data'] ?? '{}', true) ?: [];
            $result = $emailService->send(
                $email['recipient'],
                $email['subject'],
                $email['template'],
                $data
            );
            
            if ($result['delivered']) {
                // Mark as sent
                $stmt = $pdo->prepare("
                    UPDATE email_queue 
                    SET status = 'sent', processed_at = NOW(), error_message = NULL 
                    WHERE id = ?
                ");
                $stmt->execute([$emailId]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Email sent successfully',
                    'method' => $result['method']
                ]);
            } else {
                // Update with new error
                $stmt = $pdo->prepare("
                    UPDATE email_queue 
                    SET attempts = attempts + 1, error_message = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$result['message'], $emailId]);
                
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to send: ' . $result['message']
                ]);
            }
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    error_log('[RETRY_FAILED_EMAILS] Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
