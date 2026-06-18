<?php
/**
 * Admin: List Escrow Offers
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$status = $_GET['status'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

try {
    $whereClause = "";
    $params = [];
    
    if ($status !== 'all') {
        $statusMap = [
            'pending' => ['sent', 'accepted', 'awaiting_payment'],
            'in_progress' => ['payment_uploaded', 'payment_verified', 'documents_pending', 'documents_uploaded'],
            'completed' => ['transfer_complete', 'completed'],
            'cancelled' => ['rejected', 'cancelled']
        ];
        
        if (isset($statusMap[$status])) {
            $placeholders = implode(',', array_fill(0, count($statusMap[$status]), '?'));
            $whereClause = "WHERE eo.status IN ($placeholders)";
            $params = $statusMap[$status];
        } else {
            $whereClause = "WHERE eo.status = ?";
            $params = [$status];
        }
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(*) FROM escrow_offers eo $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $total = $stmt->fetchColumn();
    
    // Get offers
    $query = "
        SELECT 
            eo.*,
            payer.name as payer_name,
            payer.email as payer_email,
            payee.name as payee_name,
            payee.email as payee_email
        FROM escrow_offers eo
        LEFT JOIN users payer ON eo.payer_id = payer.id
        LEFT JOIN users payee ON eo.payee_id = payee.id
        $whereClause
        ORDER BY eo.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stats
    $statsQuery = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status IN ('sent', 'accepted', 'awaiting_payment') THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status IN ('payment_uploaded', 'payment_verified', 'documents_pending', 'documents_uploaded') THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status IN ('transfer_complete', 'completed') THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_amount,
            SUM(CASE WHEN status = 'completed' THEN platform_fee ELSE 0 END) as total_fees
        FROM escrow_offers
    ";
    $stats = $pdo->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $offers,
        'stats' => $stats,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("List escrow error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
