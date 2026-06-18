<?php
/**
 * User TODOs Management API
 * Create, update, and delete admin TODO items for users
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

try {
    $admin = requireAdminAccess();
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'POST':
            // Create new TODO
            $data = json_decode(file_get_contents('php://input'), true);
            $userId = $data['user_id'] ?? null;
            $title = $data['title'] ?? null;
            $description = $data['description'] ?? '';
            $dueDate = $data['due_date'] ?? null;
            
            if (!$userId || !$title) {
                jsonResponse(false, 'User ID and title are required', [], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO admin_todos (user_id, title, description, due_date, admin_id, status, created_at)
                VALUES (?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$userId, $title, $description, $dueDate, $admin['id']]);
            
            jsonResponse(true, 'TODO added successfully', ['id' => $pdo->lastInsertId()]);
            break;
            
        case 'PATCH':
            // Toggle TODO status
            $data = json_decode(file_get_contents('php://input'), true);
            $todoId = $data['todo_id'] ?? null;
            
            if (!$todoId) {
                jsonResponse(false, 'TODO ID is required', [], 400);
            }
            
            $stmt = $pdo->prepare("
                UPDATE admin_todos 
                SET status = CASE WHEN status = 'pending' THEN 'completed' ELSE 'pending' END,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$todoId]);
            
            jsonResponse(true, 'TODO status updated');
            break;
            
        case 'DELETE':
            // Delete TODO
            $data = json_decode(file_get_contents('php://input'), true);
            $todoId = $data['todo_id'] ?? null;
            
            if (!$todoId) {
                jsonResponse(false, 'TODO ID is required', [], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM admin_todos WHERE id = ?");
            $stmt->execute([$todoId]);
            
            jsonResponse(true, 'TODO deleted successfully');
            break;
            
        default:
            jsonResponse(false, 'Method not allowed', [], 405);
    }
    
} catch (Exception $e) {
    error_log("User TODOs API Error: " . $e->getMessage());
    jsonResponse(false, 'Failed to process request: ' . $e->getMessage(), [], 500);
}
