<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Ensure user is authenticated
if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = Auth::user()['id'];

try {
    // Get active subscription
    $stmt = $pdo->prepare("
        SELECT 
            s.*,
            DATEDIFF(s.end_date, CURDATE()) as days_remaining
        FROM subscriptions s
        WHERE s.user_id = ? 
        AND s.status = 'active'
        ORDER BY s.created_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([$user_id]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($subscription) {
        $is_active = true;
        $is_premium = $subscription['plan'] === 'premium';
        
        // Check if expired
        if ($subscription['end_date'] && strtotime($subscription['end_date']) < time()) {
            $is_active = false;
            // Update status to expired
            $pdo->prepare("UPDATE subscriptions SET status = 'expired' WHERE id = ?")
                ->execute([$subscription['id']]);
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'has_subscription' => true,
                'is_active' => $is_active,
                'is_premium' => $is_premium,
                'plan' => $subscription['plan'],
                'days_remaining' => $subscription['days_remaining'],
                'expires_at' => $subscription['end_date']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'data' => [
                'has_subscription' => false,
                'is_active' => false,
                'is_premium' => false,
                'plan' => 'free'
            ]
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Subscription check error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
