<?php
/**
 * Match Calculator Cron Job
 * Runs every 15 minutes to calculate matches for users with new/updated transfer requests
 * 
 * NOW USES: UnifiedMatchingEngine v3.2.0 with FIXED matching
 * 
 * FIXED MATCHING (v3.2.0):
 * - Subject: EXACT matching (Accounting=Accounting, Math=Math) - 40%
 * - Phase: Exact + adjacent phase support - 25%
 * - Location: Mutual + one-way matches supported - 20%
 * - Grade: Grade overlap scoring - 15%
 * - NO EARLY DISQUALIFICATION - graduated scoring instead
 * - Matches scoring 50%+ are stored for broader discovery
 * 
 * DISPLAY THRESHOLD: 65% for ALL plans
 * Premium value = contact access (phone, WhatsApp, escrow), not fewer matches
 * 
 * cPanel Cron Setup:
 * Command: /usr/bin/php /home/itransfe/public_html/cron/match_calculator.php
 * Schedule: Every 15 minutes (*/15 * * * *)
 * 
 * @version 3.2.0 - FIXED matching with no early disqualification
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !isset($_GET['cron_key'])) {
    die('This script can only be run from the command line or with valid cron key');
}

// Optional cron key for web-based cron services
$validCronKey = 'itransfer_match_cron_2024_secure';
if (isset($_GET['cron_key']) && $_GET['cron_key'] !== $validCronKey) {
    die('Invalid cron key');
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/UnifiedMatchingEngine.php';
require_once __DIR__ . '/../includes/EmailService.php';
require_once __DIR__ . '/../includes/NotificationService.php';

// Set execution time limit for long-running job
set_time_limit(300); // 5 minutes max

$startTime = microtime(true);
$logFile = __DIR__ . '/../logs/match_calculator_' . date('Y-m-d') . '.log';

function logMessage($message, $logFile) {
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] $message\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    if (php_sapi_name() === 'cli') {
        echo $logEntry;
    }
}

