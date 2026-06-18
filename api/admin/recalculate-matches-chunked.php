<?php
/**
 * Chunked Match Recalculation API
 * Processes matches in small batches to avoid server timeouts
 * 
 * Supports two modes:
 * 1. init - Get total users and start batch processing
 * 2. process - Process a batch of users starting from offset
 */
header('Content-Type: application/json');

// Prevent buffering issues
if (ob_get_level()) ob_end_clean();

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';

// Increase limits for batch processing
set_time_limit(60);
ini_set('max_execution_time', 60);

if (!Auth::check() || !Auth::isAdminLevel()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'init';
$batchSize = min(20, max(5, (int)($input['batch_size'] ?? 10))); // 5-20 users per batch

global $pdo;
$engine = new UnifiedMatchingEngine($pdo);

try {
    if ($action === 'init') {
        // Get all eligible users for matching
        $stmt = $pdo->prepare("
            SELECT DISTINCT u.id, u.role
            FROM users u
            INNER JOIN transfer_requests tr ON u.id = tr.user_id
            WHERE tr.status = 'active'
              AND u.approval_status = 'approved'
              AND u.status = 'active'
            ORDER BY u.id
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by role
        $usersByRole = [];
        foreach ($users as $user) {
            $role = strtolower($user['role']);
            if (!isset($usersByRole[$role])) {
                $usersByRole[$role] = [];
            }
            $usersByRole[$role][] = $user['id'];
        }
        
        // Calculate total pairs
        $totalPairs = 0;
        foreach ($usersByRole as $roleUsers) {
            $n = count($roleUsers);
            if ($n >= 2) {
                $totalPairs += ($n * ($n - 1)) / 2;
            }
        }
        
        // Clean up obsolete matches first
        $cleanupStmt = $pdo->prepare("
            DELETE ms FROM match_scores ms
            LEFT JOIN transfer_requests tr_a ON ms.user_a_id = tr_a.user_id AND tr_a.status = 'active'
            LEFT JOIN transfer_requests tr_b ON ms.user_b_id = tr_b.user_id AND tr_b.status = 'active'
            WHERE tr_a.id IS NULL OR tr_b.id IS NULL
        ");
        $cleanupStmt->execute();
        $deletedObsolete = $cleanupStmt->rowCount();
        
        // Store session data for batch processing
        $sessionId = bin2hex(random_bytes(16));
        $sessionData = [
            'users_by_role' => $usersByRole,
            'total_users' => count($users),
            'total_pairs' => $totalPairs,
            'created_at' => time()
        ];
        
        // Store in a temp file (simpler than database session)
        $sessionPath = sys_get_temp_dir() . '/match_recalc_' . $sessionId . '.json';
        file_put_contents($sessionPath, json_encode($sessionData));
        
        echo json_encode([
            'success' => true,
            'action' => 'init',
            'session_id' => $sessionId,
            'total_users' => count($users),
            'total_pairs' => $totalPairs,
            'deleted_obsolete' => $deletedObsolete,
            'batch_size' => $batchSize,
            'formula_version' => UnifiedMatchingEngine::FORMULA_VERSION
        ]);
        exit;
    }
    
    if ($action === 'process') {
        $sessionId = $input['session_id'] ?? '';
        $currentRole = $input['current_role'] ?? '';
        $userIndexStart = (int)($input['user_index_start'] ?? 0);
        
        if (!$sessionId) {
            echo json_encode(['success' => false, 'message' => 'Session ID required']);
            exit;
        }
        
        // Load session data
        $sessionPath = sys_get_temp_dir() . '/match_recalc_' . $sessionId . '.json';
        if (!file_exists($sessionPath)) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please restart.']);
            exit;
        }
        
        $sessionData = json_decode(file_get_contents($sessionPath), true);
        $usersByRole = $sessionData['users_by_role'];
        
        // Find current role to process
        $roles = array_keys($usersByRole);
        $roleIndex = $currentRole ? array_search($currentRole, $roles) : 0;
        
        if ($roleIndex === false) {
            $roleIndex = 0;
        }
        
        $stats = [
            'created' => 0,
            'skipped' => 0,
            'errors' => 0,
            'pairs_processed' => 0
        ];
        
        $done = false;
        $nextRole = $currentRole ?: $roles[0];
        $nextUserIndex = $userIndexStart;
        $pairsThisBatch = 0;
        $maxPairsPerBatch = 50; // Process up to 50 pairs per request
        
        // Process batches until we hit limit or finish
        while (!$done && $pairsThisBatch < $maxPairsPerBatch) {
            if ($roleIndex >= count($roles)) {
                $done = true;
                break;
            }
            
            $currentRoleName = $roles[$roleIndex];
            $userIds = $usersByRole[$currentRoleName];
            $userCount = count($userIds);
            
            if ($userCount < 2) {
                $roleIndex++;
                $nextUserIndex = 0;
                $nextRole = $roleIndex < count($roles) ? $roles[$roleIndex] : '';
                continue;
            }
            
            // Process pairs for this user
            for ($i = $nextUserIndex; $i < $userCount && $pairsThisBatch < $maxPairsPerBatch; $i++) {
                for ($j = $i + 1; $j < $userCount && $pairsThisBatch < $maxPairsPerBatch; $j++) {
                    $pairsThisBatch++;
                    $stats['pairs_processed']++;
                    
                    try {
                        $userA = $engine->getUserMatchProfile($userIds[$i]);
                        $userB = $engine->getUserMatchProfile($userIds[$j]);
                        
                        if (!$userA || !$userB) {
                            $stats['skipped']++;
                            continue;
                        }
                        
                        if (!$userA['transfer_request_id'] || !$userB['transfer_request_id']) {
                            $stats['skipped']++;
                            continue;
                        }
                        
                        $scores = $engine->calculateMatchScore($userA, $userB);
                        
                        if ($scores['disqualified'] || $scores['total_score'] < UnifiedMatchingEngine::MIN_SCORE_TO_STORE) {
                            $stats['skipped']++;
                            continue;
                        }
                        
                        $saved = $engine->saveMatchScore($userIds[$i], $userIds[$j], $scores);
                        if ($saved) {
                            $stats['created']++;
                        } else {
                            $stats['skipped']++;
                        }
                        
                    } catch (Exception $e) {
                        $stats['errors']++;
                        error_log("Chunked recalc error: " . $e->getMessage());
                    }
                }
                
                // Update next starting position
                if ($pairsThisBatch >= $maxPairsPerBatch) {
                    // Check if we finished this user's pairs
                    if ($j >= $userCount) {
                        $nextUserIndex = $i + 1;
                    } else {
                        $nextUserIndex = $i; // Need to continue from this user
                    }
                    $nextRole = $currentRoleName;
                    break;
                }
            }
            
            // Move to next role if we finished this one
            if ($i >= $userCount - 1 || ($i >= $userCount - 1 && $j >= $userCount)) {
                $roleIndex++;
                $nextUserIndex = 0;
                $nextRole = $roleIndex < count($roles) ? $roles[$roleIndex] : '';
                
                if ($roleIndex >= count($roles)) {
                    $done = true;
                }
            }
        }
        
        // Get current total matches
        $countStmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores");
        $totalMatches = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        
        // Cleanup session if done
        if ($done && file_exists($sessionPath)) {
            unlink($sessionPath);
        }
        
        echo json_encode([
            'success' => true,
            'action' => 'process',
            'done' => $done,
            'next_role' => $nextRole,
            'next_user_index' => $nextUserIndex,
            'stats' => $stats,
            'total_matches' => $totalMatches,
            'session_id' => $done ? null : $sessionId
        ]);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Invalid action. Use init or process.']);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("recalculate-matches-chunked.php error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
