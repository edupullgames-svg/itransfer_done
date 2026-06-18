<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();

try {
    // Get user profile with all details
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.role,
            u.status,
            u.profile_picture_url,
            u.avatar_url,
            u.created_at,
            p.id_number,
            p.bio,
            p.employment_status,
            p.subjects_taught,
            p.grades_taught,
            p.years_experience,
            p.qualification,
            s.name as school_name,
            s.type as school_type,
            c.name as circuit_name,
            r.name as region_name,
            sub.plan as subscription_plan,
            sub.status as subscription_status,
            sub.end_date as subscription_end_date
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON p.current_school_id = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        LEFT JOIN subscriptions sub ON u.id = sub.user_id AND sub.status = 'active'
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$profile) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Profile not found']);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT id, file_name, file_path, file_type, created_at 
        FROM files 
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$userId]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_requests
        FROM transfer_requests
        WHERE user_id = ? AND status != 'cancelled'
    ");
    $stmt->execute([$userId]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'profile' => $profile,
            'files' => $files,
            'stats' => $stats
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
