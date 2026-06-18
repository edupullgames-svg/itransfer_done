<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/RateLimiter.php';

header('Content-Type: application/json');

// Rate limiting
$limiter = new RateLimiter($pdo);
$rateLimitKey = 'campaign_edit_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
if ($limiter->tooManyAttempts($rateLimitKey, 30, 60, 'campaign_edit')) {
    http_response_code(429);
    echo json_encode([
        'success' => false, 
        'message' => 'Too many requests. Please try again in a minute.'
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

$data = json_decode(file_get_contents('php://input'), true);
$campaignId = $data['id'] ?? null;

if (!$campaignId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Campaign ID required']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $updates = [];
    $params = [];
    
    // Allowed fields for update
    $allowedFields = ['title', 'company_name', 'contact_email', 'contact_phone', 'duration_days', 'start_date', 'url', 'description'];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
        }
    }
    
    if (empty($updates)) {
        throw new Exception('No fields to update');
    }
    
    $params[] = $campaignId;
    
    $sql = "UPDATE adverts SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Log the action
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) 
        VALUES (?, 'campaign_edited', ?, ?, NOW())
    ");
    $stmt->execute([
        $currentUser['id'],
        json_encode(['campaign_id' => $campaignId, 'fields' => array_keys($data)]),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Campaign updated successfully'
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Campaign edit error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
