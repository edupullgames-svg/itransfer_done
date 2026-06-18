<?php
/**
 * Rate Limit Middleware - Enhanced Version
 * Apply to admin APIs for protection against abuse
 * Usage: require_once __DIR__ . '/../middleware/rate-limit.php';
 */

require_once __DIR__ . '/../includes/RateLimiter.php';

// Create rate limiter
$rateLimiter = new RateLimiter($pdo);

// Get identifier (prefer user ID, fallback to IP)
$identifier = (Auth::check() ? 'user_' . Auth::id() : 'ip_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

// Determine action from request URI
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$action = 'admin_api';

// More specific actions for sensitive endpoints with stricter limits
if (strpos($requestUri, '/approve') !== false) {
    $action = 'admin_approve';
    if ($rateLimiter->tooManyAttempts($identifier, 50, 60, $action)) {
        http_response_code(429);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Too many approval requests. Please wait before trying again.',
            'error_code' => 'RATE_LIMIT_EXCEEDED'
        ]);
        exit;
    }
} elseif (strpos($requestUri, '/delete') !== false) {
    $action = 'admin_delete';
    if ($rateLimiter->tooManyAttempts($identifier, 20, 60, $action)) {
        http_response_code(429);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Too many delete requests. Please wait before trying again.',
            'error_code' => 'RATE_LIMIT_EXCEEDED'
        ]);
        exit;
    }
} elseif (strpos($requestUri, '/bulk') !== false) {
    $action = 'admin_bulk';
    if ($rateLimiter->tooManyAttempts($identifier, 10, 60, $action)) {
        http_response_code(429);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Too many bulk operations. Please wait before trying again.',
            'error_code' => 'RATE_LIMIT_EXCEEDED'
        ]);
        exit;
    }
} elseif (strpos($requestUri, '/email-campaigns/create') !== false) {
    $action = 'admin_email_campaign';
    if ($rateLimiter->tooManyAttempts($identifier, 10, 300, $action)) {
        http_response_code(429);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Too many email campaigns created. Please wait 5 minutes.',
            'error_code' => 'RATE_LIMIT_EXCEEDED'
        ]);
        exit;
    }
} else {
    // Default rate limit for general admin APIs
    if ($rateLimiter->tooManyAttempts($identifier, 100, 60, $action)) {
        http_response_code(429);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Too many requests. Please wait before trying again.',
            'error_code' => 'RATE_LIMIT_EXCEEDED'
        ]);
        exit;
    }
}

// Add rate limit headers
$remaining = $rateLimiter->remaining($identifier, 100);
header("X-RateLimit-Remaining: {$remaining}");
?>
