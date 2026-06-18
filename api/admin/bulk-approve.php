<?php
/**
 * Bulk Approve Users API
 * Allows admins to approve multiple users at once
 */

header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/CSRF.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';

session_start();

if (!Auth::check() || !in_array(Auth::user()['role'] ?? '', ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['csrf_token']) || !CSRF::verify($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if (!isset($input['user_ids']) || !is_array($input['user_ids']) || empty($input['user_ids'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No users selected']);
    exit;
}

$userIds = array_filter($input['user_ids'], 'is_numeric');

if (empty($userIds)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid user IDs']);
    exit;
}

try {
    $pdo->beginTransaction();

    $placeholders = implode(',', array_fill(0, count($userIds), '?'));
    $stmt = $pdo->prepare("
        UPDATE users 
        SET approval_status = 'approved', 
            updated_at = NOW() 
        WHERE id IN ($placeholders)
        AND approval_status = 'pending'
    ");
    
    $stmt->execute($userIds);
    $affectedRows = $stmt->rowCount();

    $adminId = Auth::user()['id'];
    $adminName = Auth::user()['name'];
    
    foreach ($userIds as $userId) {
        $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values, ip_address)
            VALUES (?, 'bulk_approve', 'user', ?, ?, ?)
        ")->execute([
            $adminId,
            $userId,
            json_encode(['approval_status' => 'approved', 'approved_by' => $adminName]),
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    }

    $pdo->commit();
    
    // v2.8.0: Trigger match calculation for newly approved users
    // This ensures they get matches as soon as they're approved
    $matchesCalculated = 0;
    try {
        $matchingEngine = new UnifiedMatchingEngine($pdo);
        foreach ($userIds as $userId) {
            $matches = $matchingEngine->calculateMatchesForUser($userId, 50);
            $matchesCalculated += count($matches);
        }
        error_log("bulk-approve: Calculated $matchesCalculated total matches for " . count($userIds) . " newly approved users");
    } catch (Exception $e) {
        // Non-critical - matches will be calculated by cron if this fails
        error_log("bulk-approve: Match calculation error (non-critical): " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => "$affectedRows user(s) approved successfully",
        'approved_count' => $affectedRows,
        'matches_calculated' => $matchesCalculated
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Bulk approve error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Log to ErrorLogger if available
    if (class_exists('ErrorLogger')) {
        $errorLogger = new ErrorLogger($pdo);
        $errorLogger->logDatabaseError('Bulk approve failed: ' . $e->getMessage(), Auth::user()['id'] ?? null);
    }
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
