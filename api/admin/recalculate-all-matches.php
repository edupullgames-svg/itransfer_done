<?php
/**
 * Recalculate All Matches API v3.0.0
 * Now uses UnifiedMatchingEngine for consistent scoring across all parts of the system
 * Formula: Subject (40), Phase (25), Location (20), Grade (15) = 100 total
 * 
 * v3.0.0 FIX: 
 * - Ensures JSON-only output even on fatal errors
 * - Standardized formula display across the platform
 * - Consistent use of sendJsonResponse for all responses
 */

// CRITICAL: Suppress ALL output until we're ready
ob_start();

// Disable display errors
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// v3.2.0 FIX: The 'start' action recalculates every user synchronously and can take a long
// time on large datasets. Without lifting the execution-time limit, PHP aborts mid-request
// and the browser receives an empty body -> "Unexpected end of JSON input".
// Lift limits and keep running even if the client disconnects so we always finish and reply.
@set_time_limit(0);
@ini_set('max_execution_time', '0');
@ini_set('memory_limit', '512M');
ignore_user_abort(true);

// Custom error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("[recalculate-all-matches.php] Error $errno: $errstr in $errfile on line $errline");
    return true;
});

// v3.2.1 FIX: getmypid() is in disable_functions on many shared hosts (incl. production),
// which threw "Call to undefined function getmypid()" and aborted the recalculation.
// Use a safe wrapper that degrades gracefully when the function is unavailable.
function safe_process_id() {
    if (function_exists('getmypid')) {
        $pid = @getmypid();
        if ($pid !== false) {
            return $pid;
        }
    }
    // Fallback identifier so the lock file still carries useful info.
    return 'web-' . substr(md5(uniqid('', true)), 0, 8);
}

// Function to send JSON response and exit cleanly
function sendJsonResponse($data, $httpCode = 200) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Shutdown function to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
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
    sendJsonResponse(['success' => false, 'message' => 'Fatal error: ' . $e->getMessage()], 500);
}

// Clear any output from config/includes
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');

