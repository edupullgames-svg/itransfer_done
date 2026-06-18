<?php
/**
 * List All Advertisements API
 * Returns all adverts with stats and invoice information
 * Supports fetching single advert by ID for edit modal
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Admin check
requireLogin();
$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $stmt = $pdo->prepare("
            SELECT 
                a.*,
                i.invoice_number,
                i.amount,
                i.status as invoice_status,
                u.name as creator_name
            FROM adverts a
            LEFT JOIN invoices i ON a.id = i.advert_id
            LEFT JOIN users u ON a.created_by = u.id
            WHERE a.id = ?
        ");
        $stmt->execute([$_GET['id']]);
        $advert = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$advert) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Advert not found']);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $advert
        ]);
        exit;
    }
    
    $filter = $_GET['filter'] ?? 'all';
    
    $sql = "
        SELECT 
            a.*,
            i.invoice_number,
            i.amount,
            i.status as invoice_status,
            u.name as creator_name
        FROM adverts a
        LEFT JOIN invoices i ON a.id = i.advert_id
        LEFT JOIN users u ON a.created_by = u.id
    ";
    
    $where = [];
    $params = [];
    
    if ($filter !== 'all') {
        $where[] = "a.status = ?";
        $params[] = $filter;
    }
    
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    
    $sql .= " ORDER BY a.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stats
    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_adverts,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_adverts,
            SUM(CASE WHEN status = 'pending_payment' THEN 1 ELSE 0 END) as pending_payment,
            SUM(impressions) as total_impressions,
            SUM(clicks) as total_clicks
        FROM adverts
    ");
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate revenue
    $revenueStmt = $pdo->query("
        SELECT SUM(amount) as total_revenue
        FROM invoices
        WHERE status = 'paid' AND advert_id IS NOT NULL
    ");
    $revenue = $revenueStmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_revenue'] = $revenue['total_revenue'] ?? 0;
    
    echo json_encode([
        'success' => true,
        'adverts' => $adverts,
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
