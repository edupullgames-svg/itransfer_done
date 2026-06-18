<?php
/**
 * Report Generation API
 * Generate various system reports and export to CSV/PDF
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$reportType = $data['report_type'] ?? null;
$format = $data['format'] ?? 'csv';

if (!$reportType) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Report type is required']);
    exit;
}

try {
    $reportData = [];
    $headers = [];
    
    switch ($reportType) {
        case 'user_registrations':
            $stmt = $pdo->query("
                SELECT id, name, email, role, approval_status, subscription_plan, created_at 
                FROM users 
                ORDER BY created_at DESC
            ");
            $reportData = $stmt->fetchAll();
            $headers = ['ID', 'Name', 'Email', 'Role', 'Status', 'Plan', 'Registered'];
            break;
            
        case 'revenue_summary':
            $stmt = $pdo->query("
                SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as payment_count,
                    SUM(amount) as total_amount,
                    SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END) as approved_amount
                FROM payments
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month DESC
            ");
            $reportData = $stmt->fetchAll();
            $headers = ['Month', 'Payment Count', 'Total Amount', 'Approved Amount'];
            break;
            
        case 'transfer_summary':
            $stmt = $pdo->query("
                SELECT 
                    tr.id,
                    u.name as user_name,
                    s1.name as current_school,
                    s2.name as desired_school,
                    tr.status,
                    tr.created_at
                FROM transfer_requests tr
                JOIN users u ON tr.user_id = u.id
                LEFT JOIN schools s1 ON tr.current_school_id = s1.id
                LEFT JOIN schools s2 ON tr.desired_school_id = s2.id
                ORDER BY tr.created_at DESC
            ");
            $reportData = $stmt->fetchAll();
            $headers = ['ID', 'User', 'Current School', 'Desired School', 'Status', 'Created'];
            break;
            
        case 'campaign_performance':
            $stmt = $pdo->query("
                SELECT 
                    id, title, company_name, placement, status,
                    impressions, clicks, duration_days, amount,
                    ROUND((clicks / NULLIF(impressions, 0)) * 100, 2) as ctr,
                    created_at
                FROM adverts
                ORDER BY created_at DESC
            ");
            $reportData = $stmt->fetchAll();
            $headers = ['ID', 'Title', 'Company', 'Placement', 'Status', 'Impressions', 'Clicks', 'Duration', 'Amount', 'CTR%', 'Created'];
            break;
            
        default:
            throw new Exception('Invalid report type');
    }
    
    if ($format === 'csv') {
        // Generate CSV
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $reportType . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, $headers);
        
        foreach ($reportData as $row) {
            fputcsv($output, array_values($row));
        }
        
        fclose($output);
        exit;
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'Report generated successfully',
            'data' => $reportData,
            'headers' => $headers
        ]);
    }
    
} catch (Exception $e) {
    error_log("Report generation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
