<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
try {
    requireAdminAccess();
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $queued = 0;
    $sentToday = 0;
    $failedToday = 0;
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM email_queue WHERE status = 'pending'");
        $queued = $stmt->fetch()['count'] ?? 0;
    } catch (PDOException $e) {
        error_log('email_queue table may not exist: ' . $e->getMessage());
    }
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM email_logs WHERE status = 'sent' AND DATE(created_at) = CURDATE()");
        $sentToday = $stmt->fetch()['count'] ?? 0;
    } catch (PDOException $e) {
        error_log('email_logs table may not exist: ' . $e->getMessage());
    }
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM email_logs WHERE status = 'failed' AND DATE(created_at) = CURDATE()");
        $failedToday = $stmt->fetch()['count'] ?? 0;
    } catch (PDOException $e) {
        error_log('email_logs query failed: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'queued' => $queued,
            'sent_today' => $sentToday,
            'failed_today' => $failedToday
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching stats',
        'error' => $e->getMessage()
    ]);
}
