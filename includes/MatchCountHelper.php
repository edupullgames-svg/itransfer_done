<?php
/**
 * MatchCountHelper v2.7.0
 * 
 * UNIFIED match counting function to ensure consistent counts across:
 * - Dashboard stats (/api/dashboard/stats.php)
 * - Match count API (/api/matches/count.php)
 * - Transfer matches API (/api/transfer/matches.php)
 * - Mobile navigation badges
 * 
 * This eliminates the discrepancy where different pages show different counts.
 */

class MatchCountHelper {
    
    private static $phaseAdjacency = [
        'Junior Primary' => ['Upper Primary'],
        'Upper Primary' => ['Junior Primary', 'Junior Secondary'],
        'Junior Secondary' => ['Upper Primary', 'Senior Secondary'],
        'Senior Secondary' => ['Junior Secondary']
    ];
    
    /**
     * Get the unified match count for a user
     * This is the ONLY function that should be used to count matches
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     * @param string $userPlan User's subscription plan
     * @param bool $returnDetails If true, returns full array; if false, returns just count (default)
     * @return int|array Match count or detailed array
     */
    public static function getMatchCount($pdo, $userId, $userPlan = null, $returnDetails = false) {
        require_once __DIR__ . '/PlanHelper.php';
        require_once __DIR__ . '/UnifiedMatchingEngine.php';
        
        // Get user plan if not provided
        if ($userPlan === null) {
            $userPlan = PlanHelper::getUserPlan($pdo, $userId);
        }
        
        $isPremium = PlanHelper::isPremium($userPlan);
        $isStandard = PlanHelper::isStandard($userPlan);
        
        // v3.2.2 CRITICAL FIX: Use the SAME threshold as the dashboard matches list.
        // Previously this counter used 40/35/30 while /api/transfer/matches.php used a
        // higher threshold, so the navigation badge showed a count (e.g. "4 matches")
        // but the matches page rendered empty because those matches scored below the
        // display threshold. Sourcing the threshold from UnifiedMatchingEngine guarantees
        // the badge count and the rendered list are always consistent.
        $minScore = UnifiedMatchingEngine::getMinScoreForPlan($userPlan);
        
        // Get user's phases
        $userPhasesStmt = $pdo->prepare("SELECT DISTINCT phase FROM user_phase_assignments WHERE user_id = ?");
        $userPhasesStmt->execute([$userId]);
        $userPhases = $userPhasesStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get all potential matches with their grades in a SINGLE query for efficiency
        $stmt = $pdo->prepare("
            SELECT DISTINCT 
                CASE WHEN ms.user_a_id = :uid1 THEN ms.user_b_id ELSE ms.user_a_id END as match_user_id,
                ms.total_score
            FROM match_scores ms
            INNER JOIN users ua ON ms.user_a_id = ua.id
            INNER JOIN users ub ON ms.user_b_id = ub.id
            WHERE (ms.user_a_id = :uid2 OR ms.user_b_id = :uid3) 
            AND ms.user_a_id != ms.user_b_id
            AND ms.total_score >= :min_score
            AND ua.approval_status = 'approved'
            AND ub.approval_status = 'approved'
            AND ua.status = 'active'
            AND ub.status = 'active'
            AND UPPER(TRIM(ua.role)) = UPPER(TRIM(ub.role))
            AND (
                EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_a_id AND status = 'active')
                AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = ms.user_b_id AND status = 'active')
            )
            -- v3.3.0 SCHOOL EXCLUSION: don't count a match where both educators currently
            -- work at the SAME school, so the badge stays consistent with the matches list.
            AND NOT EXISTS (
                SELECT 1
                FROM transfer_requests tra_same
                JOIN transfer_requests trb_same
                    ON (
                        (tra_same.current_school_id IS NOT NULL
                            AND tra_same.current_school_id = trb_same.current_school_id)
                        OR (tra_same.current_school IS NOT NULL AND tra_same.current_school <> ''
                            AND LOWER(TRIM(tra_same.current_school)) = LOWER(TRIM(trb_same.current_school)))
                    )
                WHERE tra_same.user_id = ms.user_a_id AND tra_same.status = 'active'
                  AND trb_same.user_id = ms.user_b_id AND trb_same.status = 'active'
            )
            ORDER BY ms.total_score DESC
        ");
        $stmt->execute([
            ':uid1' => $userId,
            ':uid2' => $userId,
            ':uid3' => $userId,
            ':min_score' => $minScore
        ]);
        $potentialMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $count = 0;
        $matchUserIds = [];
        
        // Apply phase filtering for premium users ONLY if they have phases assigned
        if ($isPremium && !empty($userPhases)) {
            foreach ($potentialMatches as $match) {
                $matchUserId = $match['match_user_id'];
                
                // Skip duplicates
                if (in_array($matchUserId, $matchUserIds)) {
                    continue;
                }
                
                // Get match user's grades
                $gradesStmt = $pdo->prepare("SELECT DISTINCT grade_level FROM user_grades WHERE user_id = ?");
                $gradesStmt->execute([$matchUserId]);
                $matchGrades = $gradesStmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Calculate phases from grades
                $matchPhases = self::calculatePhasesFromGrades($matchGrades);
                
                // Check phase compatibility
                $hasRelevantPhase = self::hasCompatiblePhase($userPhases, $matchPhases);
                
                if ($hasRelevantPhase) {
                    $count++;
                    $matchUserIds[] = $matchUserId;
                }
            }
        } else {
            // Non-premium users or users without phases: count all unique matches
            foreach ($potentialMatches as $match) {
                $matchUserId = $match['match_user_id'];
                if (!in_array($matchUserId, $matchUserIds)) {
                    $count++;
                    $matchUserIds[] = $matchUserId;
                }
            }
        }
        
        $result = [
            'count' => $count,
            'min_score' => $minScore,
            'plan' => $userPlan,
            'debug' => [
                'user_id' => $userId,
                'is_premium' => $isPremium,
                'user_phases' => $userPhases,
                'potential_matches' => count($potentialMatches),
                'filtered_count' => $count
            ]
        ];
        
        return $returnDetails ? $result : $count;
    }
    
    /**
     * Calculate phases from grade levels
     */
    public static function calculatePhasesFromGrades($grades) {
        $phases = [];
        if (empty($grades)) return $phases;
        
        $grades = array_map('intval', $grades);
        
        if (array_intersect($grades, [1, 2, 3])) {
            $phases[] = "Junior Primary";
        }
        if (array_intersect($grades, [4, 5, 6, 7])) {
            $phases[] = "Upper Primary";
        }
        if (array_intersect($grades, [8, 9])) {
            $phases[] = "Junior Secondary";
        }
        if (array_intersect($grades, [10, 11, 12])) {
            $phases[] = "Senior Secondary";
        }
        
        return $phases;
    }
    
    /**
     * Check if user phases are compatible with match phases
     */
    public static function hasCompatiblePhase($userPhases, $matchPhases) {
        if (empty($matchPhases)) {
            // No phases means can't filter, include
            return true;
        }
        
        foreach ($userPhases as $userPhase) {
            // Direct phase match
            if (in_array($userPhase, $matchPhases)) {
                return true;
            }
            
            // Adjacent phase match (educationally compatible)
            $adjacentPhases = self::$phaseAdjacency[$userPhase] ?? [];
            foreach ($adjacentPhases as $adjacentPhase) {
                if (in_array($adjacentPhase, $matchPhases)) {
                    return true;
                }
            }
        }
        
        return false;
    }
}
