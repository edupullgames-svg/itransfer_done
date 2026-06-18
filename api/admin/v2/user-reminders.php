<?php
/**
 * User Reminders Management API
 * Create and delete admin reminders for users
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

try {
    $admin = requireAdminAccess();
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'POST':
            // Create new reminder
            $data = json_decode(file_get_contents('php://input'), true);
            $userId = $data['user_id'] ?? null;
            $title = $data['title'] ?? null;
            $message = $data['message'] ?? '';
            $remindAt = $data['remind_at'] ?? null;
            
            if (!$userId || !$title || !$remindAt) {
                jsonResponse(false, 'User ID, title, and remind date are required', [], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO admin_reminders (user_id, title, message, remind_at, admin_id, status, created_at)
                VALUES (?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$userId, $title, $message, $remindAt, $admin['id']]);
            
            jsonResponse(true, 'Reminder added successfully', ['id' => $pdo->lastInsertId()]);
            break;
            
        case 'DELETE':
            // Delete reminder
            $data = json_decode(file_get_contents('php://input'), true);
            $reminderId = $data['reminder_id'] ?? null;
            
            if (!$reminderId) {
                jsonResponse(false, 'Reminder ID is required', [], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM admin_reminders WHERE id = ?");
            $stmt->execute([$reminderId]);
            
            jsonResponse(true, 'Reminder deleted successfully');
            break;
            
        default:
            jsonResponse(false, 'Method not allowed', [], 405);
    }
    
} catch (Exception $e) {
    error_log("User Reminders API Error: " . $e->getMessage());
    jsonResponse(false, 'Failed to process request: ' . $e->getMessage(), [], 500);
}
