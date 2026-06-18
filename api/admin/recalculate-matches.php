<?php
/**
 * Match Recalculation API v3.2.0
 * Triggers match calculation and returns results
 * 
 * v3.2.0: Uses ENHANCED matching with related subjects and no disqualification
 * - Related subjects (e.g., Accounting ↔ Mathematics) are now matched
 * - Adjacent phases get partial score instead of disqualification
 * - One-way location matches are now valid
 * - All plans see 65%+ matches (Premium value = contact access)
 */

// CRITICAL: Suppress ALL output until we're ready
ob_start();

// Disable display errors - we'll handle them ourselves
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Custom error handler to prevent any HTML output
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("[recalculate-matches.php] Error $errno: $errstr in $errfile on line $errline");
    return true;
});

// Function to send JSON response and exit cleanly
function sendJsonResponse($data, $httpCode = 200) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Shutdown function to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("[recalculate-matches.php] FATAL: {$error['message']} in {$error['file']} on line {$error['line']}");
        sendJsonResponse([
            'success' => false,
            'message' => 'A fatal PHP error occurred: ' . $error['message'],
            'file' => basename($error['file']),
            'line' => $error['line']
        ], 500);
    }
});

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';
} catch (Exception $e) {
    sendJsonResponse(['success' => false, 'message' => 'Failed to load dependencies: ' . $e->getMessage()], 500);
} catch (Error $e) {
    sendJsonResponse(['success' => false, 'message' => 'Fatal error loading dependencies: ' . $e->getMessage()], 500);
}

// Clear any output from config/includes
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');

if (!Auth::check() || !Auth::isAdminLevel()) {
    sendJsonResponse(['success' => false, 'message' => 'Admin access required'], 403);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

if ($action === 'debug_pair') {
    $userA = (int)($input['user_a_id'] ?? 0);
    $userB = (int)($input['user_b_id'] ?? 0);
    
    if (!$userA || !$userB) {
        echo json_encode(['success' => false, 'message' => 'user_a_id and user_b_id are required']);
        exit;
    }
    
    try {
        global $pdo;
        $engine = new UnifiedMatchingEngine($pdo);
        
        // Get detailed debug info using unified engine
        $debugResult = $engine->debugMatchPair($userA, $userB);
        
        // Get transfer requests
        $stmt = $pdo->prepare("SELECT * FROM transfer_requests WHERE user_id IN (?, ?) AND status IN ('active', 'open', 'pending')");
        $stmt->execute([$userA, $userB]);
        $transferRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION,
            'user_a' => $debugResult['user_a'] ?? ['id' => $userA],
            'user_b' => $debugResult['user_b'] ?? ['id' => $userB],
            'transfer_requests' => $transferRequests,
            'calculated_match' => $debugResult['match_result'] ?? null,
            'score_breakdown' => $debugResult['breakdown'] ?? null
        ], JSON_PRETTY_PRINT);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Debug failed: ' . $e->getMessage()
        ]);
    }
    exit;
}

if ($action === 'debug_user') {
    $userId = (int)($input['user_id'] ?? 0);
    
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'user_id is required']);
        exit;
    }
    
    try {
        global $pdo;
        $engine = new UnifiedMatchingEngine($pdo);
        
        $matches = $engine->calculateMatchesForUser($userId, 10);
        
        echo json_encode([
            'success' => true,
            'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION,
            'user_id' => $userId,
            'top_matches' => $matches['matches'] ?? [],
            'total_matches_found' => $matches['total_found'] ?? 0
        ], JSON_PRETTY_PRINT);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Debug failed: ' . $e->getMessage()
        ]);
    }
    exit;
}

if ($action !== 'recalculate_all') {
    echo json_encode(['success' => false, 'message' => 'Invalid action. Valid actions: recalculate_all, debug_pair, debug_user']);
    exit;
}

try {
    global $pdo;
    
    // Increase PHP execution time limit for large batches
    set_time_limit(300); // 5 minutes
    ini_set('max_execution_time', 300);
    
    $engine = new UnifiedMatchingEngine($pdo);
    
    $startTime = microtime(true);
    $result = $engine->batchRecalculateAllMatches();
    $duration = round(microtime(true) - $startTime, 2);
    
    // Get total matches from database after recalculation
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores");
    $totalMatches = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Match calculation completed successfully using unified engine',
        'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION,
        'stats' => [
            'total_matches' => $totalMatches,
            'new_matches' => $result['created'] ?? 0,
            'updated_matches' => $result['created'] ?? 0,
            'deleted_matches' => $result['deleted'] ?? 0,
            'skipped_matches' => $result['skipped'] ?? 0,
            'total_users' => $result['total_users'] ?? 0,
            'total_pairs' => $result['total_pairs'] ?? 0,
            'duration' => $result['duration'] ?? $duration
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("recalculate-matches.php error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Recalculation failed: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
