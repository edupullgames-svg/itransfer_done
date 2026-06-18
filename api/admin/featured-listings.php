<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // Get all featured listings with user details
    $stmt = $pdo->query("
        SELECT 
            fl.*,
            u.name as user_name,
            u.email as user_email,
            tr.notes as request_notes
        FROM featured_listings fl
        JOIN users u ON fl.user_id = u.id
        LEFT JOIN transfer_requests tr ON fl.request_id = tr.id
        ORDER BY fl.created_at DESC
    ");
    $listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stats
    $stats = [];
    
    // Pending count
    $stmt = $pdo->query("SELECT COUNT(*) FROM featured_listings WHERE status = 'pending'");
    $stats['pending'] = $stmt->fetchColumn();
    
    // Active count
    $stmt = $pdo->query("SELECT COUNT(*) FROM featured_listings WHERE status = 'active'");
    $stats['active'] = $stmt->fetchColumn();
    
    // This month count
    $stmt = $pdo->query("SELECT COUNT(*) FROM featured_listings WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stats['this_month'] = $stmt->fetchColumn();
    
    // Revenue this month
    $stmt = $pdo->query("SELECT SUM(amount_paid) FROM featured_listings WHERE status IN ('active', 'expired') AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stats['revenue'] = $stmt->fetchColumn() ?: 0;
    
    echo json_encode([
        'success' => true,
        'data' => $listings,
        'stats' => $stats
    ]);

} catch (PDOException $e) {
    error_log("[v0] Featured listings API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
