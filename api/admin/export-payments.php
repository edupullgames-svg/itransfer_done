<?php
/**
 * Export Payments to CSV API
 * Exports payment data in CSV format
 */

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'] ?? '', ['admin', 'super_admin'])) {
    http_response_code(403);
    exit('Unauthorized');
}

try {
    $status = $_GET['status'] ?? '';
    $where = [];
    $params = [];

    if (!empty($status) && in_array($status, ['pending', 'approved', 'rejected'])) {
        $where[] = "p.status = ?";
        $params[] = $status;
    }

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            u.name as user_name,
            u.email as user_email,
            p.amount,
            p.payment_method,
            p.transaction_reference,
            p.status,
            p.approved_by,
            p.approved_at,
            p.created_at
        FROM payments p
        LEFT JOIN users u ON p.user_id = u.id
        $whereClause
        ORDER BY p.created_at DESC
    ");
    
    $stmt->execute($params);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payments_export_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'Payment ID', 
        'User Name', 
        'User Email', 
        'Amount (N$)', 
        'Payment Method', 
        'Transaction Reference', 
        'Status', 
        'Approved By', 
        'Approved At', 
        'Created At'
    ]);

    foreach ($payments as $payment) {
        fputcsv($output, [
            $payment['id'],
            $payment['user_name'] ?? 'N/A',
            $payment['user_email'] ?? 'N/A',
            number_format($payment['amount'], 2),
            ucfirst($payment['payment_method'] ?? 'N/A'),
            $payment['transaction_reference'] ?? 'N/A',
            ucfirst($payment['status']),
            $payment['approved_by'] ?? 'N/A',
            $payment['approved_at'] ? date('Y-m-d H:i', strtotime($payment['approved_at'])) : 'N/A',
            $payment['created_at'] ? date('Y-m-d H:i', strtotime($payment['created_at'])) : 'N/A'
        ]);
    }

    fclose($output);
    exit;

} catch (PDOException $e) {
    error_log("Export payments error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    exit('Export failed');
}
