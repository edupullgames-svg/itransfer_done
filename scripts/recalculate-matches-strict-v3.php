<?php
/**
 * Recalculate All Matches with FIXED Algorithm v3.2.0
 * 
 * This script clears all existing matches and recalculates them using the
 * FIXED matching algorithm that:
 * - Uses EXACT subject matching (Accounting=Accounting, Math=Math)
 * - Uses graduated scoring instead of early disqualification
 * - Allows adjacent phase matching with reduced score
 * - Supports one-way location matches with reduced score
 * - NEVER disqualifies except for role mismatch
 * - Stores matches 50%+ for broader discovery
 * - Displays matches 65%+ to all users
 * 
 * FIX: With 900 teachers, the old algorithm was disqualifying too aggressively.
 * Now all factors contribute to the total score without early disqualification.
 * 
 * Usage: php scripts/recalculate-matches-strict-v3.php
 * Or via web: ?token=iTransfer_Recalc_v32_2026
 * 
 * @version 3.2.0
 */

// Can be run from CLI or with a secure token
$validToken = 'iTransfer_Recalc_v32_' . date('Y');
$fromCli = php_sapi_name() === 'cli';

if (!$fromCli && (!isset($_GET['token']) || $_GET['token'] !== $validToken)) {
    header('Content-Type: text/plain');
    die("This script requires a valid token or must be run from CLI.\nUsage: php scripts/recalculate-matches-strict-v3.php\nOr via web: ?token={$validToken}\n");
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/UnifiedMatchingEngine.php';

// Increase limits for batch processing
set_time_limit(600); // 10 minutes
ini_set('memory_limit', '512M');

$startTime = microtime(true);

function output($message, $isError = false) {
    $timestamp = date('Y-m-d H:i:s');
    $prefix = $isError ? '[ERROR]' : '[INFO]';
    $line = "[$timestamp] $prefix $message\n";
    echo $line;
    
    // Also log to file
    $logFile = __DIR__ . '/../logs/recalculate_strict_v3_' . date('Y-m-d') . '.log';
    file_put_contents($logFile, $line, FILE_APPEND);
}

try {
    output("=== FIXED Match Recalculation v3.2.0 Started ===");
    output("Algorithm: Subject 40% + Phase 25% + Location 20% + Grade 15% = 100%");
    output("FIX: EXACT subject matching, NO early disqualification (except role mismatch)");
    output("Minimum Score to Store: 50% (broader discovery)");
    output("Display Threshold: 65% for ALL plans");
    
    // Step 1: Clear all existing matches
    output("Step 1: Clearing all existing match_scores...");
    $pdo->exec("DELETE FROM match_scores");
    output("Cleared all existing matches.");
    
    // Step 2: Get all users with active transfer requests
    output("Step 2: Loading users with active transfer requests...");
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.name, u.role,
               COUNT(tr.id) as request_count
        FROM users u
        INNER JOIN transfer_requests tr ON u.id = tr.user_id
        WHERE tr.status = 'active'
          AND u.status = 'active'
          AND u.approval_status = 'approved'
        GROUP BY u.id, u.name, u.role
        ORDER BY u.role, u.id
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $userCount = count($users);
    output("Found $userCount users with active transfer requests");
    
    if ($userCount < 2) {
        output("Not enough users to calculate matches. Exiting.");
        exit;
    }
    
    // Group users by role
    $usersByRole = [];
    foreach ($users as $user) {
        $role = strtolower($user['role']);
        if (!isset($usersByRole[$role])) {
            $usersByRole[$role] = [];
        }
        $usersByRole[$role][] = $user;
    }
    
    output("Users by role:");
    foreach ($usersByRole as $role => $roleUsers) {
        output("  - " . ucfirst($role) . ": " . count($roleUsers) . " users");
    }
    
    // Step 3: Calculate matches using the new STRICT engine
    output("Step 3: Calculating matches with STRICT algorithm...");
    
    $matchingEngine = new UnifiedMatchingEngine($pdo);
    $stats = [
        'pairs_checked' => 0,
        'matches_found' => 0,
        'disqualified_role' => 0,
        'disqualified_subject' => 0,
        'disqualified_phase' => 0,
        'disqualified_grade' => 0,
        'disqualified_location' => 0,
        'below_threshold' => 0
    ];
    
    foreach ($usersByRole as $role => $roleUsers) {
        $roleUserCount = count($roleUsers);
        if ($roleUserCount < 2) {
            output("  Skipping $role - only 1 user");
            continue;
        }
        
        output("  Processing $roleUserCount users with role: $role");
        
        for ($i = 0; $i < $roleUserCount; $i++) {
            for ($j = $i + 1; $j < $roleUserCount; $j++) {
                $stats['pairs_checked']++;
                
                $userA = $matchingEngine->getUserMatchProfile($roleUsers[$i]['id']);
                $userB = $matchingEngine->getUserMatchProfile($roleUsers[$j]['id']);
                
                if (!$userA || !$userB) {
                    continue;
                }
                
                if (empty($userA['all_transfer_requests']) || empty($userB['all_transfer_requests'])) {
                    continue;
                }
                
                // Try all combinations of transfer requests to find best match
                $bestScore = null;
                $bestUserARequest = null;
                $bestUserBRequest = null;
                
                foreach ($userA['all_transfer_requests'] as $userARequest) {
                    foreach ($userB['all_transfer_requests'] as $userBRequest) {
                        // Apply request-specific data
                        $userAWithRequest = $userA;
                        $userAWithRequest['transfer_request_id'] = $userARequest['transfer_request_id'];
                        $userAWithRequest['current_region'] = $userARequest['current_region'];
                        $userAWithRequest['current_circuit'] = $userARequest['current_circuit'];
                        $userAWithRequest['desired_region'] = $userARequest['desired_region'];
                        $userAWithRequest['desired_circuit'] = $userARequest['desired_circuit'];
                        $userAWithRequest['current_region_name'] = $userARequest['current_region_name'];
                        $userAWithRequest['desired_region_name'] = $userARequest['desired_region_name'];
                        
                        $userBWithRequest = $userB;
                        $userBWithRequest['transfer_request_id'] = $userBRequest['transfer_request_id'];
                        $userBWithRequest['current_region'] = $userBRequest['current_region'];
                        $userBWithRequest['current_circuit'] = $userBRequest['current_circuit'];
                        $userBWithRequest['desired_region'] = $userBRequest['desired_region'];
                        $userBWithRequest['desired_circuit'] = $userBRequest['desired_circuit'];
                        $userBWithRequest['current_region_name'] = $userBRequest['current_region_name'];
                        $userBWithRequest['desired_region_name'] = $userBRequest['desired_region_name'];
                        
                        $scores = $matchingEngine->calculateMatchScore($userAWithRequest, $userBWithRequest, true);
                        
                        if ($scores['disqualified']) {
                            // Track disqualification reasons
                            $reason = $scores['disqualified_reason'] ?? '';
                            if (strpos($reason, 'Role') !== false) {
                                $stats['disqualified_role']++;
                            } elseif (strpos($reason, 'Subject') !== false) {
                                $stats['disqualified_subject']++;
                            } elseif (strpos($reason, 'Phase') !== false) {
                                $stats['disqualified_phase']++;
                            } elseif (strpos($reason, 'Grade') !== false) {
                                $stats['disqualified_grade']++;
                            } elseif (strpos($reason, 'Location') !== false) {
                                $stats['disqualified_location']++;
                            }
                            continue;
                        }
                        
                        // v3.2.0: Track best match (store from 50% to support broader discovery)
                        if ($scores['total_score'] >= 50 &&
                            ($bestScore === null || $scores['total_score'] > $bestScore['total_score'])) {
                            $bestScore = $scores;
                            $bestUserARequest = $userARequest;
                            $bestUserBRequest = $userBRequest;
                        } elseif ($scores['total_score'] < 50) {
                            $stats['below_threshold']++;
                        }
                    }
                }
                
                // v3.2.0: Save the best match if found (store from 50% for broader discovery)
                if ($bestScore !== null && $bestScore['total_score'] >= 50) {
                    $matchingEngine->saveMatchScore($roleUsers[$i]['id'], $roleUsers[$j]['id'], $bestScore);
                    $stats['matches_found']++;
                    
                    if ($stats['matches_found'] <= 10 || $stats['matches_found'] % 50 === 0) {
                        output("    Match #{$stats['matches_found']}: {$userA['name']} <-> {$userB['name']} = {$bestScore['total_score']}%");
                    }
                }
            }
        }
    }
    
    $executionTime = round(microtime(true) - $startTime, 2);
    
    output("");
    output("=== FIXED Match Recalculation Complete ===");
    output("Algorithm Version: 3.2.0 (No Early Disqualification)");
    output("Execution Time: {$executionTime}s");
    output("");
    output("Statistics:");
    output("  - Pairs Checked: {$stats['pairs_checked']}");
    output("  - Matches Stored (50%+): {$stats['matches_found']}");
    output("  - Role Mismatches: {$stats['disqualified_role']}");
    output("  - Below 50% Threshold: {$stats['below_threshold']}");
    output("");
    output("Display threshold: 65% for ALL plans");
    output("Premium users get: Phone, WhatsApp, and Escrow access");
    output("");
    output("The matching system now uses EXACT subject matching with graduated scoring.");
    
} catch (Exception $e) {
    output("FATAL ERROR: " . $e->getMessage(), true);
    output("Stack trace: " . $e->getTraceAsString(), true);
    exit(1);
}
