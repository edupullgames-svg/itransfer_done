<?php
/**
 * User Profile Viewing API
 * Allows users to view each other's profiles (with restrictions)
 * Tracks profile views for analytics
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$viewer = Auth::user();
$viewerId = $viewer['id'];

if (!isset($_GET['user_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit;
}

$userId = (int)$_GET['user_id'];

if ($userId === $viewerId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cannot view your own profile this way']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.gender,
            u.role,
            u.status,
            u.profile_picture_url,
            u.avatar_url,
            u.created_at,
            p.bio,
            p.current_school,
            p.current_circuit,
            p.current_region,
            p.subjects_taught,
            p.grades_taught,
            p.teaching_phases,
            p.primary_teaching_phase,
            p.years_of_service,
            p.qualification_level,
            p.specialization
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        WHERE u.id = ? AND u.status = 'active' AND u.approval_status = 'approved'
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found or not accessible']);
        exit;
    }
    
    if (!in_array($viewer['role'], ['admin', 'super_admin', 'account_manager'])) {
        // Regular users cannot see employer codes
        unset($user['employer_code']);
    }
    
    $viewSource = $_GET['source'] ?? 'direct'; // Can be: match, email, direct, admin
    $trackStmt = $pdo->prepare("
        INSERT INTO profile_views (viewer_id, viewed_user_id, view_source)
        VALUES (?, ?, ?)
    ");
    $trackStmt->execute([$viewerId, $userId, $viewSource]);
    
    $viewCountStmt = $pdo->prepare("SELECT COUNT(*) as count FROM profile_views WHERE viewed_user_id = ?");
    $viewCountStmt->execute([$userId]);
    $viewCount = $viewCountStmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $user['profile_views'] = $viewCount;
    
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
    
} catch (PDOException $e) {
    error_log("Profile View Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load profile']);
}
?>