try {
    logMessage("=== Match Calculator Started (Using UnifiedMatchingEngine v3.2.0 - ENHANCED Mode) ===", $logFile);
    
    $matchingEngine = new UnifiedMatchingEngine($pdo);
    $emailService = new EmailService($pdo);
    $notificationService = new NotificationService($pdo);
    
    // v3.0.0: CRITICAL FIX for multi-request users
    // Get ALL users with active transfer requests that need match recalculation
    // Each user may have multiple transfer requests to different regions
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id as user_id, u.name, u.email, u.role,
               (SELECT COUNT(*) FROM transfer_requests tr2 WHERE tr2.user_id = u.id AND tr2.status = 'active') as request_count
        FROM users u
        INNER JOIN transfer_requests tr ON tr.user_id = u.id
        LEFT JOIN match_scores ms ON (ms.user_a_id = u.id OR ms.user_b_id = u.id)
        WHERE tr.status IN ('active', 'open', 'pending')
        AND u.status = 'active'
        AND u.approval_status = 'approved'
        AND (
            ms.id IS NULL 
            OR ms.last_calculated < DATE_SUB(NOW(), INTERVAL 1 HOUR)
            OR tr.updated_at > ms.last_calculated
        )
        GROUP BY u.id, u.name, u.email, u.role
        ORDER BY tr.created_at DESC
        LIMIT 100
    ");
    $stmt->execute();
    $usersToProcess = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $processedCount = 0;
    $matchesFound = 0;
    $emailsSent = 0;
    
    foreach ($usersToProcess as $user) {
        $userId = $user['user_id'];
        $userRole = $user['role'];
        
        try {
            // Get all candidates with active transfer requests of the same role
            $candidateStmt = $pdo->prepare("
                SELECT DISTINCT u.id
                FROM users u
                JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
                WHERE u.id != ?
                AND u.status = 'active'
                AND u.approval_status = 'approved'
                AND u.role = ?
                LIMIT 100
            ");
            $candidateStmt->execute([$userId, $userRole]);
            $candidateIds = $candidateStmt->fetchAll(PDO::FETCH_COLUMN);
            
            // v3.0.0: Get user profile WITH ALL transfer requests
            $userProfile = $matchingEngine->getUserMatchProfile($userId);
            if (!$userProfile || empty($userProfile['all_transfer_requests'])) {
                continue;
            }
            
            $highMatches = [];
            
            foreach ($candidateIds as $candidateId) {
                $candidateProfile = $matchingEngine->getUserMatchProfile($candidateId);
                if (!$candidateProfile || empty($candidateProfile['all_transfer_requests'])) continue;
                
                // v3.0.0 FIX: For multi-request users, try ALL combinations of transfer requests
                // to find the best matching pair (highest score)
                $bestScore = null;
                $bestUserRequest = null;
                $bestCandidateRequest = null;
                
                foreach ($userProfile['all_transfer_requests'] as $userRequest) {
                    foreach ($candidateProfile['all_transfer_requests'] as $candidateRequest) {
                        // Create temporary profiles with specific request data for scoring
                        $userWithRequest = $userProfile;
                        $userWithRequest['transfer_request_id'] = $userRequest['transfer_request_id'];
                        $userWithRequest['current_region'] = $userRequest['current_region'];
                        $userWithRequest['current_circuit'] = $userRequest['current_circuit'];
                        $userWithRequest['desired_region'] = $userRequest['desired_region'];
                        $userWithRequest['desired_circuit'] = $userRequest['desired_circuit'];
                        $userWithRequest['current_region_name'] = $userRequest['current_region_name'];
                        $userWithRequest['desired_region_name'] = $userRequest['desired_region_name'];
                        
                        $candidateWithRequest = $candidateProfile;
                        $candidateWithRequest['transfer_request_id'] = $candidateRequest['transfer_request_id'];
                        $candidateWithRequest['current_region'] = $candidateRequest['current_region'];
                        $candidateWithRequest['current_circuit'] = $candidateRequest['current_circuit'];
                        $candidateWithRequest['desired_region'] = $candidateRequest['desired_region'];
                        $candidateWithRequest['desired_circuit'] = $candidateRequest['desired_circuit'];
                        $candidateWithRequest['current_region_name'] = $candidateRequest['current_region_name'];
                        $candidateWithRequest['desired_region_name'] = $candidateRequest['desired_region_name'];
                        
                        $scores = $matchingEngine->calculateMatchScore($userWithRequest, $candidateWithRequest);
                        
                        // Track the best match across all request combinations
                        // v3.2.0: Store from 50% to support broader discovery (all plans see 65%+)
                        if (!$scores['disqualified'] && 
                            $scores['total_score'] >= UnifiedMatchingEngine::MIN_SCORE_TO_STORE &&
                            ($bestScore === null || $scores['total_score'] > $bestScore['total_score'])) {
                            $bestScore = $scores;
                            $bestUserRequest = $userRequest;
                            $bestCandidateRequest = $candidateRequest;
                        }
                    }
                }
                
                // Save the best match found for this candidate (50%+ stored, 65%+ displayed)
                if ($bestScore !== null && $bestScore['total_score'] >= UnifiedMatchingEngine::MIN_SCORE_TO_STORE) {
                    $matchingEngine->saveMatchScore($userId, $candidateId, $bestScore);
                    $matchesFound++;
                    
                    // Track high-quality matches for notifications
                    if ($bestScore['total_score'] >= 70) {
                        $highMatches[] = [
                            'candidate' => $candidateProfile,
                            'scores' => $bestScore
                        ];
                    }
                }
            }
            
            // Notify about new high-quality matches
            foreach ($highMatches as $match) {
                try {
                    $notificationService->createUserNotification(
                        $userId,
                        'New Match Found!',
                        "We found a potential transfer match: {$match['candidate']['name']} from {$match['candidate']['current_region_name']}. Match score: {$match['scores']['total_score']}%",
                        'match',
                        "/dashboard/matches?highlight={$match['candidate']['id']}"
                    );
                    
                    // Send email for excellent matches (score >= 80)
                    if ($match['scores']['total_score'] >= 80) {
                        try {
                            $emailService->send(
                                $user['email'],
                                "Excellent Match Found - {$match['candidate']['name']} ({$match['scores']['total_score']}% match)",
                                'match_found',
                                [
                                    'name' => $user['name'],
                                    'match_name' => $match['candidate']['name'],
                                    'match_school' => $match['candidate']['current_school_name'] ?? 'Not specified',
                                    'match_region' => $match['candidate']['current_region_name'] ?? 'Not specified',
                                    'match_score' => $match['scores']['total_score'],
                                    'match_quality' => $match['scores']['match_quality'],
                                    'view_url' => BASE_URL . "/dashboard/matches?highlight={$match['candidate']['id']}"
                                ]
                            );
                            $emailsSent++;
                            
                            // Mark as notified
                            $updateStmt = $pdo->prepare("
                                UPDATE match_scores 
                                SET notified_at = NOW() 
                                WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
                            ");
                            $updateStmt->execute([$userId, $match['candidate']['id'], $match['candidate']['id'], $userId]);
                            
                        } catch (Exception $e) {
                            logMessage("Email error for user $userId: " . $e->getMessage(), $logFile);
                        }
                    }
                } catch (Exception $e) {
                    logMessage("Notification error for user $userId: " . $e->getMessage(), $logFile);
                }
            }
            
            $processedCount++;
            
        } catch (Exception $e) {
            logMessage("Error processing user $userId: " . $e->getMessage(), $logFile);
        }
        
        // Small delay to prevent overloading
        usleep(50000); // 50ms
    }
    
    $executionTime = round(microtime(true) - $startTime, 2);
    
    logMessage("=== Match Calculator Completed ===", $logFile);
    logMessage("Formula: UnifiedMatchingEngine v3.2.0 ENHANCED (Subject 40 + Phase 25 + Location 20 + Grade 15 = 100)", $logFile);
    logMessage("Display Threshold: 65% for ALL plans (Premium = contact access)", $logFile);
    logMessage("Users processed: $processedCount", $logFile);
    logMessage("Total matches found: $matchesFound", $logFile);
    logMessage("Emails sent: $emailsSent", $logFile);
    logMessage("Execution time: {$executionTime}s", $logFile);
    
    // Output for cron log
    echo json_encode([
        'success' => true,
        'formula_version' => '3.2.0',
        'users_processed' => $processedCount,
        'matches_found' => $matchesFound,
        'emails_sent' => $emailsSent,
        'execution_time' => $executionTime,
        'display_threshold' => 65,
        'store_threshold' => UnifiedMatchingEngine::MIN_SCORE_TO_STORE
    ]);
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage(), $logFile);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit(1);
}
