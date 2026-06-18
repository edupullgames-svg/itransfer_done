<?php
/**
 * Public Platform Statistics API
 * Returns real-time stats for the landing page counter
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../config.php';

try {
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM users 
        WHERE role IN ('teacher', 'hod', 'principal', 'secretary', 'user', 'premium_user') 
        AND status = 'active'
    ");
    $totalEducators = $stmt->fetchColumn();

    $stmt = $pdo->query("
        SELECT COUNT(*) FROM transfer_requests 
        WHERE status IN ('active', 'open', 'pending')
    ");
    $activeRequests = $stmt->fetchColumn();

    $stmt = $pdo->query("
        SELECT COUNT(*) FROM transfer_requests 
        WHERE status IN ('successful', 'completed', 'matched')
    ");
    $successfulTransfers = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM schools");
    $totalSchools = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM regions");
    $totalRegions = $stmt->fetchColumn();
    
    // Default to 14 (Namibia's regions) if no regions in table
    if ($totalRegions == 0) {
        $totalRegions = 14;
    }

    $stmt = $pdo->query("SELECT COUNT(*) FROM circuits");
    $totalCircuits = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'");
    $totalUsers = $stmt->fetchColumn();
    
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM users 
        WHERE (subscription_type IN ('standard', 'premium') OR role = 'premium_user')
        AND status = 'active'
    ");
    $premiumUsers = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => [
            'teachers' => (int)$totalEducators,
            'requests' => (int)$activeRequests,
            'successful_transfers' => (int)$successfulTransfers,
            'schools' => (int)$totalSchools,
            'regions' => (int)$totalRegions,
            'circuits' => (int)$totalCircuits,
            'total_users' => (int)$totalUsers,
            'premium_users' => (int)$premiumUsers
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (PDOException $e) {
    error_log('Platform stats error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'data' => [
            'teachers' => 0,
            'requests' => 0,
            'successful_transfers' => 0,
            'schools' => 0,
            'regions' => 14,
            'circuits' => 0,
            'total_users' => 0,
            'premium_users' => 0
        ]
    ]);
}
