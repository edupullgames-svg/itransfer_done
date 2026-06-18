<?php
/**
 * Update User API - Enhanced with ALL missing fields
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
if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'])) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$isSuperAdmin = $currentUser['role'] === 'super_admin' || $currentUser['email'] === 'admin@itransfernamibia.com';
if (!in_array($currentUser['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? $data['user_id'] ?? null;
    $updateType = $data['update_type'] ?? 'general';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT id, email, role, selected_package, subscription_plan FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$targetUser) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    if (in_array($targetUser['role'], ['admin', 'super_admin']) && !$isSuperAdmin) {
        echo json_encode(['success' => false, 'message' => 'Only super admin can modify admin users']);
        exit;
    }

    $pdo->beginTransaction();
    
    $updates = [];
    $params = [];
    
    switch ($updateType) {
        case 'basic':
            $allowedFields = ['name', 'email', 'phone', 'id_number', 'role', 'gender'];
            break;
        case 'status':
            $allowedFields = ['status', 'approval_status', 'is_verified', 'documents_verified', 'can_post_transfers'];
            break;
        case 'plan':
            $allowedFields = ['selected_package', 'subscription_plan', 'payment_status', 'is_premium', 'premium_expires_at'];
            break;
        case 'school':
            $allowedFields = ['current_school', 'employer_code', 'current_region_id', 'current_circuit_id', 'current_school_id'];
            break;
        case 'teaching': // NEW: Teaching-specific fields
            $allowedFields = ['current_subject', 'grade_level', 'years_of_service', 'qualification_level', 'specialization'];
            break;
        default:
            $allowedFields = [
                'name', 'email', 'phone', 'role', 'status', 'approval_status', 'gender', 'employer_code',
                'current_subject', 'grade_level', 'years_of_service', 'qualification_level', 'specialization',
                'current_school', 'current_region_id', 'current_circuit_id', 'current_school_id'
            ];
    }
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            if ($field === 'role' && in_array($data[$field], ['admin', 'super_admin']) && !$isSuperAdmin) {
                continue;
            }
            $updates[] = "$field = ?";
            $params[] = $data[$field];
        }
    }
    
    // Handle plan updates with proper sync
    if ($updateType === 'plan' && isset($data['selected_package'])) {
        $newPlan = $data['selected_package'];
        
        if (!in_array('subscription_plan = ?', $updates)) {
            $updates[] = "subscription_plan = ?";
            $params[] = $newPlan;
        }
        
        $isPremium = in_array($newPlan, ['premium', 'ultimate']) ? 1 : 0;
        if (!in_array('is_premium = ?', $updates)) {
            $updates[] = "is_premium = ?";
            $params[] = $isPremium;
        }
        
        if ($newPlan !== 'free') {
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
            if (!in_array('premium_expires_at = ?', $updates)) {
                $updates[] = "premium_expires_at = ?";
                $params[] = $expiresAt;
            }
        }
        
        $cancelStmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE user_id = ? AND status = 'active'");
        $cancelStmt->execute([$id]);
        
        if ($newPlan !== 'free') {
            $duration = in_array($newPlan, ['premium', 'ultimate']) ? '+1 year' : '+1 month';
            $expiresAt = date('Y-m-d H:i:s', strtotime($duration));
            
            $subStmt = $pdo->prepare("
                INSERT INTO subscriptions (user_id, plan_type, plan, status, start_date, end_date, created_at) 
                VALUES (?, ?, ?, 'active', NOW(), ?, NOW())
            ");
            $subStmt->execute([$id, $newPlan, $newPlan, $expiresAt]);
        }
    }
    
    if (empty($updates)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'No fields to update']);
        exit;
    }
    
    $params[] = $id;
    $sql = "UPDATE users SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    try {
        $logStmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at) 
            VALUES (?, 'update_user', 'user', ?, ?, ?, NOW())
        ");
        $logStmt->execute([
            $currentUser['id'], 
            $id, 
            json_encode([
                'type' => $updateType, 
                'fields' => array_keys($data),
                'admin_name' => $currentUser['name'],
                'admin_email' => $currentUser['email']
            ]), 
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Exception $logError) {
        error_log("Audit log error: " . $logError->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'User updated successfully']);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Update user error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Update user error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
