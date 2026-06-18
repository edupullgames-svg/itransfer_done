<?php
/**
 * Admin Payments Export API
 * Exports payments to CSV/Excel for accounting purposes
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

// Admin check
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    die('Unauthorized');
}

$format = $_GET['format'] ?? 'csv';
$status = $_GET['status'] ?? 'all';
$dateFrom = $_GET['date_from'] ?? null;
$dateTo = $_GET['date_to'] ?? null;

try {
    $sql = "SELECT 
                p.id,
                p.user_id,
                u.name as user_name,
                u.email as user_email,
                u.phone as user_phone,
                p.amount,
                p.plan_type,
                p.payment_method,
                p.transaction_reference,
                p.status,
                p.admin_notes,
                p.created_at,
                p.updated_at,
                p.approved_at,
                admin.name as approved_by_name
            FROM payments p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN users admin ON p.approved_by = admin.id
            WHERE 1=1";
    
    $params = [];
    
    if ($status !== 'all') {
        $sql .= " AND p.status = :status";
        $params['status'] = $status;
    }
    
    if ($dateFrom) {
        $sql .= " AND DATE(p.created_at) >= :date_from";
        $params['date_from'] = $dateFrom;
    }
    
    if ($dateTo) {
        $sql .= " AND DATE(p.created_at) <= :date_to";
        $params['date_to'] = $dateTo;
    }
    
    $sql .= " ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Define columns
    $columns = [
        'Payment ID' => 'id',
        'User Name' => 'user_name',
        'User Email' => 'user_email',
        'User Phone' => 'user_phone',
        'Amount (N$)' => 'amount',
        'Plan Type' => 'plan_type',
        'Payment Method' => 'payment_method',
        'Reference' => 'transaction_reference',
        'Status' => 'status',
        'Admin Notes' => 'admin_notes',
        'Payment Date' => 'created_at',
        'Approved Date' => 'approved_at',
        'Approved By' => 'approved_by_name'
    ];
    
    // Calculate totals for summary
    $totalAmount = array_sum(array_column($payments, 'amount'));
    $approvedAmount = array_sum(array_column(array_filter($payments, fn($p) => $p['status'] === 'approved'), 'amount'));
    $pendingAmount = array_sum(array_column(array_filter($payments, fn($p) => $p['status'] === 'pending'), 'amount'));
    
    if ($format === 'excel') {
        $filename = 'payments_export_' . date('Y-m-d_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo "\n";
        ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
          xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    <Styles>
        <Style ss:ID="Header">
            <Font ss:Bold="1"/>
            <Interior ss:Color="#E0E0E0" ss:Pattern="Solid"/>
        </Style>
        <Style ss:ID="Currency">
            <NumberFormat ss:Format="#,##0.00"/>
        </Style>
    </Styles>
    <Worksheet ss:Name="Payments">
        <Table>
            <Row ss:StyleID="Header">
                <?php foreach (array_keys($columns) as $header): ?>
                <Cell><Data ss:Type="String"><?= htmlspecialchars($header) ?></Data></Cell>
                <?php endforeach; ?>
            </Row>
            <?php foreach ($payments as $payment): ?>
            <Row>
                <?php foreach ($columns as $key): ?>
                <Cell><Data ss:Type="<?= $key === 'amount' ? 'Number' : 'String' ?>"><?= htmlspecialchars($payment[$key] ?? '') ?></Data></Cell>
                <?php endforeach; ?>
            </Row>
            <?php endforeach; ?>
            <Row></Row>
            <Row ss:StyleID="Header">
                <Cell><Data ss:Type="String">SUMMARY</Data></Cell>
            </Row>
            <Row>
                <Cell><Data ss:Type="String">Total Payments:</Data></Cell>
                <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $totalAmount ?></Data></Cell>
            </Row>
            <Row>
                <Cell><Data ss:Type="String">Approved:</Data></Cell>
                <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $approvedAmount ?></Data></Cell>
            </Row>
            <Row>
                <Cell><Data ss:Type="String">Pending:</Data></Cell>
                <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?= $pendingAmount ?></Data></Cell>
            </Row>
        </Table>
    </Worksheet>
</Workbook>
        <?php
    } else {
        $filename = 'payments_export_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        
        $output = fopen('php://output', 'w');
        
        // Header row
        fputcsv($output, array_keys($columns));
        
        // Data rows
        foreach ($payments as $payment) {
            $row = [];
            foreach ($columns as $key) {
                $row[] = $payment[$key] ?? '';
            }
            fputcsv($output, $row);
        }
        
        // Summary
        fputcsv($output, []);
        fputcsv($output, ['SUMMARY']);
        fputcsv($output, ['Total Payments:', $totalAmount]);
        fputcsv($output, ['Approved:', $approvedAmount]);
        fputcsv($output, ['Pending:', $pendingAmount]);
        fputcsv($output, ['Export Date:', date('Y-m-d H:i:s')]);
        
        fclose($output);
    }
    
} catch (Exception $e) {
    error_log("Payments export error: " . $e->getMessage());
    http_response_code(500);
    die('Export failed');
}
