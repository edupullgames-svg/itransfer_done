<?php
/**
 * Logout API - Handles user logout with proper session cleanup
 */
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $auth = new Auth($pdo);
    $result = $auth->logout();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Location: ' . BASE_PATH . '/');
        exit;
    }
    
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Logout error: " . $e->getMessage());
    
    // Even on error, clear session
    $_SESSION = [];
    session_destroy();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Location: ' . BASE_PATH . '/');
        exit;
    }
    
    echo json_encode(['success' => true, 'message' => 'Logged out']);
}
?>
