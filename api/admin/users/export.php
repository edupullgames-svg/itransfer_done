<?php
/**
 * Admin Users Export API
 * Exports users to CSV or Excel format for accounting purposes
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

// Admin check
if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    die('Unauthorized');
}

try {
    $adminUser = Auth::user();
    $logStmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) VALUES (?, 'user_export', ?, ?, NOW())");
    $logStmt->execute([$adminUser['id'], json_encode(['format' => $_GET['format'] ?? 'csv']), $_SERVER['REMOTE_ADDR'] ?? '']);
} catch (Exception $e) {
    // Continue even if logging fails
}

$format = $_GET['format'] ?? 'csv';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';
$role = $_GET['role'] ?? 'all';
$payment = $_GET['payment'] ?? 'all';
$verification = $_GET['verification'] ?? 'all';
$transferFilter = $_GET['transfer_status'] ?? 'all';

try {
    $sql = "SELECT 
                u.id,
                u.name,
                u.email,
                u.phone,
                u.role,
                u.gender,
                u.approval_status,
                u.status,
                u.payment_status,
                u.subscription_plan,
                u.selected_package,
                u.is_verified,
                u.employer_code,
                u.current_school,
                r.name as region_name,
                c.name as circuit_name,
                u.created_at,
                u.last_login,
                COALESCE(s.plan, 'free') as active_plan,
                s.status as subscription_status,
                s.expires_at as subscription_expires,
                (SELECT COUNT(*) FROM transfer_requests WHERE user_id = u.id) as transfer_request_count,
                (SELECT COUNT(*) FROM transfer_requests WHERE user_id = u.id AND status = 'active') as active_transfer_count,
                (SELECT status FROM transfer_requests WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as latest_transfer_status,
                (SELECT created_at FROM transfer_requests WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as latest_transfer_date,
                (SELECT expires_at FROM transfer_requests WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as latest_transfer_expires
            FROM users u
            LEFT JOIN regions r ON u.current_region_id = r.id
            LEFT JOIN circuits c ON u.current_circuit_id = c.id
            LEFT JOIN subscriptions s ON u.id = s.user_id AND s.status = 'active'
            WHERE u.role != 'super_admin' AND u.email != 'admin@itransfernamibia.com'";
    
    $params = [];
    
    if ($search) {
        $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
        $params['search'] = "%{$search}%";
    }
    
    if ($status !== 'all' && $status !== '') {
        $sql .= " AND u.approval_status = :status";
        $params['status'] = $status;
    }
    
    if ($role !== 'all' && $role !== '') {
        $sql .= " AND u.role = :role";
        $params['role'] = $role;
    }
    
    if ($payment !== 'all' && $payment !== '') {
        $sql .= " AND u.payment_status = :payment";
        $params['payment'] = $payment;
    }
    
    if ($verification !== 'all' && $verification !== '') {
        if ($verification === 'verified') {
            $sql .= " AND u.documents_verified = 1";
        } elseif ($verification === 'unverified') {
            $sql .= " AND u.documents_verified = 0";
        } elseif ($verification === 'pending') {
            $sql .= " AND u.verification_status = 'pending'";
        }
    }
    
    if ($transferFilter !== 'all' && $transferFilter !== '') {
        if ($transferFilter === 'with_active') {
            $sql .= " AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id AND status = 'active')";
        } elseif ($transferFilter === 'without') {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id)";
        } elseif ($transferFilter === 'with_matched') {
            $sql .= " AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id AND status = 'matched')";
        } elseif ($transferFilter === 'with_expired') {
            $sql .= " AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id AND status = 'expired')";
        } elseif ($transferFilter === 'with_any') {
            $sql .= " AND EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id)";
        }
    }
    
    $sql .= " ORDER BY u.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $columns = [
        'ID' => 'id',
        'Name' => 'name',
        'Email' => 'email',
        'Phone' => 'phone',
        'Role' => 'role',
        'Gender' => 'gender',
        'Approval Status' => 'approval_status',
        'Account Status' => 'status',
        'Payment Status' => 'payment_status',
        'Subscription Plan' => 'active_plan',
        'Subscription Status' => 'subscription_status',
        'Subscription Expires' => 'subscription_expires',
        'Verified' => 'is_verified',
        'Has Transfer Request' => 'has_transfer_request',
        'Transfer Request Count' => 'transfer_request_count',
        'Active Transfers' => 'active_transfer_count',
        'Latest Transfer Status' => 'latest_transfer_status',
        'Latest Transfer Date' => 'latest_transfer_date',
        'Transfer Expires At' => 'latest_transfer_expires',
        'Employer Code' => 'employer_code',
        'School' => 'current_school',
        'Region' => 'region_name',
        'Circuit' => 'circuit_name',
        'Registered' => 'created_at',
        'Last Login' => 'last_login'
    ];
    
    if ($format === 'excel') {
        // Excel XML format
        $filename = 'users_export_' . date('Y-m-d_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo "\n";
        ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
          xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    <Worksheet ss:Name="Users">
        <Table>
            <Row>
                <?php foreach (array_keys($columns) as $header): ?>
                <Cell><Data ss:Type="String"><?= htmlspecialchars($header) ?></Data></Cell>
                <?php endforeach; ?>
            </Row>
            <?php foreach ($users as $user): ?>
            <Row>
                <?php foreach ($columns as $header => $key): ?>
                <Cell><Data ss:Type="String"><?php 
                    $value = $user[$key] ?? '';
                    if ($key === 'is_verified') {
                        echo htmlspecialchars($value ? 'Yes' : 'No');
                    } elseif ($key === 'has_transfer_request') {
                        echo htmlspecialchars(((int)($user['transfer_request_count'] ?? 0)) > 0 ? 'Yes' : 'No');
                    } elseif ($key === 'latest_transfer_status') {
                        echo htmlspecialchars($value ?: 'None');
                    } else {
                        echo htmlspecialchars($value);
                    }
                ?></Data></Cell>
                <?php endforeach; ?>
            </Row>
            <?php endforeach; ?>
        </Table>
    </Worksheet>
</Workbook>
        <?php
    } else {
        // CSV format
        $filename = 'users_export_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        // UTF-8 BOM for Excel compatibility
        echo "\xEF\xBB\xBF";
        
        $output = fopen('php://output', 'w');
        
        // Header row
        fputcsv($output, array_keys($columns));
        
        // Data rows
        foreach ($users as $user) {
            $row = [];
            foreach ($columns as $header => $key) {
                $value = $user[$key] ?? '';
                if ($key === 'is_verified') {
                    $value = $value ? 'Yes' : 'No';
                } elseif ($key === 'has_transfer_request') {
                    $value = ((int)($user['transfer_request_count'] ?? 0)) > 0 ? 'Yes' : 'No';
                } elseif ($key === 'latest_transfer_status') {
                    $value = $value ?: 'None';
                }
                $row[] = $value;
            }
            fputcsv($output, $row);
        }
        
        fclose($output);
    }
    
} catch (Exception $e) {
    error_log("Export error: " . $e->getMessage() . " | Stack: " . $e->getTraceAsString());
    http_response_code(500);
    
    // Return appropriate response based on request type
    if (!headers_sent()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Export failed. Please try again or contact support.',
            'message' => defined('APP_ENV') && APP_ENV === 'development' ? $e->getMessage() : 'An error occurred during export'
        ]);
    }
    exit;
}
