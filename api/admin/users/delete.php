<?php
/**
 * Delete User API - FIXED VERSION with comprehensive cascade deletion
 * ROOT CAUSE: Missing table deletions causing foreign key constraint violations
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUser = Auth::user();
$isSuperAdmin = $currentUser['role'] === 'super_admin' || $currentUser['email'] === 'admin@itransfernamibia.com';

if (!$isSuperAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only super admin can delete users']);
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['DELETE', 'POST'])) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? $data['user_id'] ?? null;
    }
    
    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        exit;
    }
    
    if ($currentUser['id'] == $id) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You cannot delete yourself']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$targetUser) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    if ($targetUser['email'] === 'admin@itransfernamibia.com') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Cannot delete the primary super admin']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    try {
        
        // Delete from tables with user_id foreign keys (no dependencies)
        $tables = [
            'notification_preferences',
            'verification_documents', 
            'user_sessions',
            'user_preferences',
            'password_resets',
            'email_verifications',
            'subscriptions',
            'profiles',
            'notifications',
            'transfer_requests',
            'payments',
            'adverts',
            'activity_logs'
        ];
        
        foreach ($tables as $table) {
            // Check if table exists before deletion
            $checkTable = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
            if ($checkTable) {
                $pdo->prepare("DELETE FROM $table WHERE user_id = ?")->execute([$id]);
            }
        }
        
        // Delete match scores (user_a_id OR user_b_id)
        $pdo->prepare("DELETE FROM match_scores WHERE user_a_id = ? OR user_b_id = ?")->execute([$id, $id]);
        
        // Delete messages (sender OR receiver)
        $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$id, $id]);
        
        // Delete blocked users (blocker OR blocked)
        $checkBlocked = $pdo->query("SHOW TABLES LIKE 'blocked_users'")->fetch();
        if ($checkBlocked) {
            $pdo->prepare("DELETE FROM blocked_users WHERE blocker_id = ? OR blocked_id = ?")->execute([$id, $id]);
        }
        
        // Delete email queue entries
        $pdo->prepare("DELETE FROM email_queue WHERE recipient = (SELECT email FROM users WHERE id = ?)")->execute([$id]);
        
        // Delete audit logs referencing this user as entity
        $pdo->prepare("DELETE FROM audit_logs WHERE entity_type = 'user' AND entity_id = ?")->execute([$id]);
        
        // Finally delete the user
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        // Create audit log entry for this deletion
        $logStmt = $pdo->prepare("
            INSERT INTO audit_logs 
            (user_id, action, entity_type, entity_id, details, ip_address, created_at) 
            VALUES (?, 'delete_user', 'user', ?, ?, ?, NOW())
        ");
        $logStmt->execute([
            $currentUser['id'],
            $id,
            json_encode([
                'deleted_user' => $targetUser['name'], 
                'email' => $targetUser['email'],
                'role' => $targetUser['role'],
                'deleted_by' => $currentUser['name']
            ]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        // </CHANGE>
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'User and all related data deleted successfully',
            'deleted_user' => $targetUser['name']
        ]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("User deletion failed for user_id=$id: " . $e->getMessage() . " | Code: " . $e->getCode());
        throw new Exception('Database error during deletion: ' . $e->getMessage());
        // </CHANGE>
    }
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Delete user error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: Unable to delete user',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Please check system logs'
    ]);
}
