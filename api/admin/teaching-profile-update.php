<?php
/**
 * Admin Teaching Profile Update API
 * Supports multi-phase editing with proper validation
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/TeachingProfileService.php';
require_once __DIR__ . '/../../includes/AuditLogger.php';

header('Content-Type: application/json');

if (!Auth::check() || !Auth::isAdminLevel()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Admin access required'
    ]);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON: ' . json_last_error_msg());
    }
    
    $userId = $input['user_id'] ?? null;
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Initialize services
    $adminUser = Auth::user();
    $auditLogger = new AuditLogger($pdo, $adminUser);
    $profileService = new TeachingProfileService($pdo, $auditLogger);
    
    $profileData = [
        'primary_phase' => $input['primary_phase'] ?? null,
        'secondary_phases' => $input['secondary_phases'] ?? [],
        'teaching_phases' => $input['teaching_phases'] ?? null,
        'phases' => $input['phases'] ?? null,
        'version' => $input['version'] ?? null,
        'profile_status' => $input['profile_status'] ?? 'complete',
        'notes' => $input['notes'] ?? null
    ];
    
    // Validate required fields
    if (empty($profileData['primary_phase'])) {
        throw new Exception('Primary teaching phase is required');
    }
    
    // Update profile using service
    $result = $profileService->updateProfileByAdmin(
        $userId,
        $profileData,
        $adminUser['id']
    );
    
    // Get updated profile for response
    $updatedProfile = $profileService->getProfile($userId);
    
    echo json_encode([
        'success' => true,
        'message' => 'Teaching profile updated successfully',
        'data' => [
            'user_id' => $userId,
            'user_name' => $user['name'],
            'profile' => $updatedProfile,
            'updated_by' => $adminUser['name']
        ]
    ]);
    
} catch (Exception $e) {
    error_log("[Admin Teaching Profile Update Error] " . $e->getMessage());
    error_log($e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_code' => 'UPDATE_FAILED'
    ]);
}
?>
