<?php
/**
 * Check for new matches API - for real-time polling
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/ErrorHandler.php';

ErrorHandler::setCorsHeaders();
// </CHANGE>

header('Content-Type: application/json');

try {
    if (!Auth::check()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $userId = Auth::user()['id'];
    $lastCheck = (int)($_GET['last_check'] ?? 0);

    // Get new matches since last check
    $stmt = $pdo->prepare("
        SELECT 
            ms.*,
            u.id as match_user_id, u.name as user_name, u.profile_picture_url,
            r.name as current_region_name,
            CASE WHEN ms.total_score >= 85 THEN 1 ELSE 0 END as is_perfect_match
        FROM match_scores ms
        JOIN users u ON ms.user_b_id = u.id
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON p.current_school_id = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        WHERE ms.user_a_id = ?
        AND UNIX_TIMESTAMP(ms.created_at) > ?
        AND ms.total_score >= 70
        ORDER BY ms.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$userId, $lastCheck / 1000]);
    $newMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total match count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM match_scores WHERE user_a_id = ? AND total_score >= 55");
    $stmt->execute([$userId]);
    $totalMatches = (int)$stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => [
            'new_matches' => $newMatches,
            'total_matches' => $totalMatches
        ],
        'timestamp' => time() * 1000
    ]);

} catch (Exception $e) {
    error_log("Check new matches error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
