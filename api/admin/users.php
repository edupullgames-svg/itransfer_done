<?php
/**
 * Admin Users API - FIXED: Gender-based avatars display correctly
 */

ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
header('Access-Control-Allow-Origin: *');

function sendJson($data, $code = 200) {
    while (ob_get_level()) ob_end_clean();
    http_response_code($code);
    echo json_encode($data);
    exit;
}

try {
    ob_start();
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/AvatarHelper.php'; // Added AvatarHelper
    ob_end_clean();

    if (!Auth::check()) {
        sendJson(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    $currentUser = Auth::user();
    if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
        sendJson(['success' => false, 'message' => 'Forbidden'], 403);
    }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $perPage;
    
    $search = trim($_GET['search'] ?? '');
    $status = $_GET['status'] ?? 'all';
    $role = $_GET['role'] ?? 'all';
    $plan = $_GET['plan'] ?? 'all';
    $payment = $_GET['payment'] ?? 'all';
    $verification = $_GET['verification'] ?? 'all';
    $transferFilter = $_GET['transfer_status'] ?? 'all';

    $where = ["u.role != 'super_admin'", "u.email != 'admin@itransfernamibia.com'"];
    $params = [];

    if (!empty($search)) {
        $where[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id_number LIKE ?)";
        $searchTerm = "%{$search}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    if ($status !== 'all' && $status !== '') {
        $where[] = "u.approval_status = ?";
        $params[] = $status;
    }

    if ($payment !== 'all' && $payment !== '') {
        $where[] = "u.payment_status = ?";
        $params[] = $payment;
    }

    if ($role !== 'all' && $role !== '') {
        $where[] = "u.role = ?";
        $params[] = $role;
    }
    
    if ($plan !== 'all' && $plan !== '') {
        if ($plan === 'free') {
            $where[] = "(s.plan IS NULL OR s.plan = 'free' OR u.selected_package = 'free')";
        } else {
            $where[] = "(s.plan = ? OR u.selected_package = ?)";
            $params[] = $plan;
            $params[] = $plan;
        }
    }
    
    if ($verification !== 'all' && $verification !== '') {
        if ($verification === 'verified') {
            $where[] = "u.documents_verified = 1";
        } elseif ($verification === 'unverified') {
            $where[] = "u.documents_verified = 0";
        } elseif ($verification === 'pending') {
            $where[] = "u.verification_status = 'pending'";
        }
    }

    if ($transferFilter !== 'all' && $transferFilter !== '') {
        if ($transferFilter === 'with_active') {
            $where[] = "EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id AND status = 'active')";
        } elseif ($transferFilter === 'without') {
            $where[] = "NOT EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id)";
        } elseif ($transferFilter === 'with_matched') {
            $where[] = "EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id AND status = 'matched')";
        } elseif ($transferFilter === 'with_expired') {
            $where[] = "EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id AND status = 'expired')";
        } elseif ($transferFilter === 'with_any') {
            $where[] = "EXISTS (SELECT 1 FROM transfer_requests WHERE user_id = u.id)";
        }
    }

    $whereClause = implode(' AND ', $where);

    $countSql = "SELECT COUNT(DISTINCT u.id) FROM users u 
                 LEFT JOIN subscriptions s ON u.id = s.user_id 
                 WHERE {$whereClause}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalUsers = (int)$countStmt->fetchColumn();

    $sql = "
        SELECT 
            u.*,
            COALESCE(s.plan, u.selected_package, 'free') as subscription_plan,
            s.status as subscription_status,
            s.expires_at as subscription_expires_at,
            (SELECT COUNT(*) FROM transfer_requests WHERE user_id = u.id) as transfer_request_count,
            (SELECT COUNT(*) FROM transfer_requests WHERE user_id = u.id AND status = 'active') as active_transfer_count,
            (SELECT status FROM transfer_requests WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as latest_transfer_status,
            (SELECT created_at FROM transfer_requests WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as latest_transfer_date,
            (SELECT expires_at FROM transfer_requests WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as latest_transfer_expires
        FROM users u
        LEFT JOIN (
            SELECT 
                user_id,
                plan,
                status,
                expires_at,
                ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY created_at DESC) as rn
            FROM subscriptions
        ) s ON u.id = s.user_id AND s.rn = 1
        WHERE {$whereClause}
        ORDER BY u.created_at DESC 
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $perPage;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($users as &$user) {
        $rawType = $user['user_type'] ?? $user['role'];
        $user['user_type'] = ucwords(str_replace('_', ' ', $rawType));
        
        $user['subscription_plan'] = $user['subscription_plan'] ?? 'free';
        $user['subscription_type'] = ucfirst($user['subscription_plan'] ?? 'Free');
        $user['subscription_status'] = $user['subscription_status'] ?? 'inactive';
        
        $user['payment_status_formatted'] = ucfirst($user['payment_status'] ?? 'pending');
        $user['verification_status_formatted'] = $user['documents_verified'] ? 'Verified' : 'Unverified';
        
        // Transfer request data formatting
        $user['has_transfer_request'] = ((int)$user['transfer_request_count']) > 0;
        $user['has_active_transfer'] = ((int)$user['active_transfer_count']) > 0;
        $user['transfer_status_formatted'] = $user['latest_transfer_status'] ? ucfirst($user['latest_transfer_status']) : 'None';
        
        // Use AvatarHelper for gender-based avatar URLs
        $user['profile_picture_url'] = AvatarHelper::getAvatarUrl($user);
        
        unset($user['password']);
        unset($user['subscription_expires_at']);
    }

    sendJson([
        'success' => true,
        'data' => $users,
        'total' => $totalUsers,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($totalUsers / $perPage),
        'count' => count($users),
        'meta' => ['timestamp' => time()]
    ]);

} catch (PDOException $e) {
    error_log("Admin users API error: " . $e->getMessage());
    error_log("SQL State: " . ($e->errorInfo[0] ?? 'Unknown'));
    error_log("Error Code: " . ($e->errorInfo[1] ?? 'Unknown'));
    error_log("Stack trace: " . $e->getTraceAsString());
    
    sendJson([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage(),
        'error_code' => $e->getCode(),
        'sql_state' => $e->errorInfo[0] ?? 'Unknown',
        'details' => 'Check server error logs for more information'
    ], 500);
} catch (Exception $e) {
    error_log("Admin users API error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendJson(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
