<?php
/**
 * Export Users to CSV API - Enterprise-Grade Implementation
 * Exports user data in CSV format with comprehensive filtering
 */

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AuditLogger.php';

if (!Auth::check() || !in_array(Auth::user()['role'] ?? '', ['admin', 'super_admin', 'account_manager'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$adminUser = Auth::user();
$audit = new AuditLogger($pdo, $adminUser);

try {
    $status = $_GET['status'] ?? '';
    $role = $_GET['role'] ?? '';
    $plan = $_GET['plan'] ?? '';
    $payment = $_GET['payment'] ?? '';
    $verification = $_GET['verification'] ?? '';
    $transferStatus = $_GET['transfer_status'] ?? '';
    $search = $_GET['search'] ?? '';
    $ids = $_GET['ids'] ?? ''; // For bulk export of selected users
    
    $where = ["u.role NOT IN ('admin', 'super_admin')"];
    $params = [];
    
    // Build WHERE clause based on filters
    if (!empty($ids)) {
        $idArray = array_filter(array_map('intval', explode(',', $ids)));
        if (!empty($idArray)) {
            $placeholders = implode(',', array_fill(0, count($idArray), '?'));
            $where[] = "u.id IN ($placeholders)";
            $params = array_merge($params, $idArray);
        }
    }

    if (!empty($status)) {
        $where[] = "u.approval_status = ?";
        $params[] = $status;
    }

    if (!empty($role)) {
        $where[] = "u.role = ?";
        $params[] = $role;
    }
    
    if (!empty($plan)) {
        $where[] = "u.subscription_plan = ?";
        $params[] = $plan;
    }
    
    if (!empty($payment)) {
        $where[] = "u.payment_status = ?";
        $params[] = $payment;
    }
    
    if (!empty($verification)) {
        $where[] = "u.verification_status = ?";
        $params[] = $verification;
    }
    
    if (!empty($search)) {
        $where[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id_number LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    $whereClause = implode(' AND ', $where);

    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.id_number,
            u.role,
            u.gender,
            u.approval_status,
            u.subscription_plan,
            u.payment_status,
            u.verification_status,
            p.current_school_name,
            p.current_region,
            p.current_circuit,
            p.years_of_experience,
            p.teaching_phase,
            u.created_at,
            u.last_login,
            u.approved_at,
            u.approved_by
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        WHERE $whereClause
        ORDER BY u.created_at DESC
    ");
    
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="users_export_' . date('Y-m-d_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    fputcsv($output, [
        'ID', 
        'Name', 
        'Email', 
        'Phone', 
        'ID Number',
        'Role', 
        'Gender',
        'Approval Status',
        'Payment Status',
        'Verification Status', 
        'Subscription Plan',
        'Current School',
        'Region',
        'Circuit',
        'Teaching Phase',
        'Years of Experience',
        'Registered Date', 
        'Last Login',
        'Approved Date',
        'Approved By'
    ]);

    foreach ($users as $user) {
        fputcsv($output, [
            $user['id'],
            $user['name'],
            $user['email'],
            $user['phone'] ?? 'N/A',
            $user['id_number'] ?? 'N/A',
            ucfirst(str_replace('_', ' ', $user['role'])),
            ucfirst($user['gender'] ?? 'N/A'),
            ucfirst($user['approval_status']),
            ucfirst($user['payment_status'] ?? 'N/A'),
            ucfirst($user['verification_status'] ?? 'N/A'),
            ucfirst($user['subscription_plan'] ?? 'free'),
            $user['current_school_name'] ?? 'N/A',
            $user['current_region'] ?? 'N/A',
            $user['current_circuit'] ?? 'N/A',
            $user['teaching_phase'] ?? 'N/A',
            $user['years_of_experience'] ?? 'N/A',
            $user['created_at'] ? date('Y-m-d H:i', strtotime($user['created_at'])) : 'N/A',
            $user['last_login'] ? date('Y-m-d H:i', strtotime($user['last_login'])) : 'Never',
            $user['approved_at'] ? date('Y-m-d H:i', strtotime($user['approved_at'])) : 'N/A',
            $user['approved_by'] ?? 'N/A'
        ]);
    }

    fclose($output);
    
    $audit->log(
        AuditLogger::ACTION_EXPORT,
        'user',
        null,
        [
            'total_exported' => count($users),
            'filters' => [
                'status' => $status,
                'role' => $role,
                'plan' => $plan,
                'payment' => $payment,
                'verification' => $verification,
                'search' => $search ? 'yes' : 'no',
                'bulk_ids' => !empty($ids) ? 'yes' : 'no'
            ]
        ],
        "Exported " . count($users) . " users to CSV"
    );
    
    exit;

} catch (PDOException $e) {
    error_log("Export users error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    exit('Export failed');
}
