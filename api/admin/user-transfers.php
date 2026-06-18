<?php
/**
 * Admin API - Get User's Transfer Requests
 * Used for debugging and viewing a specific user's transfer requests
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

try {
    // Check admin access
    if (!Auth::check()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $currentUser = Auth::user();
    if (!in_array($currentUser['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }

    $identifier = $_GET['user_id'] ?? $_GET['user'] ?? $_GET['id'] ?? $_GET['email'] ?? null;
    
    if (!$identifier) {
        echo json_encode(['success' => false, 'message' => 'User identifier required (id, email, or name)']);
        exit;
    }

    // Find the user
    $stmt = $pdo->prepare("
        SELECT id, name, email, role, status, created_at 
        FROM users 
        WHERE id = ? OR email = ? OR name LIKE ?
    ");
    $stmt->execute([$identifier, $identifier, "%$identifier%"]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    $userId = $user['id'];

    // Get all transfer requests for this user (no status filter)
    $stmt = $pdo->prepare("
        SELECT 
            tr.*,
            u.name as user_name,
            u.email as user_email,
            cs.name as current_school_name,
            cr.name as current_region_name,
            dr.name as desired_region_name,
            (SELECT GROUP_CONCAT(DISTINCT r.name SEPARATOR ', ') 
             FROM transfer_request_destinations trd 
             LEFT JOIN regions r ON trd.region_id = r.id 
             WHERE trd.request_id = tr.id) as preferred_regions,
            (SELECT COUNT(*) FROM messages WHERE conversation_id IN 
                (SELECT id FROM conversations WHERE user_1_id = tr.user_id OR user_2_id = tr.user_id)
            ) as message_count,
            (SELECT COUNT(*) FROM escrow_offers WHERE payer_id = tr.user_id OR payee_id = tr.user_id) as offer_count
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        LEFT JOIN regions dr ON tr.desired_region_id = dr.id
        WHERE tr.user_id = ?
        ORDER BY tr.created_at DESC
    ");
    $stmt->execute([$userId]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $requests
    ]);

} catch (Exception $e) {
    error_log("User Transfers API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
