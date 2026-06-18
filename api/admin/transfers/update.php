<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Ensure Admin Access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id']) || !isset($data['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$allowedStatuses = ['active', 'matched', 'completed', 'cancelled', 'pending', 'open'];
if (!in_array($data['status'], $allowedStatuses)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $sql = "UPDATE transfer_requests SET status = :status, admin_notes = :admin_notes, updated_at = NOW() WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'status' => $data['status'],
        'admin_notes' => $data['notes'] ?? $data['admin_notes'] ?? null,
        'id' => $data['id']
    ]);

    if ($stmt->rowCount() > 0) {
        try {
            $logStmt = $pdo->prepare("INSERT INTO admin_actions (admin_id, action_type, target_type, target_id, details) VALUES (?, 'transfer_update', 'transfer_request', ?, ?)");
            $logStmt->execute([
                Auth::user()['id'],
                $data['id'],
                json_encode(['old_status' => null, 'new_status' => $data['status'], 'notes' => $data['notes'] ?? null])
            ]);
        } catch (Exception $e) {
            error_log("Admin action logging failed: " . $e->getMessage());
        }
        
        echo json_encode(['success' => true, 'message' => 'Transfer request updated successfully']);
    } else {
        // Check if it exists but wasn't changed
        echo json_encode(['success' => true, 'message' => 'No changes made or request not found']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>
