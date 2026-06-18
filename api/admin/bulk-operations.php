<?php
/**
 * Bulk Operations API - Professional Implementation
 * Handles bulk approve, reject, delete, export for users
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AuditLogger.php';

header('Content-Type: application/json');

requireLogin();
$adminUser = requireAdminAccess();
$audit = new AuditLogger($pdo, $adminUser);

$action = $_POST['action'] ?? '';
$userIds = $_POST['user_ids'] ?? '';

// Validate inputs
if (empty($action) || empty($userIds)) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

// Parse user IDs
$ids = array_filter(array_map('intval', explode(',', $userIds)));

if (empty($ids)) {
    echo json_encode(['success' => false, 'message' => 'No valid user IDs provided']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    switch ($action) {
        case 'approve':
            $stmt = $pdo->prepare("
                UPDATE users 
                SET approval_status = 'approved', 
                    approved_at = NOW(),
                    approved_by = ?
                WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
                AND approval_status = 'pending'
            ");
            $stmt->execute(array_merge([$adminUser['id']], $ids));
            $affected = $stmt->rowCount();
            
            // Log each approval
            foreach ($ids as $userId) {
                $audit->log(AuditLogger::ACTION_APPROVE, 'user', $userId, 
                    ['bulk_operation' => true, 'total_count' => count($ids)],
                    "Bulk approved user as part of {$affected} users");
            }
            
            $pdo->commit();
            echo json_encode([
                'success' => true, 
                'message' => "Successfully approved {$affected} users",
                'affected' => $affected
            ]);
            break;
            
        case 'reject':
            $stmt = $pdo->prepare("
                UPDATE users 
                SET approval_status = 'rejected',
                    rejected_at = NOW(),
                    rejected_by = ?
                WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
                AND approval_status = 'pending'
            ");
            $stmt->execute(array_merge([$adminUser['id']], $ids));
            $affected = $stmt->rowCount();
            
            // Log each rejection
            foreach ($ids as $userId) {
                $audit->log(AuditLogger::ACTION_REJECT, 'user', $userId,
                    ['bulk_operation' => true, 'total_count' => count($ids)],
                    "Bulk rejected user as part of {$affected} users");
            }
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "Successfully rejected {$affected} users",
                'affected' => $affected
            ]);
            break;
            
        case 'delete':
            // Only Super Admin can delete
            if ($adminUser['role'] !== 'super_admin') {
                echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                DELETE FROM users 
                WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
                AND role NOT IN ('admin', 'super_admin')
            ");
            $stmt->execute($ids);
            $affected = $stmt->rowCount();
            
            // Log deletions
            foreach ($ids as $userId) {
                $audit->log(AuditLogger::ACTION_DELETE, 'user', $userId,
                    ['bulk_operation' => true, 'total_count' => count($ids)],
                    "Bulk deleted user as part of {$affected} users");
            }
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => "Successfully deleted {$affected} users",
                'affected' => $affected
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Bulk operation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Operation failed: ' . $e->getMessage()]);
}
