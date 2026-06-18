<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

try {
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'ERROR_CODE: AUTH_001 - User not authenticated']);
        exit;
    }
    
    $user = getCurrentUser();
    if (!in_array($user['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'ERROR_CODE: AUTH_002 - Insufficient permissions']);
        exit;
    }
    
    global $pdo;
    
    if (!$pdo) {
        throw new Exception('ERROR_CODE: DB_001 - Database connection not available');
    }
    
    // Get queue statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'queued' OR status = 'pending' THEN 1 ELSE 0 END) as queued,
            SUM(CASE WHEN status = 'sent' AND DATE(sent_at) = CURDATE() THEN 1 ELSE 0 END) as sent_today,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
        FROM email_queue
    ");
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate success rate
    $totalProcessed = ($stats['sent_today'] ?? 0) + ($stats['failed'] ?? 0);
    $successRate = $totalProcessed > 0 ? round(($stats['sent_today'] / $totalProcessed) * 100, 1) : 0;
    
    // Get recent queue items
    $stmt = $pdo->query("
        SELECT 
            id,
            recipient,
            subject,
            status,
            error_message,
            DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') as created
        FROM email_queue
        ORDER BY created_at DESC
        LIMIT 50
    ");
    
    $queue = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'queued' => $stats['queued'] ?? 0,
            'sent_today' => $stats['sent_today'] ?? 0,
            'failed' => $stats['failed'] ?? 0,
            'success_rate' => $successRate
        ],
        'queue' => $queue
    ]);
    
} catch (PDOException $e) {
    error_log('[EMAIL_QUEUE_STATUS] Database error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'ERROR_CODE: DB_002 - Database query failed',
        'message' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
} catch (Exception $e) {
    error_log('[EMAIL_QUEUE_STATUS] General error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'ERROR_CODE: SYS_001 - System error',
        'message' => $e->getMessage()
    ]);
}
