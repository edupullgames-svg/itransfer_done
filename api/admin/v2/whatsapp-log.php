<?php
/**
 * WhatsApp Log Message API
 * Logs WhatsApp messages sent via wa.me links
 * Method: POST
 * 
 * FIXED: HTTP 500 error - proper error handling
 */

require_once __DIR__ . '/../../../config.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log("[WhatsApp Log] CRITICAL - PDO connection not available");
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Database connection error',
        'error_code' => 'DB_CONNECTION_FAILED'
    ]);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

try {
    if (!function_exists('requireAdminAccess')) {
        throw new Exception('System configuration error: Missing authentication function');
    }
    
    $admin = requireAdminAccess();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonResponse(false, 'Invalid JSON: ' . json_last_error_msg(), [], 400);
    }
    
    $userId = isset($data['user_id']) ? filter_var($data['user_id'], FILTER_VALIDATE_INT) : null;
    $template = $data['template'] ?? $data['template_id'] ?? 'unknown';
    $message = $data['message'] ?? null;
    
    if (!$userId || !$message) {
        jsonResponse(false, 'User ID and message required', [], 400);
    }
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'whatsapp_log'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO whatsapp_log 
            (user_id, admin_id, template_id, message, sent_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $admin['id'], $template, $message]);
    } else {
        error_log("[WhatsApp Log] whatsapp_log table not found - skipping log entry");
    }
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'admin_activity_log'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity_log 
            (admin_id, target_user_id, action_type, entity_type, description, created_at)
            VALUES (?, ?, 'whatsapp_sent', 'user', ?, NOW())
        ");
        $stmt->execute([
            $admin['id'], 
            $userId, 
            "Sent WhatsApp message using template: $template"
        ]);
    } else {
        error_log("[WhatsApp Log] admin_activity_log table not found - skipping activity log");
    }
    
    error_log("[WhatsApp Log] Message logged successfully for user $userId by admin {$admin['id']}");
    
    jsonResponse(true, 'Message logged successfully', [
        'logged_at' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("[WhatsApp Log] Error: " . $e->getMessage());
    error_log("[WhatsApp Log] Stack trace: " . $e->getTraceAsString());
    
    if (function_exists('jsonResponse')) {
        jsonResponse(false, 'Failed to log message: ' . $e->getMessage(), ['error_code' => 'LOG_ERROR'], 500);
    } else {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Failed to log message',
            'error_code' => 'LOG_ERROR'
        ]);
        exit;
    }
}
