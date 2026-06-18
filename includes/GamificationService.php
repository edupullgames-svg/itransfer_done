<?php
class GamificationService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function awardPoints($userId, $points, $action, $description = null) {
        $stmt = $this->pdo->prepare("INSERT INTO gamification_points (user_id, points, action_type, description) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$userId, $points, $action, $description]);
    }

    public function getTotalPoints($userId) {
        $stmt = $this->pdo->prepare("SELECT SUM(points) FROM gamification_points WHERE user_id = ?");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function getBadges($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM gamification_badges WHERE user_id = ? ORDER BY awarded_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function checkAndAwardBadges($userId) {
        // Example logic: Award 'Profile Master' if profile is complete
        // This would be expanded with real logic
        $points = $this->getTotalPoints($userId);
        
        if ($points >= 100) {
            $this->awardBadge($userId, 'Century Club', 'award');
        }

        $completeness = $this->calculateProfileCompleteness($userId);
        if ($completeness['percentage'] >= 100) {
            $this->awardBadge($userId, 'Profile Master', 'check-circle');
        }
    }

    private function awardBadge($userId, $name, $icon) {
        // Check if already has badge
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM gamification_badges WHERE user_id = ? AND badge_name = ?");
        $stmt->execute([$userId, $name]);
        if ($stmt->fetchColumn() > 0) return;

        $stmt = $this->pdo->prepare("INSERT INTO gamification_badges (user_id, badge_name, badge_icon) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $name, $icon]);
    }

    public function getRecentActivity($userId, $limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM gamification_points 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLeaderboard($limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.name, u.profile_picture_url, u.gender,
                   SUM(gp.points) as total_points
            FROM users u
            LEFT JOIN gamification_points gp ON u.id = gp.user_id
            WHERE u.approval_status = 'approved'
            GROUP BY u.id
            ORDER BY total_points DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function calculateProfileCompleteness($userId) {
        $score = 0;
        $total = 0;
        $missing = [];

        // 1. Basic Info (Always present if registered)
        $score += 20; $total += 20;

        // 2. Profile Picture
        $stmt = $this->pdo->prepare("SELECT profile_picture_url, bio, phone_number FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!empty($user['profile_picture_url']) && !str_contains($user['profile_picture_url'], 'default')) {
            $score += 20;
        } else {
            $missing[] = ['label' => 'Upload Profile Picture', 'points' => 20, 'link' => '/dashboard/profile'];
        }
        $total += 20;

        // 3. Bio/About
        if (!empty($user['bio'])) {
            $score += 10;
        } else {
            $missing[] = ['label' => 'Add a Bio', 'points' => 10, 'link' => '/dashboard/profile'];
        }
        $total += 10;

        // 4. Active Transfer Request
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$userId]);
        if ($stmt->fetchColumn() > 0) {
            $score += 30;
        } else {
            $missing[] = ['label' => 'Post Transfer Request', 'points' => 30, 'link' => '/dashboard/create-request'];
        }
        $total += 30;

        // 5. Verification Documents
        $stmt = $this->pdo->prepare("SELECT verification_status FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $status = $stmt->fetchColumn();

        if ($status === 'approved') {
            $score += 20;
        } elseif ($status === 'pending') {
            $score += 10; // Partial points for submitting
        } else {
            $missing[] = ['label' => 'Verify Documents', 'points' => 20, 'link' => '/dashboard/verification'];
        }
        $total += 20;

        return [
            'percentage' => round(($score / $total) * 100),
            'missing' => $missing
        ];
    }

    public function recordDailyLogin($userId) {
        // Check last login date
        $stmt = $this->pdo->prepare("SELECT last_login_at, login_streak FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $today = new DateTime();
        $lastLogin = $user['last_login_at'] ? new DateTime($user['last_login_at']) : null;
        
        $streak = $user['login_streak'];

        if ($lastLogin) {
            $interval = $today->diff($lastLogin);
            if ($interval->days == 1) {
                // Consecutive day
                $streak++;
                // Award bonus points for streaks
                if ($streak % 3 == 0) {
                    $this->awardPoints($userId, 50, 'streak_bonus', "{$streak} Day Login Streak!");
                }
            } elseif ($interval->days > 1) {
                // Streak broken
                $streak = 1;
            }
        } else {
            $streak = 1;
        }

        // Update user
        $stmt = $this->pdo->prepare("UPDATE users SET last_login_at = NOW(), login_streak = ? WHERE id = ?");
        $stmt->execute([$streak, $userId]);

        return $streak;
    }
}
?>