if (!Auth::check() || !Auth::isAdminLevel()) {
    sendJsonResponse(['success' => false, 'message' => 'Admin access required'], 403);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? 'status';

// Lock file for preventing concurrent recalculations
$lockFile = sys_get_temp_dir() . '/recalculate-matches-v2.lock';

try {
    global $pdo;
    
    if (!isset($pdo) || !$pdo) {
        sendJsonResponse(['success' => false, 'message' => 'Database connection not available'], 500);
    }
    
    $startTime = microtime(true);
    
    // Get formula info with fallback
    $formula = null;
    try {
        $formula = UnifiedMatchingEngine::getFormulaInfo();
    } catch (Exception $e) {
        $formula = [
            'version' => '3.2.0',
            'components' => [
                'subject' => ['max' => 40],
                'phase' => ['max' => 25],
                'grade' => ['max' => 15],
                'location' => ['max' => 20]
            ]
        ];
    }
    
    if ($action === 'status') {
        // Check if recalculation is running
        $isRunning = file_exists($lockFile);
        $lockInfo = null;
        if ($isRunning) {
            $lockInfo = json_decode(file_get_contents($lockFile), true);
        }
        
        // Get current statistics
        $stats = $pdo->query("
            SELECT 
                COUNT(*) as total_matches,
                AVG(total_score) as avg_score,
                MIN(total_score) as min_score,
                MAX(total_score) as max_score,
                SUM(CASE WHEN total_score >= 85 THEN 1 ELSE 0 END) as perfect_matches,
                SUM(CASE WHEN total_score >= 70 AND total_score < 85 THEN 1 ELSE 0 END) as excellent_matches,
                SUM(CASE WHEN total_score >= 55 AND total_score < 70 THEN 1 ELSE 0 END) as good_matches,
                SUM(CASE WHEN total_score >= 40 AND total_score < 55 THEN 1 ELSE 0 END) as fair_matches,
                SUM(CASE WHEN total_score < 40 THEN 1 ELSE 0 END) as low_matches
            FROM match_scores
        ")->fetch(PDO::FETCH_ASSOC);
        
        // Get user count with active requests
        $userCount = $pdo->query("
            SELECT COUNT(DISTINCT user_id) as count
            FROM transfer_requests 
            WHERE status IN ('active', 'open', 'pending')
        ")->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Get last calculation time
        $lastCalc = $pdo->query("
            SELECT MAX(last_calculated) as last_calculated FROM match_scores
        ")->fetch(PDO::FETCH_ASSOC)['last_calculated'];
        
        sendJsonResponse([
            'success' => true,
            'is_running' => $isRunning,
            'lock_info' => $lockInfo,
            'statistics' => [
                'total_matches' => (int)($stats['total_matches'] ?? 0),
                'avg_score' => round($stats['avg_score'] ?? 0, 1),
                'min_score' => (int)($stats['min_score'] ?? 0),
                'max_score' => (int)($stats['max_score'] ?? 0),
                'distribution' => [
                    'perfect' => (int)($stats['perfect_matches'] ?? 0),
                    'excellent' => (int)($stats['excellent_matches'] ?? 0),
                    'good' => (int)($stats['good_matches'] ?? 0),
                    'fair' => (int)($stats['fair_matches'] ?? 0),
                    'low' => (int)($stats['low_matches'] ?? 0)
                ]
            ],
            'users_with_requests' => (int)$userCount,
            'last_calculated' => $lastCalc,
            'formula' => [
                'version' => $formula['version'],
                'subject_weight' => $formula['components']['subject']['max'],
                'phase_weight' => $formula['components']['phase']['max'],
                'grade_weight' => $formula['components']['grade']['max'],
                'location_weight' => $formula['components']['location']['max'],
                'role_matching' => 'enforced (same role only)'
            ]
        ]);
    }
    
    if ($action === 'preview') {
        $engine = new UnifiedMatchingEngine($pdo);
        
        // Get 5 random users to preview
        $sampleUsers = $pdo->query("
            SELECT DISTINCT tr.user_id, u.name, u.role
            FROM transfer_requests tr
            INNER JOIN users u ON tr.user_id = u.id
            WHERE tr.status IN ('active', 'open', 'pending')
            AND u.approval_status = 'approved'
            ORDER BY RAND()
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        $previews = [];
        foreach ($sampleUsers as $user) {
            $userProfile = $engine->getUserMatchProfile($user['user_id']);
            if (!$userProfile) continue;
            
            // Get candidates
            $candidateStmt = $pdo->prepare("
                SELECT DISTINCT u.id
                FROM users u
                JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
                WHERE u.id != ? AND u.status = 'active' AND u.approval_status = 'approved' AND u.role = ?
                LIMIT 3
            ");
            $candidateStmt->execute([$user['user_id'], $user['role']]);
            $candidateIds = $candidateStmt->fetchAll(PDO::FETCH_COLUMN);
            
            $oldMatches = $pdo->prepare("
                SELECT user_b_id, total_score 
                FROM match_scores 
                WHERE user_a_id = ? 
                ORDER BY total_score DESC 
                LIMIT 3
            ");
            $oldMatches->execute([$user['user_id']]);
            $oldScores = $oldMatches->fetchAll(PDO::FETCH_KEY_PAIR);
            
            $preview = [
                'user_id' => $user['user_id'],
                'name' => $user['name'],
                'role' => $user['role'],
                'matches' => []
            ];
            
            foreach ($candidateIds as $candidateId) {
                $candidateProfile = $engine->getUserMatchProfile($candidateId);
                if (!$candidateProfile) continue;
                
                $scores = $engine->calculateMatchScore($userProfile, $candidateProfile);
                if ($scores['disqualified']) continue;
                
                $oldScore = $oldScores[$candidateId] ?? null;
                $preview['matches'][] = [
                    'match_user_id' => $candidateId,
                    'match_name' => $candidateProfile['name'],
                    'old_score' => $oldScore,
                    'new_score' => $scores['total_score'],
                    'change' => $oldScore !== null ? $scores['total_score'] - $oldScore : null,
                    'breakdown' => [
                        'location' => $scores['location_score'],
                        'phase' => $scores['phase_score'],
                        'grade' => $scores['grade_score'],
                        'subject' => $scores['subject_score']
                    ]
                ];
            }
            
            $previews[] = $preview;
        }
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Preview of score changes (not saved)',
            'sample_count' => count($previews),
            'previews' => $previews,
            'formula' => [
                'version' => $formula['version'],
                'subject' => $formula['components']['subject']['max'] . ' pts (40%)',
                'phase' => $formula['components']['phase']['max'] . ' pts (25%)',
                'location' => $formula['components']['location']['max'] . ' pts (20%)',
                'grade' => $formula['components']['grade']['max'] . ' pts (15%)'
            ]
        ]);
    }
    
    if ($action === 'batch') {
        // v3.2.0 ACCURACY FIX: Batched recalculation to avoid proxy/gateway timeouts.
        // Processing ALL users in a single synchronous request is what caused the live
        // "Unexpected end of JSON input" error: the request exceeded the web server /
        // FastCGI / proxy timeout and the browser received an empty body. Lifting PHP's
        // set_time_limit does NOT fix that because the timeout lives in the proxy layer.
        // Instead, the client drives many short requests, each processing a small chunk
        // of users and always returning valid JSON quickly.
        $offset = isset($input['offset']) ? max(0, (int)$input['offset']) : (int)($_GET['offset'] ?? 0);
        $batchSize = isset($input['batch_size']) ? (int)$input['batch_size'] : (int)($_GET['batch_size'] ?? 25);
        $batchSize = max(1, min($batchSize, 100)); // clamp 1..100 to keep each request fast

        // On the first batch, establish (or refresh stale) a lock so the UI can show progress.
        if ($offset === 0) {
            if (file_exists($lockFile)) {
                $lockAge = time() - filemtime($lockFile);
                if ($lockAge < 7200) {
                    sendJsonResponse([
                        'success' => false,
                        'message' => "Recalculation already in progress (started " . round($lockAge / 60) . " minutes ago)"
                    ]);
                }
                @unlink($lockFile);
            }
            @file_put_contents($lockFile, json_encode([
                'started_at' => date('Y-m-d H:i:s'),
                'pid' => safe_process_id(),
                'formula_version' => $formula['version']
            ]));
        }

        // Total users eligible for matching (recomputed each batch - cheap COUNT).
        $totalUsers = (int)$pdo->query("
            SELECT COUNT(*) FROM (
                SELECT DISTINCT tr.user_id
                FROM transfer_requests tr
                INNER JOIN users u ON tr.user_id = u.id
                WHERE tr.status IN ('active', 'open', 'pending')
                AND u.approval_status = 'approved'
            ) t
        ")->fetchColumn();

        // Fetch only this batch of users (stable ordering by user_id for deterministic paging).
        $stmt = $pdo->prepare("
            SELECT DISTINCT tr.user_id, u.name, u.role
            FROM transfer_requests tr
            INNER JOIN users u ON tr.user_id = u.id
            WHERE tr.status IN ('active', 'open', 'pending')
            AND u.approval_status = 'approved'
            ORDER BY tr.user_id
            LIMIT ? OFFSET ?
        ");
        $stmt->bindValue(1, $batchSize, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        try {
            $engine = new UnifiedMatchingEngine($pdo);
        } catch (Exception $e) {
            if (file_exists($lockFile)) @unlink($lockFile);
            throw new Exception('Failed to initialize UnifiedMatchingEngine: ' . $e->getMessage());
        }

        $processed = 0;
        $errors = 0;
        $errorMessages = [];
        $matchesCreated = 0;

        foreach ($users as $user) {
            try {
                $matches = $engine->calculateMatchesForUser($user['user_id'], 50);
                $matchesCreated += is_array($matches) ? count($matches) : 0;
                $processed++;
            } catch (\Throwable $e) {
                $errors++;
                $errorMessages[] = "User {$user['user_id']}: " . $e->getMessage();
                error_log("[recalculate-all-matches] batch error for user {$user['user_id']}: " . $e->getMessage());
            }
        }

        $nextOffset = $offset + count($users);
        $done = (count($users) < $batchSize) || ($nextOffset >= $totalUsers);

        $response = [
            'success' => true,
            'done' => $done,
            'offset' => $offset,
            'next_offset' => $nextOffset,
            'batch_size' => $batchSize,
            'batch_processed' => $processed,
            'batch_errors' => $errors,
            'batch_matches_created' => $matchesCreated,
            'total_users' => $totalUsers,
            'progress_percent' => $totalUsers > 0 ? round(min(100, ($nextOffset / $totalUsers) * 100), 1) : 100,
            'duration_seconds' => round(microtime(true) - $startTime, 2)
        ];

        if (!empty($errorMessages)) {
            $response['error_samples'] = array_slice($errorMessages, 0, 5);
        }

        // On the final batch, attach full statistics and release the lock.
        if ($done) {
            if (file_exists($lockFile)) @unlink($lockFile);
            $stats = $pdo->query("
                SELECT 
                    COUNT(*) as total,
                    AVG(total_score) as avg_score,
                    MIN(total_score) as min_score,
                    MAX(total_score) as max_score,
                    SUM(CASE WHEN total_score >= 85 THEN 1 ELSE 0 END) as perfect,
                    SUM(CASE WHEN total_score >= 70 AND total_score < 85 THEN 1 ELSE 0 END) as excellent,
                    SUM(CASE WHEN total_score >= 55 AND total_score < 70 THEN 1 ELSE 0 END) as good,
                    SUM(CASE WHEN total_score < 55 THEN 1 ELSE 0 END) as fair_low
                FROM match_scores
            ")->fetch(PDO::FETCH_ASSOC);

            $response['message'] = 'Match recalculation completed successfully using UnifiedMatchingEngine v' . $formula['version'];
            $response['final_stats'] = [
                'total_matches' => (int)($stats['total'] ?? 0),
                'avg_score' => round($stats['avg_score'] ?? 0, 1),
                'min_score' => (int)($stats['min_score'] ?? 0),
                'max_score' => (int)($stats['max_score'] ?? 0),
                'perfect_matches' => (int)($stats['perfect'] ?? 0),
                'excellent_matches' => (int)($stats['excellent'] ?? 0),
                'good_matches' => (int)($stats['good'] ?? 0),
                'fair_low_matches' => (int)($stats['fair_low'] ?? 0)
            ];
            $response['formula_used'] = [
                'version' => $formula['version'],
                'subject' => $formula['components']['subject']['max'],
                'phase' => $formula['components']['phase']['max'],
                'location' => $formula['components']['location']['max'],
                'grade' => $formula['components']['grade']['max']
            ];
        }

        sendJsonResponse($response);
    }
    
    if ($action === 'start' || $action === 'recalculate_all') {
        // Check for existing lock
        if (file_exists($lockFile)) {
            $lockAge = time() - filemtime($lockFile);
            if ($lockAge < 7200) { // 2 hours
                sendJsonResponse([
                    'success' => false,
                    'message' => "Recalculation already in progress (started " . round($lockAge / 60) . " minutes ago)",
                    'lock_file' => $lockFile
                ]);
            }
            unlink($lockFile);
        }
        
        // Create lock
        file_put_contents($lockFile, json_encode([
            'started_at' => date('Y-m-d H:i:s'),
            'pid' => safe_process_id(),
            'formula_version' => $formula['version']
        ]));
        
        try {
            $engine = new UnifiedMatchingEngine($pdo);
        } catch (Exception $e) {
            if (file_exists($lockFile)) unlink($lockFile);
            throw new Exception('Failed to initialize UnifiedMatchingEngine: ' . $e->getMessage());
        }
        
        // Get all users with active transfer requests
        $users = $pdo->query("
            SELECT DISTINCT tr.user_id, u.name, u.role
            FROM transfer_requests tr
            INNER JOIN users u ON tr.user_id = u.id
            WHERE tr.status IN ('active', 'open', 'pending')
            AND u.approval_status = 'approved'
            ORDER BY tr.user_id
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        $totalUsers = count($users);
        $processed = 0;
        $errors = 0;
        $errorMessages = [];
        $totalMatchesCreated = 0;
        
        foreach ($users as $user) {
            try {
                $matches = $engine->calculateMatchesForUser($user['user_id'], 50);
                $totalMatchesCreated += count($matches);
                $processed++;
            } catch (Exception $e) {
                $errors++;
                $errorMessages[] = "User {$user['user_id']}: " . $e->getMessage();
                error_log("Match calc error for user {$user['user_id']}: " . $e->getMessage());
            }
        }
        
        // Get updated statistics
        $stats = $pdo->query("
            SELECT 
                COUNT(*) as total,
                AVG(total_score) as avg_score,
                SUM(CASE WHEN total_score >= 85 THEN 1 ELSE 0 END) as perfect,
                SUM(CASE WHEN total_score >= 70 AND total_score < 85 THEN 1 ELSE 0 END) as excellent
            FROM match_scores
        ")->fetch(PDO::FETCH_ASSOC);
        
        // Remove lock
        if (file_exists($lockFile)) {
            unlink($lockFile);
        }
        
        $duration = round(microtime(true) - $startTime, 2);
        
        $response = [
            'success' => true,
            'message' => 'Match recalculation completed successfully using UnifiedMatchingEngine',
            'stats' => [
                'users_processed' => $processed,
                'users_errors' => $errors,
                'total_users' => $totalUsers,
                'total_matches' => (int)($stats['total'] ?? 0),
                'avg_score' => round($stats['avg_score'] ?? 0, 1),
                'perfect_matches' => (int)($stats['perfect'] ?? 0),
                'excellent_matches' => (int)($stats['excellent'] ?? 0),
                'duration_seconds' => $duration
            ],
            'formula_used' => [
                'version' => $formula['version'],
                'location' => $formula['components']['location']['max'],
                'phase' => $formula['components']['phase']['max'],
                'grade' => $formula['components']['grade']['max'],
                'subject' => $formula['components']['subject']['max']
            ]
        ];
        
        if (!empty($errorMessages)) {
            $response['error_samples'] = array_slice($errorMessages, 0, 5);
        }
        
        sendJsonResponse($response);
    }
    
    sendJsonResponse([
        'success' => false,
        'message' => 'Unknown action: ' . $action,
        'valid_actions' => ['status', 'preview', 'start']
    ], 400);
    
} catch (\Throwable $e) {
    // v3.2.0 FIX: Catch Throwable (not just Exception) so PHP 7+ Errors like TypeError
    // also produce a clean JSON body instead of an empty response that breaks the client
    // with "Unexpected end of JSON input".
    if (isset($lockFile) && file_exists($lockFile)) {
        @unlink($lockFile);
    }
    
    error_log('[recalculate-all-matches] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    
    sendJsonResponse([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage(),
        'type' => get_class($e),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ], 500);
}
