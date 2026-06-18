<?php
/**
 * Admin API: Clear Diagnostic Logs
 * POST /api/admin/diagnostics/clear-logs.php
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../middleware/rate-limit.php';

header('Content-Type: application/json');

// Rate limit: 10 requests per minute
RateLimiter::check('admin_diagnostics', 10, 60);

// Admin authentication required
$auth = new Auth($pdo);
if (!$auth->isLoggedIn() || $auth->getRole() !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Only POST method allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $cleared = [];
    
    // Clear application error logs
    $logFiles = [
        'logs/app_errors.log' => 'Application Errors',
        'logs/email_errors.log' => 'Email Errors',
        'logs/payment_errors.log' => 'Payment Errors',
        'logs/auth_errors.log' => 'Authentication Errors',
        'logs/cron_errors.log' => 'Cron Job Errors'
    ];
    
    foreach ($logFiles as $file => $description) {
        $fullPath = __DIR__ . '/../../../' . $file;
        if (file_exists($fullPath)) {
            // Backup before clearing
            $backupPath = $fullPath . '.backup.' . date('Ymd_His');
            copy($fullPath, $backupPath);
            
            // Clear the log
            file_put_contents($fullPath, '');
            $cleared[] = $description;
        }
    }
    
    // Clear old diagnostic cache
    $cacheDir = __DIR__ . '/../../../cache/diagnostics';
    if (is_dir($cacheDir)) {
        $files = glob($cacheDir . '/*.json');
        foreach ($files as $file) {
            if (filemtime($file) < strtotime('-7 days')) {
                unlink($file);
            }
        }
    }
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address, created_at)
        VALUES (:user_id, 'clear_logs', :details, :ip, NOW())
    ");
    $stmt->execute([
        ':user_id' => $auth->getUserId(),
        ':details' => json_encode(['cleared' => $cleared]),
        ':ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Logs cleared successfully',
        'cleared' => $cleared,
        'count' => count($cleared)
    ]);
    
} catch (Exception $e) {
    error_log("Clear logs error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to clear logs: ' . $e->getMessage()
    ]);
}
