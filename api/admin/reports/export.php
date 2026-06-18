<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

requireLogin();
$admin = requireAdminAccess();

$type = $_GET['type'] ?? 'overview';
$format = $_GET['format'] ?? 'csv';
$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

try {
    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report_' . $type . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        if ($type === 'payments') {
            fputcsv($output, ['Date', 'Reference', 'Amount', 'Status', 'Method', 'User']);
            
            $stmt = $pdo->prepare("
                SELECT p.created_at, p.reference, p.amount, p.status, p.payment_method, u.name
                FROM payments p
                LEFT JOIN users u ON p.user_id = u.id
                WHERE DATE(p.created_at) BETWEEN ? AND ?
                ORDER BY p.created_at DESC
            ");
            $stmt->execute([$dateFrom, $dateTo]);
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row);
            }
        } elseif ($type === 'users') {
            fputcsv($output, ['Name', 'Email', 'Phone', 'Role', 'Status', 'Approval', 'Registered']);
            
            $stmt = $pdo->prepare("
                SELECT name, email, phone, role, status, approval_status, created_at
                FROM users
                WHERE DATE(created_at) BETWEEN ? AND ? AND role NOT IN ('admin', 'super_admin')
                ORDER BY created_at DESC
            ");
            $stmt->execute([$dateFrom, $dateTo]);
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
    }
    
} catch (Exception $e) {
    error_log("Export report error: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo "Error generating report";
}
?>
