<?php
/**
 * Matches Count API v2.7.0
 * Uses unified MatchCountHelper for consistent match counts
 * 
 * Returns count from match_scores table with proper filtering
 * Ensures consistent counts across dashboard, mobile nav, and matches page
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/MatchCountHelper.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized', 'count' => 0]);
    exit;
}

try {
    $userId = Auth::user()['id'];
    
    // v2.7.0: Use unified MatchCountHelper for consistent counts
    // Pass true for returnDetails to get full debug info
    $result = MatchCountHelper::getMatchCount($pdo, $userId, null, true);
    
    echo json_encode([
        'success' => true,
        'count' => $result['count'],
        'min_score' => $result['min_score'],
        'plan' => $result['plan']
    ]);
} catch (Exception $e) {
    error_log("[Matches Count API] Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error', 'count' => 0]);
}
