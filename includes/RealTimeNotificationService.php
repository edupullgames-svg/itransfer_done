<?php
/**
 * Real-Time Notification Service
 * Handles immediate email and notification delivery for critical events
 * 
 * This service ensures notifications are sent IMMEDIATELY when:
 * - A mutual match is detected
 * - Someone expresses interest in your profile
 * - A new high-quality match is found
 * - Important platform events occur
 */

require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/NotificationService.php';

class RealTimeNotificationService {
    private $pdo;
    private $emailService;
    private $notificationService;
    private $debugMode = true;
    
    // Notification priority levels
    const PRIORITY_CRITICAL = 'critical';  // Send immediately, retry on failure
    const PRIORITY_HIGH = 'high';          // Send immediately, queue on failure
    const PRIORITY_NORMAL = 'normal';      // Queue for batch processing
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->emailService = new EmailService($pdo);
        $this->notificationService = new NotificationService($pdo);
    }
    
    /**
     * Log debug messages for troubleshooting
     */
    private function log($message, $level = 'info') {
        if ($this->debugMode) {
            error_log("[RealTimeNotification][$level] $message");
        }
    }
    
    /**
     * Send immediate match notification when someone expresses interest
     * Called from: api/transfer/express-interest.php
     */
    public function notifyMatchInterest($fromUserId, $toUserId, $interestType = 'like') {
        $this->log("Interest notification: User $fromUserId -> User $toUserId (type: $interestType)");
        
        try {
            // Get user details
            $fromUser = $this->getUserWithProfile($fromUserId);
            $toUser = $this->getUserWithProfile($toUserId);
            
            if (!$fromUser || !$toUser) {
                $this->log("User not found: from=$fromUserId, to=$toUserId", 'error');
                return false;
            }
            
            // Create in-app notification IMMEDIATELY
            $title = $interestType === 'super_like' 
                ? "Someone Super Liked You!" 
                : "New Interest in Your Transfer!";
            
            $message = "{$fromUser['name']} from {$fromUser['region_name']} is interested in your transfer request.";
            
            $this->notificationService->createUserNotification(
                $toUserId,
                $title,
                $message,
                'match',
                "/dashboard/matches?highlight={$fromUserId}"
            );
            
            // Send email IMMEDIATELY for super likes or if user has email notifications enabled
            if ($interestType === 'super_like' || $this->userWantsImmediateEmails($toUserId)) {
                $this->sendImmediateEmail(
                    $toUser['email'],
                    $title,
                    'match_interest',
                    [
                        'name' => $toUser['name'],
                        'interested_user_name' => $fromUser['name'],
                        'interested_user_school' => $fromUser['school_name'] ?? 'Not specified',
                        'interested_user_region' => $fromUser['region_name'] ?? 'Not specified',
                        'interest_type' => $interestType,
                        'view_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . "/dashboard/matches?highlight={$fromUserId}"
                    ],
                    self::PRIORITY_HIGH
                );
            }
            
            // Check for mutual match
            return $this->checkAndNotifyMutualMatch($fromUserId, $toUserId);
            
        } catch (Exception $e) {
            $this->log("Error in notifyMatchInterest: " . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Check if both users have expressed interest and notify both
     */
    public function checkAndNotifyMutualMatch($userAId, $userBId) {
        $this->log("Checking mutual match: $userAId <-> $userBId");
        
        try {
            // Check if user B has also liked user A
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM match_interactions
                WHERE user_id = ? AND target_user_id = ? 
                AND interaction_type IN ('like', 'super_like')
            ");
            $stmt->execute([$userBId, $userAId]);
            $bLikesA = $stmt->fetchColumn() > 0;
            
            // Check if user A has liked user B
            $stmt->execute([$userAId, $userBId]);
            $aLikesB = $stmt->fetchColumn() > 0;
            
            if ($aLikesB && $bLikesA) {
                $this->log("MUTUAL MATCH DETECTED: $userAId <-> $userBId", 'info');
                
                // Update match scores to reflect mutual match
                $stmt = $this->pdo->prepare("
                    UPDATE match_scores 
                    SET match_status = 'connected', is_mutual_match = 1, notified_at = NOW()
                    WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
                ");
                $stmt->execute([$userAId, $userBId, $userBId, $userAId]);
                
                // Get user details
                $userA = $this->getUserWithProfile($userAId);
                $userB = $this->getUserWithProfile($userBId);
                
                if (!$userA || !$userB) return false;
                
                // Notify BOTH users immediately
                $this->sendMutualMatchNotification($userA, $userB);
                $this->sendMutualMatchNotification($userB, $userA);
                
                // Log the match for analytics
                $this->logMatchEvent($userAId, $userBId, 'mutual_match');
                
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            $this->log("Error checking mutual match: " . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Send mutual match notification to a user
     */
    private function sendMutualMatchNotification($recipient, $match) {
        $this->log("Sending mutual match notification to: {$recipient['email']}");
        
        // In-app notification
        $this->notificationService->createUserNotification(
            $recipient['id'],
            "It's a Match!",
            "You and {$match['name']} both want to connect! Start chatting now.",
            'match',
            "/dashboard/chat?user={$match['id']}"
        );
        
        // Email notification - CRITICAL priority (always send immediately)
        $this->sendImmediateEmail(
            $recipient['email'],
            "It's a Match! Connect with {$match['name']} on iTransfer",
            'mutual_match',
            [
                'name' => $recipient['name'],
                'match_name' => $match['name'],
                'match_school' => $match['school_name'] ?? 'Not specified',
                'match_region' => $match['region_name'] ?? 'Not specified',
                'chat_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . "/dashboard/chat?user={$match['id']}",
                'view_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . "/dashboard/matches"
            ],
            self::PRIORITY_CRITICAL
        );
    }
    
    /**
     * Notify user of a new high-quality match found
     * Called from: cron/match_calculator.php or after transfer request creation
     */
    public function notifyNewMatch($userId, $matchUserId, $matchScore, $matchDetails = []) {
        $this->log("New match notification: User $userId found match $matchUserId (score: $matchScore)");
        
        // Only send immediate notification for high-quality matches
        if ($matchScore < 70) {
            $this->log("Score too low for immediate notification, will be included in digest");
            return false;
        }
        
        try {
            // Check if we've already notified about this match recently
            if ($this->wasRecentlyNotified($userId, $matchUserId, 'match_found')) {
                $this->log("Already notified about this match within 7 days");
                return false;
            }
            
            $user = $this->getUserWithProfile($userId);
            $matchUser = $this->getUserWithProfile($matchUserId);
            
            if (!$user || !$matchUser) return false;
            
            $matchQuality = $this->getMatchQuality($matchScore);
            
            require_once __DIR__ . '/PlanHelper.php';
            $userPlan = PlanHelper::getUserPlan($this->pdo, $userId);
            $canViewFull = PlanHelper::canViewFullMatch($userPlan);
            
            // In-app notification
            $notifTitle = $canViewFull 
                ? "New {$matchQuality} Match Found!"
                : "Match Found - Upgrade to View Details";
                
            $notifMessage = $canViewFull
                ? "{$matchUser['name']} from {$matchUser['region_name']} is a {$matchScore}% match."
                : "A teacher from {$matchUser['region_name']} is a {$matchScore}% match. Upgrade to see full details!";
            
            $this->notificationService->createUserNotification(
                $userId,
                $notifTitle,
                $notifMessage,
                'match',
                "/dashboard/matches?highlight={$matchUserId}"
            );
            
            // Email notification
            if ($matchScore >= 80) {
                $emailTemplate = $canViewFull ? 'match_found' : 'match_found_teaser';
                $emailSubject = $canViewFull 
                    ? "Excellent Match Found - {$matchUser['name']} ({$matchScore}% match)"
                    : "New Transfer Match Found ({$matchScore}% match) - Upgrade to View";
                
                $emailData = [
                    'name' => $user['name'],
                    'match_score' => $matchScore,
                    'match_quality' => $matchQuality,
                    'view_url' => (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . "/dashboard/matches?highlight={$matchUserId}"
                ];
                
                if ($canViewFull) {
                    // Full match details for paid users
                    $emailData['match_name'] = $matchUser['name'];
                    $emailData['match_school'] = $matchUser['school_name'] ?? 'Not specified';
                    $emailData['match_region'] = $matchUser['region_name'] ?? 'Not specified';
                } else {
                    // Teaser information for free users
                    $emailData['match_region'] = $matchUser['region_name'] ?? 'Not specified';
                    $emailData['match_circuit'] = '●●●●●●'; // Blurred
                    $emailData['match_school'] = '●●●●●●●●●●'; // Blurred
                    $emailData['upgrade_url'] = (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . "/dashboard/subscription";
                    $emailData['time_posted'] = $this->getTimeAgo($matchUser['created_at'] ?? null);
                }
                
                $this->sendImmediateEmail(
                    $user['email'],
                    $emailSubject,
                    $emailTemplate,
                    $emailData,
                    self::PRIORITY_HIGH
                );
            }
            
            // Record notification
            $this->recordNotification($userId, $matchUserId, 'match_found');
            
            return true;
            
        } catch (Exception $e) {
            $this->log("Error in notifyNewMatch: " . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Send email immediately with fallback to queue
     */
    private function sendImmediateEmail($to, $subject, $template, $data, $priority = self::PRIORITY_NORMAL) {
        $this->log("Attempting immediate email to: $to (priority: $priority)");
        
        try {
            $result = $this->emailService->send($to, $subject, $template, $data);
            
            if ($result) {
                $this->log("Email sent successfully to: $to");
                return true;
            }
            
            // If send failed but priority is critical, try again
            if ($priority === self::PRIORITY_CRITICAL) {
                $this->log("Retrying critical email to: $to");
                usleep(500000); // Wait 500ms
                $result = $this->emailService->send($to, $subject, $template, $data);
                
                if ($result) {
                    $this->log("Retry successful for: $to");
                    return true;
                }
            }
            
            // Queue for later processing
            $this->log("Queueing email for later: $to");
            $this->queueEmail($to, $subject, $template, $data, $priority);
            return false;
            
        } catch (Exception $e) {
            $this->log("Email error for $to: " . $e->getMessage(), 'error');
            $this->queueEmail($to, $subject, $template, $data, $priority);
            return false;
        }
    }
    
    /**
     * Queue email for later processing
     */
    private function queueEmail($to, $subject, $template, $data, $priority) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO email_queue (to_email, subject, template, data, priority, status, created_at)
                VALUES (?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$to, $subject, $template, json_encode($data), $priority]);
            return true;
        } catch (Exception $e) {
            $this->log("Failed to queue email: " . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Get user with profile information
     */
    private function getUserWithProfile($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    u.id, u.name, u.email, u.profile_picture_url, u.gender,
                    u.selected_package, u.email_notifications,
                    p.subjects_taught, p.grades_taught,
                    s.name as school_name,
                    c.name as circuit_name,
                    r.name as region_name
                FROM users u
                LEFT JOIN profiles p ON u.id = p.user_id
                LEFT JOIN schools s ON p.current_school_id = s.id
                LEFT JOIN circuits c ON s.circuit_id = c.id
                LEFT JOIN regions r ON c.region_id = r.id
                WHERE u.id = ?
            ");
            $stmt->execute([$userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->log("Error getting user profile: " . $e->getMessage(), 'error');
            return null;
        }
    }
    
    /**
     * Check if user wants immediate email notifications
     */
    private function userWantsImmediateEmails($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT email_notifications FROM users WHERE id = ?
            ");
            $stmt->execute([$userId]);
            return (bool)$stmt->fetchColumn();
        } catch (Exception $e) {
            return true; // Default to yes
        }
    }
    
    /**
     * Check if we've already notified about this match recently
     */
    private function wasRecentlyNotified($userId, $matchUserId, $type) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM match_notifications
                WHERE user_id = ? AND matched_user_id = ? AND notification_type = ?
                AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $stmt->execute([$userId, $matchUserId, $type]);
            return $stmt->fetchColumn() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Record notification to prevent duplicates
     */
    private function recordNotification($userId, $matchUserId, $type) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO match_notifications (user_id, matched_user_id, notification_type, created_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE created_at = NOW()
            ");
            $stmt->execute([$userId, $matchUserId, $type]);
        } catch (Exception $e) {
            $this->log("Failed to record notification: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * Log match events for analytics
     */
    private function logMatchEvent($userAId, $userBId, $eventType) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO match_events (user_a_id, user_b_id, event_type, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$userAId, $userBId, $eventType]);
        } catch (Exception $e) {
            // Silently fail - logging shouldn't break main functionality
        }
    }
    
    /**
     * Get match quality label
     */
    private function getMatchQuality($score) {
        if ($score >= 85) return 'Perfect';
        if ($score >= 70) return 'Excellent';
        if ($score >= 55) return 'Good';
        if ($score >= 40) return 'Fair';
        return 'Potential';
    }
    
    /**
     * Notify all relevant users when a new transfer request is created
     * This finds potential matches and notifies them
     */
    public function notifyPotentialMatchesOnNewRequest($userId, $requestId) {
        $this->log("Processing new transfer request: $requestId for user: $userId");
        
        try {
            // Get the new request details
            $stmt = $this->pdo->prepare("
                SELECT tr.*, 
                       GROUP_CONCAT(DISTINCT trd.region_id) as desired_regions
                FROM transfer_requests tr
                LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
                WHERE tr.id = ?
                GROUP BY tr.id
            ");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$request) return false;
            
            $desiredRegions = array_filter(explode(',', $request['desired_regions'] ?? ''));
            $currentRegionId = $request['current_region_id'];
            
            if (empty($currentRegionId)) return false;
            
            // Find users in my desired regions who want my current region
            $placeholders = !empty($desiredRegions) ? implode(',', array_fill(0, count($desiredRegions), '?')) : '0';
            
            $matchSql = "
                SELECT DISTINCT u.id, u.name, u.email,
                       tr.id as request_id
                FROM users u
                JOIN transfer_requests tr ON u.id = tr.user_id
                JOIN transfer_request_destinations trd ON tr.id = trd.request_id
                WHERE u.id != ?
                AND tr.status = 'active'
                AND tr.current_region_id IN ($placeholders)
                AND trd.region_id = ?
                LIMIT 10
            ";
            
            $params = array_merge([$userId], $desiredRegions, [$currentRegionId]);
            $stmt = $this->pdo->prepare($matchSql);
            $stmt->execute($params);
            $potentialMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $this->log("Found " . count($potentialMatches) . " potential matches for new request");
            
            $newRequestUser = $this->getUserWithProfile($userId);
            
            foreach ($potentialMatches as $match) {
                // Notify each potential match about the new request
                $this->notificationService->createUserNotification(
                    $match['id'],
                    "New Transfer Match!",
                    "{$newRequestUser['name']} from {$newRequestUser['region_name']} just posted a transfer request that matches your preferences!",
                    'match',
                    "/dashboard/matches?highlight={$userId}"
                );
            }
            
            return count($potentialMatches);
            
        } catch (Exception $e) {
            $this->log("Error notifying potential matches: " . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * Get human-readable time ago for email notifications
     */
    private function getTimeAgo($datetime) {
        if (!$datetime) return 'recently';
        
        $timestamp = strtotime($datetime);
        $diff = time() - $timestamp;
        
        if ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' minute' . ($mins != 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours != 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days != 1 ? 's' : '') . ' ago';
        } else {
            return 'over a week ago';
        }
    }
}
