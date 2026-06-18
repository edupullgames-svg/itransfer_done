<?php
header('Content-Type: application/json');
set_time_limit(300);
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/UnifiedMatchingEngine.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $engine = new UnifiedMatchingEngine($pdo);
    $result = $engine->batchRecalculateAllMatches();

    echo json_encode([
        'success' => true, 
        'message' => 'All matches recalculated using unified engine', 
        'data' => [
            'updated_count' => $result['updated'],
            'skipped_count' => $result['skipped'],
            'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION
        ]
    ]);

} catch (Exception $e) {
    error_log("Recalculate all matches error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
