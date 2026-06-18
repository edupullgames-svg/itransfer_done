<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user = getCurrentUser();
if (!in_array($user['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

try {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $limit = min($limit, 100); // Max 100 logs
    
    $logs = [];
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                to_email as recipient,
                subject,
                transport as type,
                status,
                smtp_response as error_message,
                DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as timestamp
            FROM email_delivery_log
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format for display
        $logs = array_map(function($log) {
            return [
                'type' => strtoupper($log['type'] ?? 'EMAIL'),
                'message' => ($log['status'] === 'sent' ? '✓ ' : '✗ ') . 
                           'Email to ' . $log['recipient'] . ': ' . $log['subject'],
                'timestamp' => $log['timestamp']
            ];
        }, $logs);
        
    } catch (PDOException $e) {
        // Try old email_logs table
        $stmt = $pdo->prepare("
            SELECT 
                recipient,
                subject,
                status,
                error_message,
                DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as timestamp
            FROM email_logs
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format for display
        $logs = array_map(function($log) {
            return [
                'type' => 'EMAIL',
                'message' => ($log['status'] === 'sent' ? '✓ ' : '✗ ') . 
                           'Email to ' . $log['recipient'] . ': ' . $log['subject'],
                'timestamp' => $log['timestamp']
            ];
        }, $logs);
    }
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'count' => count($logs)
    ]);
    
} catch (PDOException $e) {
    error_log('[v0] Email logs error: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'logs' => []
    ]);
}
