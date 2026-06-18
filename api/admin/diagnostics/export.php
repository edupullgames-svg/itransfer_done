<?php
/**
 * Admin API: Export Diagnostics Report
 * GET /api/admin/diagnostics/export.php
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../middleware/rate-limit.php';

// Rate limit: 10 requests per minute
RateLimiter::check('admin_diagnostics_export', 10, 60);

// Admin authentication required
$auth = new Auth($pdo);
if (!$auth->isLoggedIn() || $auth->getRole() !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    // Collect system diagnostics
    $diagnostics = [];
    
    // 1. Database Stats
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM users) as total_users,
            (SELECT COUNT(*) FROM users WHERE approval_status = 'pending') as pending_users,
            (SELECT COUNT(*) FROM users WHERE is_banned = 1) as banned_users,
            (SELECT COUNT(*) FROM transfer_requests WHERE status = 'active') as active_transfers,
            (SELECT COUNT(*) FROM payments WHERE status = 'pending') as pending_payments,
            (SELECT COUNT(*) FROM escrow_offers WHERE status = 'pending') as pending_escrow,
            (SELECT COUNT(*) FROM notifications WHERE is_read = 0) as unread_notifications
    ");
    $diagnostics['database'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 2. System Info
    $diagnostics['system'] = [
        'php_version' => phpversion(),
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'date' => date('Y-m-d H:i:s'),
        'timezone' => date_default_timezone_get()
    ];
    
    // 3. Database Connection
    $diagnostics['database_connection'] = [
        'host' => DB_HOST,
        'database' => DB_NAME,
        'connected' => $pdo ? true : false,
        'version' => $pdo->query('SELECT VERSION()')->fetchColumn()
    ];
    
    // 4. Email Configuration
    $stmt = $pdo->query("SELECT * FROM settings WHERE category = 'email'");
    $emailSettings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $diagnostics['email_config'] = array_column($emailSettings, 'value', 'setting_key');
    
    // 5. Recent Errors (last 24 hours)
    $logFile = __DIR__ . '/../../../logs/app_errors.log';
    if (file_exists($logFile)) {
        $errors = file($logFile);
        $recentErrors = array_slice(array_reverse($errors), 0, 50);
        $diagnostics['recent_errors'] = array_map('trim', $recentErrors);
    }
    
    // 6. Performance Metrics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_requests,
            AVG(attempts) as avg_attempts,
            MAX(last_attempt_at) as last_activity
        FROM rate_limits
        WHERE last_attempt_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $diagnostics['performance'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 7. Email Campaign Stats
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_campaigns,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_campaigns,
            (SELECT COUNT(*) FROM email_recipients WHERE sent_at IS NOT NULL) as emails_sent,
            (SELECT COUNT(*) FROM email_recipients WHERE opened_at IS NOT NULL) as emails_opened,
            (SELECT COUNT(*) FROM email_priority_queue WHERE status = 'pending') as queue_pending
        FROM email_campaigns
    ");
    $diagnostics['email_campaigns'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Generate filename
    $filename = 'itransfer_diagnostics_' . date('Ymd_His') . '.json';
    
    // Set headers for download
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');
    
    // Output JSON
    echo json_encode($diagnostics, JSON_PRETTY_PRINT);
    
    // Log the export
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address, created_at)
        VALUES (:user_id, 'export_diagnostics', :details, :ip, NOW())
    ");
    $stmt->execute([
        ':user_id' => $auth->getUserId(),
        ':details' => json_encode(['filename' => $filename]),
        ':ip' => $_SERVER['REMOTE_ADDR']
    ]);
    
} catch (Exception $e) {
    error_log("Export diagnostics error: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to export diagnostics: ' . $e->getMessage()
    ]);
}
