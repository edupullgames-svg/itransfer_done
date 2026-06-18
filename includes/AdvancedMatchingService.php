<?php
/**
 * Advanced Matching Algorithm Service
 * Tinder-like matching with scoring, mutual matches, and smart recommendations
 */

require_once __DIR__ . '/NotificationService.php';
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/UnifiedMatchingEngine.php';

class AdvancedMatchingService {
    private $pdo;
    private $notificationService;
    private $emailService;
    private $matchingEngine;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->notificationService = new NotificationService($pdo);
        $this->emailService = new EmailService();
        $this->matchingEngine = new UnifiedMatchingEngine($pdo);
    }
    
    /**
     * Calculate comprehensive match score between two users
     * Now delegates to UnifiedMatchingEngine for consistent scoring
     */
    public function calculateMatchScore($userAId, $userBId) {
        try {
            $userA = $this->matchingEngine->getUserMatchProfile($userAId);
            $userB = $this->matchingEngine->getUserMatchProfile($userBId);
            
            if (!$userA || !$userB) return null;
            
            $scores = $this->matchingEngine->calculateMatchScore($userA, $userB);
            
            if ($scores['disqualified']) {
                return [
                    'phase_score' => 0,
                    'subject_score' => 0,
                    'location_score' => 0,
                    'total_score' => 0,
                    'is_mutual_match' => false,
                    'match_quality' => 'disqualified',
                    'disqualified' => true,
                    'disqualified_reason' => $scores['disqualified_reason']
                ];
            }
            
            $this->matchingEngine->saveMatchScore($userAId, $userBId, $scores);
            
            return [
                'phase_score' => $scores['phase_score'],
                'subject_score' => $scores['subject_score'],
                'location_score' => $scores['location_score'],
                'grade_score' => $scores['grade_score'],
                'total_score' => $scores['total_score'],
                'is_mutual_match' => $scores['is_mutual'],
                'match_quality' => $scores['match_quality']
            ];
            
        } catch (Exception $e) {
            error_log("AdvancedMatchingService::calculateMatchScore error: " . $e->getMessage());
            return null;
        }
    }
    
    // Old methods removed: calculatePhaseScore, calculateSubjectScore, calculateLocationScore
    // determineTeachingPhase, checkMutualMatch, getMatchQuality, saveMatchScore
    
    /**
     * Get top matches for a user (Tinder-like feed)
     */
    public function getTopMatches($userId, $limit = 20) {
        try {
            // First, recalculate if needed
            $this->recalculateMatchesIfNeeded($userId);
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    ms.*,
                    u.id as match_user_id, u.name, u.profile_picture_url, u.gender, u.role,
                    tr.subjects_taught, tr.grades_taught,
                    tr.current_school as school_name,
                    tr.current_region as region_name,
                    tr.current_circuit as circuit_name,
                    ms.match_quality
                FROM match_scores ms
                JOIN users u ON ms.user_b_id = u.id
                LEFT JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
                WHERE ms.user_a_id = ? 
                AND u.status = 'active'
                AND (ms.match_status IS NULL OR ms.match_status NOT IN ('expired', 'completed'))
                ORDER BY ms.is_mutual_match DESC, ms.total_score DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("getTopMatches error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Record user interaction (like, skip, view, etc.)
     */
    public function recordInteraction($userId, $targetUserId, $type) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO match_interactions (user_id, target_user_id, interaction_type)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $targetUserId, $type]);
            
            // Track activity
            $this->trackActivity($userId, 'match_interaction', [
                'target_user_id' => $targetUserId,
                'type' => $type
            ]);
            
            // If like or super_like, check for mutual match
            if (in_array($type, ['like', 'super_like'])) {
                $this->checkAndNotifyMutualMatch($userId, $targetUserId, $type);
            }
            
            $this->matchingEngine->calculateAndSaveMatch($userId, $targetUserId);
            $this->matchingEngine->calculateAndSaveMatch($targetUserId, $userId);
            
            return true;
        } catch (Exception $e) {
            error_log("recordInteraction error: " . $e->getMessage());
            return false;
        }
    }
    
    private function checkAndNotifyMutualMatch($userId, $targetUserId, $type) {
        try {
            // Check if target has also liked this user
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM match_interactions
                WHERE user_id = ? AND target_user_id = ? 
                AND interaction_type IN ('like', 'super_like')
            ");
            $stmt->execute([$targetUserId, $userId]);
            $hasLikedBack = $stmt->fetchColumn() > 0;
            
            if ($hasLikedBack) {
                // Update match status
                $stmt = $this->pdo->prepare("
                    UPDATE match_scores SET match_status = 'connected', is_mutual_match = 1
                    WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
                ");
                $stmt->execute([$userId, $targetUserId, $targetUserId, $userId]);
                
                // Notify both users
                $this->notifyMutualMatch($userId, $targetUserId);
            }
        } catch (Exception $e) {
            error_log("checkAndNotifyMutualMatch error: " . $e->getMessage());
        }
    }
    
    private function notifyMutualMatch($userAId, $userBId) {
        try {
            $userA = $this->matchingEngine->getUserMatchProfile($userAId);
            $userB = $this->matchingEngine->getUserMatchProfile($userBId);
            
            if (!$userA || !$userB) return;
            
            // In-app notifications
            $this->notificationService->createUserNotification(
                $userAId,
                "It's a Match!",
                "You and {$userB['name']} both want to connect! Start chatting now.",
                'match',
                "/dashboard/chat?user={$userBId}"
            );
            
            $this->notificationService->createUserNotification(
                $userBId,
                "It's a Match!",
                "You and {$userA['name']} both want to connect! Start chatting now.",
                'match',
                "/dashboard/chat?user={$userAId}"
            );
            
            // Email notifications
            $this->sendMatchEmail($userA, $userB, 'mutual_match');
            $this->sendMatchEmail($userB, $userA, 'mutual_match');
        } catch (Exception $e) {
            error_log("notifyMutualMatch error: " . $e->getMessage());
        }
    }
    
    private function sendMatchEmail($recipient, $match, $template) {
        try {
            // Get recipient email
            $stmt = $this->pdo->prepare("SELECT email FROM users WHERE id = ?");
            $stmt->execute([$recipient['id']]);
            $email = $stmt->fetchColumn();
            
            if (!$email) return;
            
            $matchNameInitial = strtoupper(substr($match['name'] ?? 'U', 0, 1));
            
            $this->emailService->send(
                $email,
                "It's a Match! Connect with {$match['name']} on iTransfer",
                $template,
                [
                    'name' => $recipient['name'],
                    'match_name' => $match['name'],
                    'match_name_initial' => $matchNameInitial,
                    'match_school' => $match['current_school_name'] ?? 'Not specified',
                    'match_region' => $match['current_region_name'] ?? 'Not specified',
                    'match_score' => $match['total_score'] ?? 0,
                    'match_quality' => $match['match_quality'] ?? 'Good',
                    'chat_url' => BASE_URL . "/dashboard/chat?user={$match['id']}",
                    'view_url' => BASE_URL . "/dashboard/matches?highlight={$match['id']}"
                ]
            );
        } catch (Exception $e) {
            error_log("sendMatchEmail error: " . $e->getMessage());
        }
    }
    
    /**
     * Recalculate matches if stale
     * Now uses UnifiedMatchingEngine for calculations
     */
    private function recalculateMatchesIfNeeded($userId) {
        try {
            $hours = 24; // Default
            try {
                $stmt = $this->pdo->query("SELECT value FROM settings WHERE key_name = 'match_recalc_hours'");
                $hours = (int)$stmt->fetchColumn() ?: 24;
            } catch (Exception $e) {}
            
            // Get potential matches that need recalculation
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT u.id
                FROM users u
                JOIN transfer_requests tr ON u.id = tr.user_id
                LEFT JOIN match_scores ms ON (ms.user_a_id = ? AND ms.user_b_id = u.id)
                WHERE u.id != ? 
                AND u.status = 'active'
                AND tr.status = 'active'
                AND (ms.id IS NULL OR ms.last_calculated < DATE_SUB(NOW(), INTERVAL ? HOUR))
                LIMIT 50
            ");
            $stmt->execute([$userId, $userId, $hours]);
            $candidates = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($candidates as $candidateId) {
                $this->matchingEngine->calculateAndSaveMatch($userId, $candidateId);
            }
        } catch (Exception $e) {
            error_log("recalculateMatchesIfNeeded error: " . $e->getMessage());
        }
    }
    
    /**
     * Track user activity for engagement
     */
    public function trackActivity($userId, $type, $data = []) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO user_activity (user_id, activity_type, activity_data)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $type, json_encode($data)]);
            
            // Update last active
            $stmt = $this->pdo->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?");
            $stmt->execute([$userId]);
        } catch (Exception $e) {
            error_log("trackActivity error: " . $e->getMessage());
        }
    }
    
    /**
     * Batch calculate all matches for all users
     * Now uses UnifiedMatchingEngine
     */
    public function batchCalculateMatches($limit = 1000) {
        try {
            // Get all users with active transfer requests
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT u.id
                FROM users u
                JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
                WHERE u.status = 'active'
                AND u.approval_status = 'approved'
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $processed = 0;
            $total = count($userIds);
            
            foreach ($userIds as $userId) {
                $matches = $this->matchingEngine->calculateMatchesForUser($userId, 50);
                $processed++;
                
                // Log progress every 10 users
                if ($processed % 10 === 0) {
                    error_log("AdvancedMatchingService::batchCalculateMatches - Processed $processed/$total users");
                }
            }
            
            return ['processed' => $processed, 'total' => $total];
        } catch (Exception $e) {
            error_log("batchCalculateMatches error: " . $e->getMessage());
            return ['processed' => 0, 'total' => 0, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Get formula information
     * Delegate to unified engine
     */
    public function getFormulaInfo() {
        return UnifiedMatchingEngine::getFormulaInfo();
    }
}
