<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Only Super Admin can delete Account Managers
if (!Auth::check() || Auth::user()['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing user ID']);
    exit;
}

try {
    // Verify user is Account Manager
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'account_manager'");
    $stmt->execute([$data['id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Account Manager not found']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Delete from account_manager_permissions (if exists)
    $stmt = $pdo->prepare("DELETE FROM account_manager_permissions WHERE user_id = ?");
    $stmt->execute([$data['id']]);
    
    // Delete from profiles (if exists)
    $stmt = $pdo->prepare("DELETE FROM profiles WHERE user_id = ?");
    $stmt->execute([$data['id']]);
    
    // Delete user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$data['id']]);
    
    $pdo->commit();
    
    // Log the deletion
    error_log("Account Manager deleted: {$user['name']} (ID: {$data['id']}) by " . Auth::user()['name']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Account Manager deleted successfully'
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Delete Account Manager Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
