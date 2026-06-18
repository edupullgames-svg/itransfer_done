<?php
/**
 * Admin Delete User API
 * Alternative endpoint with CSRF protection - FIXED version
 */

ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
ini_set('error_log', __DIR__ . '/../../error.log');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function sendJson($data, $code = 200) {
    while (ob_get_level()) ob_end_clean();
    http_response_code($code);
    echo json_encode($data);
    exit;
}

try {
    ob_start();
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/CSRF.php';
    require_once __DIR__ . '/../../includes/ActivityLogger.php';
    ob_end_clean();

    if (!Auth::check()) {
        sendJson(['success' => false, 'message' => 'Unauthorized'], 401);
    }
    
    $currentUser = Auth::user();
    if (!in_array($currentUser['role'], ['admin', 'super_admin'])) {
        sendJson(['success' => false, 'message' => 'Admin access required'], 403);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    
    $csrfToken = $data['csrf_token'] ?? '';
    if (!CSRF::validate($csrfToken)) {
        sendJson(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.'], 403);
    }
    
    $userId = $data['id'] ?? $data['user_id'] ?? null;

    if (!$userId) {
        sendJson(['success' => false, 'message' => 'User ID is required'], 400);
    }

    if ($userId == $_SESSION['user_id']) {
        sendJson(['success' => false, 'message' => 'You cannot delete yourself'], 400);
    }

    $stmt = $pdo->prepare("SELECT id, role, name, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        sendJson(['success' => false, 'message' => 'User not found'], 404);
    }
    
    if ($user['role'] === 'admin' && $currentUser['role'] !== 'super_admin') {
        sendJson(['success' => false, 'message' => 'Cannot delete admin users'], 403);
    }

    $oldValue = json_encode(['name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']]);

    $pdo->beginTransaction();
    
    try {
        
        // Delete all related records
        $pdo->prepare("DELETE FROM match_scores WHERE user_a_id = ? OR user_b_id = ?")->execute([$userId, $userId]);
        $pdo->prepare("DELETE FROM subscriptions WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM profiles WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$userId, $userId]);
        $pdo->prepare("DELETE FROM transfer_requests WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM payments WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM adverts WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ?")->execute([$userId]);
        // </CHANGE>
        
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        ActivityLogger::log($pdo, $currentUser['id'], 'user_delete', 'user', $userId, $oldValue, json_encode(['deleted' => true]));
        
        $pdo->commit();
        
        $newCsrfToken = CSRF::generate();
        
        sendJson([
            'success' => true, 
            'message' => 'User deleted successfully', 
            'csrf_token' => $newCsrfToken
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("User deletion failed (CSRF endpoint) for user_id=$userId: " . $e->getMessage());
        throw $e;
        // </CHANGE>
    }

} catch (PDOException $e) {
    error_log("Delete user error: " . $e->getMessage());
    sendJson(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
} catch (Exception $e) {
    error_log("Delete user error: " . $e->getMessage());
    sendJson(['success' => false, 'message' => 'Server error'], 500);
}
