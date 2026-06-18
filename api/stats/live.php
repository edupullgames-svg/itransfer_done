<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';

try {
    // Total teachers registered
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin' AND approval_status = 'approved'");
    $totalTeachers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Total regions covered
    $stmt = $pdo->query("SELECT COUNT(DISTINCT region_id) as count FROM circuits");
    $totalRegions = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Total circuits
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM circuits");
    $totalCircuits = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Active transfer requests
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM transfer_requests WHERE status = 'active'");
    $activeRequests = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Successful transfers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM transfer_requests WHERE status = 'successful'");
    $successfulTransfers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Featured listings
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM featured_listings WHERE status = 'active'");
    $featuredListings = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    echo json_encode([
        'success' => true,
        'stats' => [
            'total_teachers' => (int)$totalTeachers,
            'total_regions' => (int)$totalRegions,
            'total_circuits' => (int)$totalCircuits,
            'active_requests' => (int)$activeRequests,
            'successful_transfers' => (int)$successfulTransfers,
            'featured_listings' => (int)$featuredListings
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch statistics'
    ]);
}
?>
