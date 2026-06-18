<?php
/**
 * Real-Time Email Trigger
 * This script can be called immediately after important events to process emails
 * 
 * Usage:
 * 1. Include and call after important actions:
 *    include_once __DIR__ . '/../cron/realtime_email_trigger.php';
 *    triggerPriorityEmails();
 * 
 * 2. Or via HTTP webhook:
 *    curl -X POST https://yourdomain.com/cron/realtime_email_trigger.php?key=YOUR_KEY
 */

// Standalone execution
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'realtime_email_trigger.php') {
    // Validate access
    if (php_sapi_name() !== 'cli') {
        $key = $_GET['key'] ?? $_POST['key'] ?? '';
        if ($key !== 'itransfer_realtime_2025') { // Change this key
            http_response_code(403);
            die('Unauthorized');
        }
    }
    
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../includes/EmailService.php';
    
    $result = triggerPriorityEmails($pdo);
    
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode($result);
    } else {
        print_r($result);
    }
    exit;
}

/**
 * Trigger immediate processing of priority emails
 */
function triggerPriorityEmails($pdo = null) {
    if (!$pdo) {
        global $pdo;
    }
    
    $results = ['sent' => 0, 'failed' => 0, 'errors' => []];
    
    try {
        require_once __DIR__ . '/../includes/EmailService.php';
        $emailService = new EmailService($pdo);
        
        // Get critical and high priority emails only
        $stmt = $pdo->prepare("
            SELECT * FROM email_queue 
            WHERE status = 'pending' 
            AND priority IN ('critical', 'high')
            AND attempts < 3
            ORDER BY 
                FIELD(priority, 'critical', 'high'),
                created_at ASC
            LIMIT 10
        ");
        $stmt->execute();
        $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($emails as $email) {
            try {
                $data = json_decode($email['data'] ?? '{}', true) ?: [];
                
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
                    throw new Exception('Email service returned false');
                }
                
            } catch (Exception $e) {
                $pdo->prepare("
                    UPDATE email_queue 
                    SET attempts = attempts + 1, error_message = ?
                    WHERE id = ?
                ")->execute([$e->getMessage(), $email['id']]);
                
                $results['failed']++;
                $results['errors'][] = $email['to_email'] . ': ' . $e->getMessage();
            }
        }
        
    } catch (Exception $e) {
        $results['fatal_error'] = $e->getMessage();
    }
    
    return $results;
}
