<?php
/**
 * User Profile Edit API
 * Admin-controlled user profile updates
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

try {
    $admin = requireAdminAccess();
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method !== 'PATCH') {
        jsonResponse(false, 'Method not allowed - use PATCH', [], 405);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = $data['user_id'] ?? null;
    
    if (!$userId) {
        jsonResponse(false, 'User ID is required', [], 400);
    }
    
    // Update basic user fields
    $updates = [];
    $params = [];
    $allowedFields = ['name', 'email', 'phone', 'gender', 'id_number', 'employer_code'];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
        }
    }
    
    if (empty($updates)) {
        jsonResponse(false, 'No fields to update', [], 400);
    }
    
    $pdo->beginTransaction();
    
    try {
        // Update users table
        $params[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $updates) . ", last_admin_action = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Update bio in profiles table if provided
        if (isset($data['bio'])) {
            $stmt = $pdo->prepare("UPDATE profiles SET bio = ? WHERE user_id = ?");
            $stmt->execute([$data['bio'], $userId]);
        }
        
        // Update profile fields if provided
        if (isset($data['current_region_id']) || isset($data['current_circuit_id']) || isset($data['current_school_id'])) {
            $profileUpdates = [];
            $profileParams = [];
            
            if (isset($data['current_region_id'])) {
                $profileUpdates[] = "current_region_id = ?";
                $profileParams[] = $data['current_region_id'];
            }
            if (isset($data['current_circuit_id'])) {
                $profileUpdates[] = "current_circuit_id = ?";
                $profileParams[] = $data['current_circuit_id'];
            }
            if (isset($data['current_school_id'])) {
                $profileUpdates[] = "current_school_id = ?";
                $profileParams[] = $data['current_school_id'];
            }
            
            $profileParams[] = $userId;
            $sqlProfile = "UPDATE profiles SET " . implode(', ', $profileUpdates) . " WHERE user_id = ?";
            $stmtProfile = $pdo->prepare($sqlProfile);
            $stmtProfile->execute($profileParams);
        }
        
        // Log activity if AdminActivityLogger exists
        if (class_exists('AdminActivityLogger')) {
            $logger = new AdminActivityLogger($pdo);
            $logger->log(
                $admin['id'],
                $userId,
                'profile_edit',
                'user',
                $userId,
                'Admin updated user profile',
                json_encode($data)
            );
        }
        
        $pdo->commit();
        
        jsonResponse(true, 'Profile updated successfully');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("User Profile Edit API Error: " . $e->getMessage());
    jsonResponse(false, 'Failed to update profile: ' . $e->getMessage(), [], 500);
}
