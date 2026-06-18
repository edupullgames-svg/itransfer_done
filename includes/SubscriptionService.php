<?php
require_once __DIR__ . '/../config.php';

class SubscriptionService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getStatus($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    public function getSubscription($userId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM subscriptions 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$subscription) {
            return [
                'plan' => 'free',
                'status' => 'inactive',
                'start_date' => null,
                'end_date' => null
            ];
        }
        
        return $subscription;
    }
    
    public function getPackages() {
        try {
            // Check if subscription_plans table exists
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'subscription_plans'");
            if ($stmt->rowCount() > 0) {
                // Fetch from database
                $stmt = $this->pdo->query("
                    SELECT 
                        id,
                        name,
                        COALESCE(price, 0) as price,
                        'N$' as currency,
                        description,
                        features
                    FROM subscription_plans 
                    WHERE is_active = 1
                    ORDER BY price ASC
                ");
                $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($plans)) {
                    // Parse features JSON if it exists
                    foreach ($plans as &$plan) {
                        if (isset($plan['features']) && is_string($plan['features'])) {
                            $plan['features'] = json_decode($plan['features'], true) ?? [];
                        }
                        if (!isset($plan['display_name'])) {
                            $plan['display_name'] = ucfirst($plan['name']) . ' Plan';
                        }
                    }
                    return $plans;
                }
            }
        } catch (Exception $e) {
            error_log("Error fetching subscription plans from database: " . $e->getMessage());
        }
        
        // Standard = N$100, Premium = N$200 (based on actual database data)
        return [
            [
                'id' => 'free',
                'name' => 'free',
                'display_name' => 'Free Plan',
                'price' => 0,
                'currency' => 'N$',
                'features' => ['Create Profile', 'Post 2 Transfer Requests/Month', 'Posts expire in 14 days', 'Basic Email Support']
            ],
            [
                'id' => 'standard',
                'name' => 'standard',
                'display_name' => 'Standard Plan',
                'price' => 100,
                'currency' => 'N$',
                'features' => ['5 Transfer Requests/Month', 'Posts valid for 30 days', 'Access to All Regions', 'Email Notifications']
            ],
            [
                'id' => 'premium',
                'name' => 'premium',
                'display_name' => 'Premium Plan',
                'price' => 200,
                'currency' => 'N$',
                'features' => ['All Standard Features', 'Unlimited Requests', 'Priority Matching', 'SMS & Email Notifications', 'Featured Profile', 'Premium Support']
            ]
        ];
    }

    public function activate($userId, $plan) {
        $stmt = $this->pdo->prepare("INSERT INTO subscriptions (user_id, plan, start_date, status) VALUES (?, ?, CURDATE(), 'active')");
        try {
            $stmt->execute([$userId, $plan]);
            return ['success' => true, 'message' => 'Subscription activated successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Activation failed: ' . $e->getMessage()];
        }
    }
    
    public function updateStatus($subscriptionId, $status) {
        $stmt = $this->pdo->prepare("UPDATE subscriptions SET status = ? WHERE id = ?");
        try {
            $stmt->execute([$status, $subscriptionId]);
            return ['success' => true, 'message' => 'Subscription status updated'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Update failed: ' . $e->getMessage()];
        }
    }
    
    public function changePlan($userId, $newPlan, $reason = '', $adminId = null) {
        try {
            $this->pdo->beginTransaction();
            
            // Get current subscription
            $stmt = $this->pdo->prepare("
                SELECT * FROM subscriptions 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $currentSub = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($currentSub) {
                // Update existing subscription
                $sql = "UPDATE subscriptions SET plan = ?, updated_at = NOW()";
                $params = [$newPlan];
                
                // Check if changed_by and change_reason columns exist
                $columns = $this->getTableColumns('subscriptions');
                if (in_array('changed_by', $columns) && $adminId) {
                    $sql .= ", changed_by = ?";
                    $params[] = $adminId;
                }
                if (in_array('change_reason', $columns) && $reason) {
                    $sql .= ", change_reason = ?";
                    $params[] = $reason;
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $currentSub['id'];
                
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
            } else {
                // Create new subscription
                $stmt = $this->pdo->prepare("
                    INSERT INTO subscriptions (user_id, plan, status, start_date, created_at)
                    VALUES (?, ?, 'active', NOW(), NOW())
                ");
                $stmt->execute([$userId, $newPlan]);
            }
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'message' => "Subscription plan updated to {$newPlan}"
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("SubscriptionService::changePlan Error: " . $e->getMessage());
            throw new Exception("Failed to change plan: " . $e->getMessage());
        }
    }
    
    private function getTableColumns($tableName) {
        try {
            $stmt = $this->pdo->prepare("SHOW COLUMNS FROM {$tableName}");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            return [];
        }
    }
}
?>
