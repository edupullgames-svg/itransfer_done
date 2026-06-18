<?php

class NotificationService {
    private $pdo;
    private $adminEmail = 'popyamobile@gmail.com';
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Create a user notification with phase and role filtering
     */
    public function createUserNotification($userId, $title, $message, $type = 'info', $actionUrl = null) {
        try {
            if ($type === 'match') {
                // Verify the match is valid for this user's phase and role
                if (!$this->validateMatchNotification($userId, $message)) {
                    error_log("[v0] Prevented invalid match notification for user $userId");
                    return false;
                }
            }
            
            $notificationHash = md5($userId . $type . $title . $message . ($actionUrl ?? ''));
            
            // Check if notification can be sent based on preferences and deduplication
            if (!$this->canSendNotification($userId, $type, $notificationHash)) {
                error_log("[v0] Notification prevented for user $userId: $title due to preferences or deduplication");
                return false;
            }
            
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM notification_sent_log 
                WHERE notification_hash = ? 
                AND sent_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stmt->execute([$notificationHash]);
            
            if ($stmt->fetchColumn() > 0) {
                error_log("[v0] Duplicate notification prevented for user $userId: $title");
                return false;
            }
            
            if ($type === 'match') {
                $stmt = $this->pdo->prepare("
                    SELECT COUNT(*) FROM notification_sent_log 
                    WHERE user_id = ? 
                    AND notification_type = 'match'
                    AND sent_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
                ");
                $stmt->execute([$userId]);
                
                if ($stmt->fetchColumn() >= 5) {
                    error_log("[v0] Daily match notification limit reached for user $userId");
                    return false;
                }
            }
            
            // Create notification
            $stmt = $this->pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, link, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $result = $stmt->execute([$userId, $title, $message, $type, $actionUrl]);
            
            if ($result) {
                $notifId = $this->pdo->lastInsertId();
                $stmt = $this->pdo->prepare("
                    INSERT INTO notification_sent_log (user_id, notification_type, related_id, notification_hash, sent_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$userId, $type, $notifId, $notificationHash]);
                error_log("[v0] Created notification ID $notifId for user $userId: $title");
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("[v0] Failed to create user notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Validate match notification to ensure phase and role compatibility
     */
    private function validateMatchNotification($userId, $message) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    p.primary_teaching_phase, 
                    u.role,
                    tr.status as request_status
                FROM profiles p 
                JOIN users u ON u.id = p.user_id 
                LEFT JOIN transfer_requests tr ON tr.user_id = u.id AND tr.status = 'active'
                WHERE p.user_id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !$user['primary_teaching_phase']) {
                error_log("[v0] User $userId has no teaching phase - skipping match notification");
                return false;
            }
            
            // Only send match notifications to teachers (not admins)
            if (in_array(strtolower($user['role']), ['admin', 'super_admin'])) {
                error_log("[v0] User $userId is admin - skipping match notification");
                return false;
            }
            
            // Verify user has active transfer request
            if (empty($user['request_status']) || $user['request_status'] !== 'active') {
                error_log("[v0] User $userId has no active transfer request - skipping match notification");
                return false;
            }
            
            return true;
        } catch (Exception $e) {
            error_log("[v0] Error validating match notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create an admin notification
     */
    public function createAdminNotification($title, $message, $type = 'system', $relatedId = null, $actionUrl = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO admin_notifications (title, message, type, related_id, action_url, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            return $stmt->execute([$title, $message, $type, $relatedId, $actionUrl]);
        } catch (Exception $e) {
            error_log("[v0] Failed to create admin notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email to admin and create admin notification
     */
    public function notifyAdmin($title, $message, $type, $relatedId = null, $actionUrl = null) {
        $this->createAdminNotification($title, $message, $type, $relatedId, $actionUrl);
        
        try {
            require_once __DIR__ . '/EmailService.php';
            $emailService = new EmailService();
            $emailService->sendAdminAlert($this->adminEmail, $title, $message, $type, $actionUrl);
        } catch (Exception $e) {
            error_log("[v0] Failed to send admin email: " . $e->getMessage());
        }
    }
    
    /**
     * Get unread count for user
     */
    public function getUnreadCount($userId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count FROM notifications 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
    
    /**
     * Get unread admin notifications count
     */
    public function getAdminUnreadCount() {
        $stmt = $this->pdo->query("
            SELECT COUNT(*) as count FROM admin_notifications 
            WHERE is_read = 0
        ");
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $isAdmin = false) {
        $table = $isAdmin ? 'admin_notifications' : 'notifications';
        $stmt = $this->pdo->prepare("UPDATE $table SET is_read = 1 WHERE id = ?");
        return $stmt->execute([$notificationId]);
    }
    
    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($userId = null, $isAdmin = false) {
        if ($isAdmin) {
            $stmt = $this->pdo->query("UPDATE admin_notifications SET is_read = 1");
            return $stmt->execute();
        } else {
            $stmt = $this->pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            return $stmt->execute([$userId]);
        }
    }
    
    // Static method to send match notifications (called by calculate-matches.php)
    /**
     * Static method to send match notifications (called by calculate-matches.php)
     */
    public static function sendMatchNotification($userId, $matchUserId, $matchUserName, $score, $quality) {
        global $pdo;
        $service = new self($pdo);
        
        $title = "New " . ucfirst($quality) . " Match Found!";
        $message = "You have a new {$quality} match with {$matchUserName}! Match score: {$score}/100";
        $actionUrl = "/dashboard/matches";
        
        return $service->createUserNotification($userId, $title, $message, 'match', $actionUrl);
    }
    
    /**
     * Check if notification can be sent based on preferences and deduplication
     */
    private function canSendNotification($userId, $type, $notificationHash) {
        // Check user preferences
        $prefs = $this->getUserPreferences($userId);
        
        if (!$prefs) {
            return true; // Allow if no preferences set
        }
        
        // Check type-specific preferences
        $prefKey = 'email_' . $type;
        if (isset($prefs[$prefKey]) && $prefs[$prefKey] == 0) {
            return false; // User disabled this notification type
        }
        
        // Check global enable flags
        if (isset($prefs['email_enabled']) && $prefs['email_enabled'] == 0) {
            return false; // User disabled all notifications
        }
        
        return true;
    }
    
    /**
     * Get user notification preferences
     */
    public function getUserPreferences($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM notification_preferences WHERE user_id = ?");
            $stmt->execute([$userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("[v0] Error fetching preferences: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update user notification preferences
     */
    public function updateUserPreferences($userId, $preferences) {
        try {
            // Check if preferences exist
            $stmt = $this->pdo->prepare("SELECT user_id FROM notification_preferences WHERE user_id = ?");
            $stmt->execute([$userId]);
            $exists = $stmt->fetch();
            
            $allowedKeys = [
                'email_matches', 'email_messages', 'email_promotions', 
                'email_weekly_digest', 'push_matches', 'push_messages',
                'email_enabled', 'push_enabled', 'sms_enabled', 
                'notification_frequency', 'sound_enabled'
            ];
            
            $updates = [];
            $values = [];
            foreach ($preferences as $key => $value) {
                if (in_array($key, $allowedKeys)) {
                    $updates[] = "$key = ?";
                    $values[] = $value;
                }
            }
            
            if (empty($updates)) {
                return false;
            }
            
            if ($exists) {
                $values[] = $userId;
                $sql = "UPDATE notification_preferences SET " . implode(', ', $updates) . " WHERE user_id = ?";
            } else {
                $values[] = $userId;
                $sql = "INSERT INTO notification_preferences SET " . implode(', ', $updates) . ", user_id = ?";
            }
            
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($values);
        } catch (Exception $e) {
            error_log("[v0] Error updating preferences: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete a notification
     */
    public function deleteNotification($notificationId, $userId) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            return $stmt->execute([$notificationId, $userId]);
        } catch (Exception $e) {
            error_log("[v0] Error deleting notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear all read notifications for a user
     */
    public function clearReadNotifications($userId) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = 1");
            return $stmt->execute([$userId]);
        } catch (Exception $e) {
            error_log("[v0] Error clearing read notifications: " . $e->getMessage());
            return false;
        }
    }
}
