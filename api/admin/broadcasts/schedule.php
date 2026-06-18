<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/RateLimiter.php';
require_once __DIR__ . '/../../../includes/CSRF.php';
require_once __DIR__ . '/../../../includes/InputSanitizer.php';

header('Content-Type: application/json');

// Rate limiting
$limiter = new RateLimiter($pdo);
$rateLimitKey = 'broadcast_schedule_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
if ($limiter->tooManyAttempts($rateLimitKey, 10, 60, 'broadcast_schedule')) {
    http_response_code(429);
    echo json_encode([
        'success' => false, 
        'message' => 'Too many requests. Please try again later.'
    ]);
    exit;
}

requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$headers = getallheaders();
$csrfToken = $headers['X-CSRF-Token'] ?? '';
if (!CSRF::validate($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Validation
$required = ['title', 'message', 'target_role', 'scheduled_at'];
foreach ($required as $field) {
    if (empty($data[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
        exit;
    }
}

$data['title'] = InputSanitizer::sanitizeString($data['title'], 200);
$data['message'] = InputSanitizer::sanitizeString($data['message'], 5000);

$allowedRoles = ['buyer', 'seller', 'all'];
if (!in_array($data['target_role'], $allowedRoles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid target role']);
    exit;
}

// Validate scheduled time is in future
$scheduledTime = strtotime($data['scheduled_at']);
if ($scheduledTime === false || $scheduledTime <= time()) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Scheduled time must be a valid date in the future']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO scheduled_broadcasts 
        (title, message, target_role, send_email, scheduled_at, created_by, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $data['title'],
        $data['message'],
        $data['target_role'],
        $data['send_email'] ? 1 : 0,
        $data['scheduled_at'],
        $currentUser['id']
    ]);
    
    $broadcastId = $pdo->lastInsertId();
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) 
        VALUES (?, 'broadcast_scheduled', ?, ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'],
        json_encode(['broadcast_id' => $broadcastId, 'scheduled_at' => $data['scheduled_at']]),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Broadcast scheduled successfully',
        'broadcast_id' => $broadcastId,
        'scheduled_at' => $data['scheduled_at']
    ]);

} catch (Exception $e) {
    error_log("Broadcast scheduling error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to schedule broadcast']);
}
