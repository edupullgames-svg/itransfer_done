<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['request_id'] ?? $data['id'] ?? $_GET['id'] ?? null;

try {
    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Transfer request ID is required']);
        exit;
    }
    
    $stmt = $pdo->prepare("UPDATE transfer_requests SET status = 'cancelled', admin_notes = CONCAT(COALESCE(admin_notes, ''), '\n[DELETED BY ADMIN]'), updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() > 0) {
        try {
            $logStmt = $pdo->prepare("INSERT INTO admin_actions (admin_id, action_type, target_type, target_id, details) VALUES (?, 'transfer_delete', 'transfer_request', ?, ?)");
            $logStmt->execute([
                Auth::user()['id'],
                $id,
                json_encode(['action' => 'soft_delete', 'reason' => $data['reason'] ?? 'Admin deletion'])
            ]);
        } catch (Exception $e) {
            error_log("Admin action logging failed: " . $e->getMessage());
        }
        
        echo json_encode(['success' => true, 'message' => 'Transfer request deleted successfully']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Transfer request not found']);
    }
} catch (PDOException $e) {
    error_log("Transfer delete error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
