<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    // Count matches
    $matchCount = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score > 0")->fetchColumn();
    
    // Count complete profiles
    $profileCount = $pdo->query("
        SELECT COUNT(*) FROM profiles 
        WHERE current_school_id IS NOT NULL 
        AND (subjects_taught IS NOT NULL OR subjects_taught != '')
    ")->fetchColumn();
    
    // Count active transfer requests
    $transferCount = $pdo->query("
        SELECT COUNT(*) FROM transfer_requests 
        WHERE status = 'active'
    ")->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => [
            'matches' => (int)$matchCount,
            'profiles' => (int)$profileCount,
            'transfers' => (int)$transferCount
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
