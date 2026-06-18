<?php
/**
 * Get recipient count for broadcast target
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'count' => 0]);
    exit;
}

$target = $_GET['target'] ?? 'all';

try {
    $query = "SELECT COUNT(*) FROM users WHERE status = 'active'";
    
    switch ($target) {
        case 'teacher':
            $query .= " AND LOWER(role) = 'teacher'";
            break;
        case 'hod':
            $query .= " AND LOWER(role) = 'hod'";
            break;
        case 'principal':
            $query .= " AND LOWER(role) = 'principal'";
            break;
        case 'secretary':
            $query .= " AND LOWER(role) = 'secretary'";
            break;
        case 'pending':
            $query .= " AND approval_status = 'pending'";
            break;
        case 'premium':
            $query .= " AND (subscription_plan = 'premium' OR id IN (SELECT user_id FROM subscriptions WHERE status = 'active' AND plan_type = 'premium'))";
            break;
        case 'standard':
            $query .= " AND (subscription_plan = 'standard' OR id IN (SELECT user_id FROM subscriptions WHERE status = 'active' AND plan_type = 'standard'))";
            break;
        case 'free':
            $query .= " AND subscription_plan = 'free' AND id NOT IN (SELECT user_id FROM subscriptions WHERE status = 'active' AND plan_type IN ('standard', 'premium'))";
            break;
        default:
            $query .= " AND LOWER(role) NOT IN ('admin', 'super_admin')";
    }
    
    $stmt = $pdo->query($query);
    $count = $stmt->fetchColumn();
    
    echo json_encode(['success' => true, 'count' => (int)$count]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'count' => 0]);
}
