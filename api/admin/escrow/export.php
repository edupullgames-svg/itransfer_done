<?php
/**
 * Export escrow data API
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/CSRF.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    die('Unauthorized');
}

$csrfToken = $_GET['csrf_token'] ?? '';
if (!CSRF::validate($csrfToken)) {
    http_response_code(403);
    die('Invalid security token');
}

$allowedTypes = ['offers', 'payouts'];
$type = $_GET['type'] ?? 'offers';
if (!in_array($type, $allowedTypes)) {
    http_response_code(400);
    die('Invalid export type');
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) 
        VALUES (?, 'escrow_export', ?, ?, NOW())
    ");
    $stmt->execute([
        Auth::user()['id'],
        json_encode(['type' => $type]),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
} catch (Exception $e) {
    error_log("Audit log error: " . $e->getMessage());
}

try {
    if ($type === 'offers') {
        $stmt = $pdo->query("
            SELECT 
                eo.offer_reference,
                payer.name as payer_name,
                payer.email as payer_email,
                payee.name as payee_name,
                payee.email as payee_email,
                eo.amount,
                eo.status,
                eo.created_at,
                eo.completed_at
            FROM escrow_offers eo
            LEFT JOIN users payer ON eo.payer_id = payer.id
            LEFT JOIN users payee ON eo.payee_id = payee.id
            ORDER BY eo.created_at DESC
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = 'escrow_offers_' . date('Y-m-d') . '.csv';
    } elseif ($type === 'payouts') {
        $stmt = $pdo->query("
            SELECT 
                ep.payout_reference,
                u.name as payee_name,
                u.email as payee_email,
                ep.amount,
                ep.platform_fee,
                ep.net_amount,
                ep.bank_reference,
                ep.status,
                ep.created_at,
                ep.processed_at
            FROM escrow_payouts ep
            LEFT JOIN users u ON ep.payee_id = u.id
            ORDER BY ep.created_at DESC
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = 'escrow_payouts_' . date('Y-m-d') . '.csv';
    } else {
        die('Invalid export type');
    }
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
} catch (PDOException $e) {
    error_log("Export error: " . $e->getMessage());
    http_response_code(500);
    die('Export failed');
}
