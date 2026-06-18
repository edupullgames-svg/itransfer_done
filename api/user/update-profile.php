<?php
/**
 * API: Update User Profile
 * Added missing fields: qualification, experience_years, subjects_taught, grades_taught, profile_visibility
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = Auth::id();

try {
    $pdo->beginTransaction();

    // Update Users Table
    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, gender = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([
        $data['name'] ?? '',
        $data['phone'] ?? '',
        $data['gender'] ?? 'Male',
        $userId
    ]);

    // Check if profile exists
    $stmt = $pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profileExists = $stmt->fetch();
    
    if (!$profileExists) {
        // Create profile if it doesn't exist
        $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
        $stmt->execute([$userId]);
    }

    $stmt = $pdo->prepare("
        UPDATE profiles SET 
            id_number = ?,
            bio = ?,
            employment_status = ?,
            academic_background = ?,
            profile_visibility = ?,
            qualification = ?,
            experience_years = ?,
            subjects_taught = ?,
            grades_taught = ?
        WHERE user_id = ?
    ");
    $stmt->execute([
        $data['id_number'] ?? '',
        $data['bio'] ?? '',
        $data['employment_status'] ?? 'permanent',
        $data['academic_background'] ?? '',
        $data['profile_visibility'] ?? 'registered',
        $data['qualification'] ?? '',
        $data['experience_years'] ?? null,
        $data['subjects_taught'] ?? '',
        $data['grades_taught'] ?? '',
        $userId
    ]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Profile update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
