<?php
/**
 * Admin Payments List API
 * ENHANCED - Added comprehensive filtering, sorting, and bulk operations support
 */

ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

function jsonOut($data, $code = 200) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
} catch (Throwable $e) {
    error_log("Payments API config error: " . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Server error'], 500);
}

try {
    if (!Auth::check() || !in_array(Auth::user()['role'] ?? '', ['admin', 'super_admin', 'sales_admin'])) {
        jsonOut(['success' => false, 'message' => 'Unauthorized'], 403);
    }
} catch (Throwable $e) {
    error_log("Payments API auth error: " . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Authentication error'], 401);
}

$status = $_GET['status'] ?? '';
$paymentMethod = $_GET['payment_method'] ?? '';
$planType = $_GET['plan_type'] ?? '';
$paymentType = $_GET['payment_type'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$amountMin = $_GET['amount_min'] ?? '';
$amountMax = $_GET['amount_max'] ?? '';
$search = $_GET['search'] ?? '';
$sortColumn = $_GET['sort'] ?? 'created_at';
$sortOrder = $_GET['order'] ?? 'desc';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(100, max(10, (int)($_GET['per_page'] ?? 20)));
$offset = ($page - 1) * $perPage;

$allowedSortColumns = ['user_name', 'amount', 'payment_method', 'status', 'created_at', 'plan_type'];
if (!in_array($sortColumn, $allowedSortColumns)) {
    $sortColumn = 'created_at';
}

$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

try {
    $whereConditions = ['1=1'];
    $params = [];
    
    // Status filter
    if ($status !== 'all' && $status !== '') {
        $whereConditions[] = "p.status = :status";
        $params[':status'] = $status;
    }
    
    // Payment method filter
    if ($paymentMethod !== '') {
        $whereConditions[] = "p.payment_method = :payment_method";
        $params[':payment_method'] = $paymentMethod;
    }
    
    // Plan type filter
    if ($planType !== '') {
        $whereConditions[] = "p.plan_type = :plan_type";
        $params[':plan_type'] = $planType;
    }
    
    // Payment type filter
    if ($paymentType !== '') {
        $whereConditions[] = "p.payment_type = :payment_type";
        $params[':payment_type'] = $paymentType;
    }
    
    // Date range filter
    if ($dateFrom !== '') {
        $whereConditions[] = "DATE(p.created_at) >= :date_from";
        $params[':date_from'] = $dateFrom;
    }
    
    if ($dateTo !== '') {
        $whereConditions[] = "DATE(p.created_at) <= :date_to";
        $params[':date_to'] = $dateTo;
    }
    
    // Amount range filter
    if ($amountMin !== '' && is_numeric($amountMin)) {
        $whereConditions[] = "p.amount >= :amount_min";
        $params[':amount_min'] = (float)$amountMin;
    }
    
    if ($amountMax !== '' && is_numeric($amountMax)) {
        $whereConditions[] = "p.amount <= :amount_max";
        $params[':amount_max'] = (float)$amountMax;
    }
    
    // Search filter (name, email, or transaction reference)
    if ($search !== '') {
        $whereConditions[] = "(u.name LIKE :search OR u.email LIKE :search OR p.transaction_reference LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    $countQuery = "SELECT COUNT(*) FROM payments p JOIN users u ON p.user_id = u.id WHERE $whereClause";
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $totalPayments = (int)$countStmt->fetchColumn();
    
    $query = "
        SELECT 
            p.id,
            p.user_id,
            p.payment_type,
            p.plan_type,
            p.amount,
            p.payment_method,
            p.transaction_reference,
            p.status,
            p.admin_notes,
            p.created_at,
            p.proof_url,
            p.proof_filename,
            u.name as user_name,
            u.email as user_email,
            u.phone as user_phone
        FROM payments p
        JOIN users u ON p.user_id = u.id
        WHERE $whereClause
        ORDER BY p.$sortColumn $sortOrder
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($query);
    
    // Bind all filter parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fix proof URLs
    foreach ($payments as &$payment) {
        if (!empty($payment['proof_url']) && $payment['proof_url'] !== 'whatsapp_pending') {
            if (!str_starts_with($payment['proof_url'], '/') && !str_starts_with($payment['proof_url'], 'http')) {
                $payment['proof_url'] = '/' . $payment['proof_url'];
            }
        } elseif (!empty($payment['proof_filename']) && $payment['proof_filename'] !== 'whatsapp_pending') {
            $payment['proof_url'] = '/uploads/payment_proofs/' . $payment['proof_filename'];
        }
    }

    jsonOut([
        'success' => true,
        'data' => $payments,
        'total' => $totalPayments,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($totalPayments / $perPage),
        'count' => count($payments),
        'filters_applied' => array_filter([
            'status' => $status,
            'payment_method' => $paymentMethod,
            'plan_type' => $planType,
            'payment_type' => $paymentType,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'amount_min' => $amountMin,
            'amount_max' => $amountMax,
            'search' => $search
        ])
    ]);

} catch (Throwable $e) {
    error_log("Payments API error: " . $e->getMessage());
    jsonOut(['success' => false, 'message' => 'Database error'], 500);
}
