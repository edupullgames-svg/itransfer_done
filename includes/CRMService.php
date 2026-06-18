<?php
/**
 * CRM & Email Marketing Service
 * Handles engagement emails, upgrade prompts, and automated campaigns
 */

require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/NotificationService.php';

class CRMService {
    private $pdo;
    private $emailService;
    private $notificationService;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->emailService = new EmailService();
        $this->notificationService = new NotificationService($pdo);
    }
    
    /**
     * Process inactive user reminders
     * Run via cron job: php -r "require 'includes/CRMService.php'; (new CRMService($pdo))->processInactiveReminders();"
     */
    public function processInactiveReminders() {
        $inactiveDays = 3;
        try {
            $stmt = $this->pdo->query("SELECT value FROM settings WHERE key_name = 'inactive_days_threshold'");
            $inactiveDays = (int)$stmt->fetchColumn() ?: 3;
        } catch (Exception $e) {}
        
        // Get users who haven't been active
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.name, u.email, u.selected_package,
                   DATEDIFF(NOW(), COALESCE(
                       (SELECT MAX(created_at) FROM user_activity WHERE user_id = u.id),
                       u.created_at
                   )) as days_inactive
            FROM users u
            WHERE u.status = 'active'
            AND u.role IN ('teacher', 'hod', 'principal')
            AND NOT EXISTS (
                SELECT 1 FROM email_queue eq 
                WHERE eq.user_id = u.id 
                AND eq.template_name = 'we_miss_you'
                AND eq.sent_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
            )
            HAVING days_inactive >= ?
            LIMIT 50
        ");
        $stmt->execute([$inactiveDays]);
        $inactiveUsers = $stmt->fetchAll();
        
        $messages = [
            "We noticed you haven't visited in a while. Your perfect transfer match could be waiting right now!",
            "Don't give up! Many teachers find their ideal transfer after consistent searching. Your match is out there!",
            "Hi there! We miss seeing you on iTransfer. New teachers join daily - your match might have just registered!",
            "Your dream school transfer is within reach. Come back and check your latest matches!",
            "Teachers who check daily are 3x more likely to find matches. Don't miss out on new opportunities!"
        ];
        
        foreach ($inactiveUsers as $user) {
            $randomMessage = $messages[array_rand($messages)];
            
            $this->queueEmail($user['id'], $user['email'], 
                "Hi {$user['name']}, We Miss You! 💙",
                'we_miss_you',
                [
                    'name' => $user['name'],
                    'days_away' => $user['days_inactive'],
                    'message' => $randomMessage,
                    'login_url' => BASE_URL . '/login'
                ],
                'engagement'
            );
        }
        
        return count($inactiveUsers);
    }
    
    /**
     * Process upgrade prompts for free users
     */
    public function processUpgradePrompts() {
        // Free users who should upgrade to Standard
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.name, u.email, 
                   (SELECT COUNT(*) FROM match_scores ms WHERE ms.user_a_id = u.id AND ms.total_score >= 50) as match_count
            FROM users u
            WHERE u.selected_package = 'free'
            AND u.status = 'active'
            AND DATEDIFF(NOW(), u.created_at) >= 3
            AND NOT EXISTS (
                SELECT 1 FROM upgrade_prompts up 
                WHERE up.user_id = u.id 
                AND up.to_plan = 'standard'
                AND up.shown_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
            )
            LIMIT 30
        ");
        $stmt->execute();
        $freeUsers = $stmt->fetchAll();
        
        foreach ($freeUsers as $user) {
            // In-app notification
            $this->notificationService->createUserNotification(
                $user['id'],
                "Unlock More Matches!",
                "Upgrade to Standard (N\$100) for 30-day listings, priority matching, and direct messaging with all users.",
                'upgrade',
                '/dashboard/subscription'
            );
            
            // Email
            $this->queueEmail($user['id'], $user['email'],
                "Unlock Premium Features - Upgrade to Standard",
                'upgrade_standard',
                [
                    'name' => $user['name'],
                    'match_count' => $user['match_count'],
                    'benefits' => [
                        '30-day transfer request listing (vs 14 days)',
                        'Priority placement in search results',
                        'Direct messaging with all teachers',
                        'Advanced search filters',
                        'Email notifications for new matches'
                    ],
                    'price' => 'N$100',
                    'upgrade_url' => BASE_URL . '/dashboard/subscription'
                ],
                'upgrade_prompt'
            );
            
            // Track prompt
            $this->trackUpgradePrompt($user['id'], 'free', 'standard', 'email', 'Automated after 3 days');
        }
        
        // Standard users who should upgrade to Premium
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.name, u.email,
                   (SELECT COUNT(*) FROM match_scores ms WHERE ms.user_a_id = u.id AND ms.is_mutual_match = 1) as mutual_matches
            FROM users u
            WHERE u.selected_package = 'standard'
            AND u.status = 'active'
            AND DATEDIFF(NOW(), u.created_at) >= 7
            AND NOT EXISTS (
                SELECT 1 FROM upgrade_prompts up 
                WHERE up.user_id = u.id 
                AND up.to_plan = 'premium'
                AND up.shown_at > DATE_SUB(NOW(), INTERVAL 14 DAY)
            )
            LIMIT 30
        ");
        $stmt->execute();
        $standardUsers = $stmt->fetchAll();
        
        foreach ($standardUsers as $user) {
            $this->notificationService->createUserNotification(
                $user['id'],
                "Go Premium - Secure Your Transfer!",
                "Upgrade to Premium (N\$200) for Escrow Protection, guaranteed secure payments, and VIP support.",
                'upgrade',
                '/dashboard/subscription'
            );
            
            $this->queueEmail($user['id'], $user['email'],
                "Secure Your Transfer with Premium Escrow Protection",
                'upgrade_premium',
                [
                    'name' => $user['name'],
                    'mutual_matches' => $user['mutual_matches'],
                    'benefits' => [
                        'ESCROW PROTECTION - Secure payment holding',
                        'Verified bank transfers through platform',
                        'Legal documentation support',
                        'Priority customer support',
                        'Featured profile placement',
                        'Unlimited messaging',
                        'Transfer completion guarantee'
                    ],
                    'price' => 'N$200',
                    'upgrade_url' => BASE_URL . '/dashboard/subscription'
                ],
                'upgrade_prompt'
            );
            
            $this->trackUpgradePrompt($user['id'], 'standard', 'premium', 'email', 'Automated after 7 days');
        }
        
        return count($freeUsers) + count($standardUsers);
    }
    
    /**
     * Send match found notifications
     */
    public function sendMatchFoundNotification($userId, $matchUserId, $matchScore) {
        $user = $this->getUser($userId);
        $match = $this->getUser($matchUserId);
        
        if (!$user || !$match) return false;
        
        // Get match profile details
        $stmt = $this->pdo->prepare("
            SELECT p.*, s.name as school_name, r.name as region_name
            FROM profiles p
            LEFT JOIN schools s ON p.current_school_id = s.id
            LEFT JOIN circuits c ON s.circuit_id = c.id
            LEFT JOIN regions r ON c.region_id = r.id
            WHERE p.user_id = ?
        ");
        $stmt->execute([$matchUserId]);
        $matchProfile = $stmt->fetch();
        
        $quality = 'potential';
        if ($matchScore >= 85) $quality = 'perfect';
        elseif ($matchScore >= 70) $quality = 'excellent';
        elseif ($matchScore >= 55) $quality = 'good';
        
        // In-app notification
        $this->notificationService->createUserNotification(
            $userId,
            "New " . ucfirst($quality) . " Match Found!",
            "{$match['name']} from {$matchProfile['region_name']} is a {$matchScore}% match. Check them out!",
            'match',
            "/dashboard/browse?highlight={$matchUserId}"
        );
        
        // Email
        $this->queueEmail($userId, $user['email'],
            "Great News! We Found a {$quality} Match for You",
            'match_found',
            [
                'name' => $user['name'],
                'match_name' => $match['name'],
                'match_school' => $matchProfile['school_name'] ?? 'Not specified',
                'match_region' => $matchProfile['region_name'] ?? 'Not specified',
                'match_score' => $matchScore,
                'match_quality' => $quality,
                'view_url' => BASE_URL . "/dashboard/browse?highlight={$matchUserId}"
            ],
            'match_found',
            'high'
        );
        
        return true;
    }
    
    /**
     * Queue email for sending
     */
    public function queueEmail($userId, $email, $subject, $template, $data, $campaignType = null, $priority = 'normal') {
        $stmt = $this->pdo->prepare("
            INSERT INTO email_queue (user_id, email, subject, template_name, template_data, priority, scheduled_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([
            $userId, $email, $subject, $template, 
            json_encode($data), $priority
        ]);
    }
    
    /**
     * Process email queue (run via cron)
     */
    public function processEmailQueue($limit = 50) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM email_queue 
            WHERE status = 'pending' AND scheduled_at <= NOW()
            ORDER BY 
                FIELD(priority, 'high', 'normal', 'low'),
                scheduled_at ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $emails = $stmt->fetchAll();
        
        $sent = 0;
        foreach ($emails as $email) {
            // Mark as sending
            $this->pdo->prepare("UPDATE email_queue SET status = 'sending' WHERE id = ?")->execute([$email['id']]);
            
            try {
                $data = json_decode($email['template_data'], true) ?: [];
                $result = $this->emailService->send(
                    $email['email'],
                    $email['subject'],
                    $email['template_name'],
                    $data
                );
                
                if ($result) {
                    $this->pdo->prepare("UPDATE email_queue SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$email['id']]);
                    $sent++;
                } else {
                    throw new Exception("Mail function returned false");
                }
            } catch (Exception $e) {
                $this->pdo->prepare("UPDATE email_queue SET status = 'failed', error_message = ? WHERE id = ?")->execute([$e->getMessage(), $email['id']]);
            }
        }
        
        return $sent;
    }
    
    private function trackUpgradePrompt($userId, $fromPlan, $toPlan, $type, $reason) {
        $stmt = $this->pdo->prepare("
            INSERT INTO upgrade_prompts (user_id, from_plan, to_plan, prompt_type, prompt_reason)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $fromPlan, $toPlan, $type, $reason]);
    }
    
    private function getUser($userId) {
        $stmt = $this->pdo->prepare("SELECT id, name, email, selected_package FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    /**
     * Get upgrade prompt for display
     */
    public function getUpgradePromptData($currentPlan) {
        if ($currentPlan === 'free') {
            return [
                'target_plan' => 'standard',
                'price' => 'N$100',
                'headline' => 'Unlock Your Transfer Potential',
                'subheadline' => 'Standard members are 3x more likely to find matches',
                'benefits' => [
                    ['icon' => 'clock', 'text' => '30-day listings (vs 14 days)'],
                    ['icon' => 'star', 'text' => 'Priority in search results'],
                    ['icon' => 'message', 'text' => 'Direct messaging with all teachers'],
                    ['icon' => 'filter', 'text' => 'Advanced search filters'],
                    ['icon' => 'bell', 'text' => 'Email notifications for matches']
                ],
                'cta' => 'Upgrade to Standard'
            ];
        } elseif ($currentPlan === 'standard') {
            return [
                'target_plan' => 'premium',
                'price' => 'N$200',
                'headline' => 'Secure Your Transfer with Escrow',
                'subheadline' => 'Premium protection for your transfer payment',
                'benefits' => [
                    ['icon' => 'shield', 'text' => 'ESCROW PROTECTION - Secure payments'],
                    ['icon' => 'bank', 'text' => 'Verified bank transfers'],
                    ['icon' => 'document', 'text' => 'Legal documentation support'],
                    ['icon' => 'headset', 'text' => 'Priority customer support'],
                    ['icon' => 'crown', 'text' => 'Featured profile placement'],
                    ['icon' => 'check', 'text' => 'Transfer completion guarantee']
                ],
                'cta' => 'Go Premium'
            ];
        }
        
        return null;
    }
}
