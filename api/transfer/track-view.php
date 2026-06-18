<?php
/**
 * Track Transfer Request View - ENTERPRISE EDITION
 * Enhanced with demand level calculations and engagement metrics
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error_code' => 'AUTH_REQUIRED',
        'message' => 'Authentication required'
    ]);
    exit;
}

$userId = Auth::id();

$data = json_decode(file_get_contents('php://input'), true);
$requestId = $data['request_id'] ?? $_POST['request_id'] ?? null;
$source = $data['source'] ?? $_POST['source'] ?? 'unknown';
$duration = $data['duration'] ?? $_POST['duration'] ?? 0;

if (!$requestId) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error_code' => 'MISSING_REQUEST_ID',
        'message' => 'Request ID is required'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, user_id, created_at FROM transfer_requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$request) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error_code' => 'REQUEST_NOT_FOUND',
            'message' => 'Transfer request not found'
        ]);
        exit;
    }
    
    if ($request['user_id'] == $userId) {
        echo json_encode([
            'success' => true,
            'tracked' => false,
            'message' => 'Own request - not tracked'
        ]);
        exit;
    }
    
    $pdo->beginTransaction();
    
    $callStmt = $pdo->prepare("CALL track_transfer_view(?, ?, ?, ?)");
    $sessionId = session_id() ?: uniqid('sess_', true);
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $callStmt->execute([$requestId, $userId, $sessionId, $ipAddress]);
    
    $ageInDays = max(1, (time() - strtotime($request['created_at'])) / 86400);
    $stmt = $pdo->prepare("SELECT view_count, interest_count FROM transfer_requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $metrics = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $viewsPerDay = $metrics['view_count'] / $ageInDays;
    $demandLevel = 'low';
    if ($viewsPerDay > 10) {
        $demandLevel = 'high';
    } elseif ($viewsPerDay > 5) {
        $demandLevel = 'medium';
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'tracked' => true,
        'view_count' => (int)$metrics['view_count'],
        'interest_count' => (int)$metrics['interest_count'],
        'demand_level' => $demandLevel,
        'message' => 'View tracked successfully'
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Track view error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error_code' => 'DATABASE_ERROR',
        'message' => 'Failed to track view',
        'debug' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}
