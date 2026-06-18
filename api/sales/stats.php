<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = Auth::user();
if (!in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    // Advert Stats
    $stmt = $pdo->query("SELECT COUNT(*) FROM adverts WHERE status = 'active'");
    $activeAdverts = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM adverts WHERE status = 'pending'");
    $pendingAdverts = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(impressions), 0) FROM adverts");
    $totalImpressions = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(clicks), 0) FROM adverts");
    $totalClicks = $stmt->fetchColumn();
    
    // Revenue from adverts
    $stmt = $pdo->query("SELECT COALESCE(SUM(price), 0) FROM adverts WHERE status = 'active'");
    $advertRevenue = $stmt->fetchColumn();
    
    $escrowStats = [
        'pending_pops' => 0,
        'funds_on_hold' => 0,
        'pending_payouts' => 0,
        'total_processed' => 0
    ];
    
    try {
        // POP uploaded and awaiting verification
        $stmt = $pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status IN ('payment_uploaded', 'pop_uploaded')");
        $escrowStats['pending_pops'] = $stmt->fetchColumn();
        
        // Funds on hold (verified but not yet paid out)
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM escrow_offers WHERE status IN ('payment_verified', 'documents_pending', 'documents_uploaded', 'transfer_complete')");
        $escrowStats['funds_on_hold'] = $stmt->fetchColumn();
        
        // Ready for payout
        $stmt = $pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status IN ('transfer_complete', 'ready_for_payout')");
        $escrowStats['pending_payouts'] = $stmt->fetchColumn();
        
        // Completed
        $stmt = $pdo->query("SELECT COUNT(*) FROM escrow_offers WHERE status = 'completed'");
        $escrowStats['total_processed'] = $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Escrow stats error: " . $e->getMessage());
    }
    
    // Recent adverts
    $stmt = $pdo->query("
        SELECT id, title, company_name, status, price, impressions, clicks, created_at 
        FROM adverts 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recentAdverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $recentEscrowOffers = [];
    try {
        $stmt = $pdo->query("
            SELECT eo.id, eo.offer_reference, eo.amount, eo.status, eo.created_at,
                   payer.name as payer_name, 
                   payee.name as payee_name
            FROM escrow_offers eo
            LEFT JOIN users payer ON eo.payer_id = payer.id
            LEFT JOIN users payee ON eo.payee_id = payee.id
            ORDER BY eo.created_at DESC
            LIMIT 5
        ");
        $recentEscrowOffers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Recent escrow error: " . $e->getMessage());
    }
    
    // Monthly advert revenue - improved query
    $advertRevenueData = [];
    for ($i = 5; $i >= 0; $i--) {
        $monthDate = date('Y-m', strtotime("-$i months"));
        $monthLabel = date('M', strtotime("-$i months"));
        
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(price), 0) as revenue
            FROM adverts 
            WHERE status = 'active'
            AND DATE_FORMAT(created_at, '%Y-%m') = ?
        ");
        $stmt->execute([$monthDate]);
        $revenue = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'];
        
        $advertRevenueData[] = [
            'month' => $monthLabel,
            'revenue' => (float)$revenue
        ];
    }

    echo json_encode([
        'success' => true,
        'stats' => [
            'active_adverts' => (int)$activeAdverts,
            'pending_adverts' => (int)$pendingAdverts,
            'total_impressions' => (int)$totalImpressions,
            'total_clicks' => (int)$totalClicks,
            'advert_revenue' => (float)$advertRevenue,
            'ctr' => $totalImpressions > 0 ? round(($totalClicks / $totalImpressions) * 100, 2) : 0
        ],
        'escrow' => $escrowStats,
        'recent_adverts' => $recentAdverts,
        'recent_escrow' => $recentEscrowOffers,
        'charts' => [
            'advert_revenue' => $advertRevenueData
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (PDOException $e) {
    error_log("Sales stats API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
