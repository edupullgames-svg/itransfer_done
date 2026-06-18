<?php
/**
 * Cron Job: Recalculate Matches
 * Run this every hour to find new matches and notify users
 * 
 * UPDATED: Now uses UnifiedMatchingEngine for consistent scoring
 * Schema: location_score, phase_score, grade_score, subject_score
 * 
 * Crontab: 0 * * * * php /path/to/api/cron/recalculate-matches.php
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';
require_once __DIR__ . '/../../includes/NotificationService.php';
require_once __DIR__ . '/../../includes/EmailService.php';

// Prevent web access
if (php_sapi_name() !== 'cli' && !isset($_GET['cron_key'])) {
    // Allow access with secret key for web-based cron services
    if (!isset($_GET['cron_key']) || $_GET['cron_key'] !== getenv('CRON_SECRET_KEY')) {
        http_response_code(403);
        echo json_encode(['error' => 'CLI or cron key access only']);
        exit;
    }
}

$notificationService = new NotificationService($pdo);
$emailService = new EmailService($pdo);
$matchingEngine = new UnifiedMatchingEngine($pdo);

// Cron jobs process the whole system, so remove the execution time cap (cron runs in
// CLI/background where no proxy timeout applies, unlike the user-facing batched tool).
@set_time_limit(0);

$startTime = microtime(true);
$matchesFound = 0;
$notificationsSent = 0;

try {
    // Clear old match_scores (older than 7 days)
    $pdo->exec("DELETE FROM match_scores WHERE last_calculated < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    
    // Get all active transfer requests
    $stmt = $pdo->query("
        SELECT DISTINCT
            tr.id as request_id,
            tr.user_id,
            u.name as user_name,
            u.email as user_email,
            u.role as user_role,
            u.subscription_plan,
            u.selected_package
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        WHERE tr.status = 'active'
          AND (tr.expires_at IS NULL OR tr.expires_at > NOW())
          AND u.status = 'active'
          AND u.approval_status = 'approved'
        ORDER BY tr.user_id
    ");
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($requests as $request) {
        $userId = $request['user_id'];
        
        // Use UnifiedMatchingEngine to calculate matches
        $matches = $matchingEngine->calculateMatchesForUser($userId, 50);
        
        foreach ($matches as $match) {
            $matchesFound++;
            
            $totalScore = $match['score']['total_score'];
            $isMutual = $match['score']['is_mutual'] ?? false;
            $matchUserId = $match['user_id'];
            $matchName = $match['name'];
            
            // Get match details for notification
            $matchStmt = $pdo->prepare("
                SELECT 
                    u.email as match_email,
                    u.profile_picture,
                    s.name as match_school,
                    r.name as match_region,
                    c.name as match_circuit,
                    p.subjects_taught as match_subjects,
                    p.grades_taught as match_grades,
                    tr.id as match_request_id
                FROM users u
                LEFT JOIN profiles p ON u.id = p.user_id
                LEFT JOIN schools s ON p.current_school_id = s.id
                LEFT JOIN circuits c ON s.circuit_id = c.id
                LEFT JOIN regions r ON c.region_id = r.id
                LEFT JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
                WHERE u.id = ?
                LIMIT 1
            ");
            $matchStmt->execute([$matchUserId]);
            $matchDetails = $matchStmt->fetch(PDO::FETCH_ASSOC);
            
            // v3.2.0: Standardized notification threshold via the canonical engine helper.
            // Previously this used a stale 70/85 split that contradicted the rest of the
            // system (dashboard, search) and produced inconsistent match visibility.
            $userPlan = $request['subscription_plan'] ?? $request['selected_package'] ?? 'free';
            $minScore = UnifiedMatchingEngine::getMinScoreForPlan($userPlan); // 65% for all plans
            
            // Only notify if score meets threshold or it's a mutual match
            if ($totalScore >= $minScore || $isMutual) {
                // Create in-app notification
                $title = $isMutual ? 'Perfect Mutual Match Found!' : 'New High-Quality Match!';
                $message = $matchName . ' from ' . ($matchDetails['match_region'] ?? 'your desired region') . ' matches your transfer preferences (' . $totalScore . '% match)!';
                
                $notificationService->createUserNotification(
                    $request['user_id'],
                    $title,
                    $message,
                    'match',
                    '/dashboard/matches'
                );
                
                // Get score breakdown for email
                $locationScore = $match['score']['location_score'] ?? 0;
                $phaseScore = $match['score']['phase_score'] ?? 0;
                $gradeScore = $match['score']['grade_score'] ?? 0;
                $subjectScore = $match['score']['subject_score'] ?? 0;
                
                $emailService->sendMatchFoundNotification(
                    $request['user_email'],
                    $request['user_name'],
                    [
                        'match_user_id' => $matchUserId,
                        'match_name' => $matchName,
                        'match_school' => $matchDetails['match_school'] ?? 'School not listed',
                        'match_region' => $matchDetails['match_region'] ?? 'Region not listed',
                        'match_circuit' => $matchDetails['match_circuit'] ?? '',
                        'match_subjects' => $matchDetails['match_subjects'] ?? '',
                        'match_grades' => $matchDetails['match_grades'] ?? '',
                        'match_profile_picture' => $matchDetails['profile_picture'] ?? '',
                        'total_score' => $totalScore,
                        'location_score' => $locationScore,
                        'phase_score' => $phaseScore,
                        'grade_score' => $gradeScore,
                        'subject_score' => $subjectScore,
                        'is_perfect_match' => $isMutual,
                        'request_id' => $request['request_id'],
                        'match_request_id' => $matchDetails['match_request_id'] ?? null
                    ]
                );
                
                // Log notification to prevent duplicates
                $logStmt = $pdo->prepare("
                    INSERT INTO match_notifications (user_id, matched_user_id, request_id, match_request_id, is_perfect_match, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE created_at = NOW()
                ");
                $logStmt->execute([
                    $request['user_id'],
                    $matchUserId,
                    $request['request_id'],
                    $matchDetails['match_request_id'] ?? null,
                    $isMutual ? 1 : 0
                ]);
                
                $notificationsSent++;
            }
        }
    }
    
    $duration = round(microtime(true) - $startTime, 2);
    
    $result = [
        'success' => true,
        'engine' => 'UnifiedMatchingEngine v' . UnifiedMatchingEngine::getFormulaInfo()['version'],
        'matches_found' => $matchesFound,
        'notifications_sent' => $notificationsSent,
        'duration_seconds' => $duration,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Log result
    error_log("Match recalculation completed (UnifiedMatchingEngine): " . json_encode($result));
    
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode($result);
    } else {
        echo "Match recalculation completed (UnifiedMatchingEngine):\n";
        echo "- Matches found: $matchesFound\n";
        echo "- Notifications sent: $notificationsSent\n";
        echo "- Duration: {$duration}s\n";
    }
    
} catch (Exception $e) {
    error_log("Match recalculation error: " . $e->getMessage());
    
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } else {
        echo "ERROR: " . $e->getMessage() . "\n";
        exit(1);
    }
}
