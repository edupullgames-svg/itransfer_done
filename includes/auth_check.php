<?php
/**
 * Authentication Check Helper
 * Ensures user is logged in and session is valid
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config if not already included
if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/../config.php';
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    // For API requests, return JSON error
    if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required',
            'redirect' => BASE_PATH . '/login'
        ]);
        exit;
    }
    
    // For page requests, redirect to login
    header('Location: ' . BASE_PATH . '/login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Verify user still exists in database
try {
    global $pdo;
    if (!isset($pdo)) {
        require_once __DIR__ . '/../config.php';
    }
    
    $stmt = $pdo->prepare("SELECT id, status, approval_status FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // User no longer exists
        session_destroy();
        header('Location: ' . BASE_PATH . '/login?error=session_invalid');
        exit;
    }
    
    if ($user['status'] !== 'active') {
        // User account is not active
        session_destroy();
        header('Location: ' . BASE_PATH . '/login?error=account_inactive');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Auth check database error: " . $e->getMessage());
    // Allow through if database error - don't lock out users
}

// Check session expiry (8 hours)
$sessionLifetime = 8 * 60 * 60; // 8 hours in seconds
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    session_destroy();
    header('Location: ' . BASE_PATH . '/login?error=session_expired');
    exit;
}

// Update last activity time
$_SESSION['last_activity'] = time();
