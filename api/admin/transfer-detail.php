<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Ensure Admin or Account Manager Access (transfers are not financial)
$auth = new Auth();
if (!$auth->check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

if (!$auth->isAdmin() && !$auth->isAccountManager()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Admin or Account Manager access required']);
    exit;
}

$requestId = $_GET['id'] ?? null;

if (!$requestId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Transfer Request ID is required']);
    exit;
}

try {
    $sql = "
        SELECT 
            tr.*,
            u.name as user_name, 
            u.email as user_email, 
            u.phone as user_phone,
            u.role as user_role,
            COALESCE(u.profile_picture_url, u.avatar_url) as profile_picture_url,
            cs.name as current_school_name,
            cr.name as current_region_name,
            cc.name as current_circuit_name,
            p.teaching_phase,
            p.subjects_taught as subjects,
            p.grades_taught as grades
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools cs ON COALESCE(p.current_school_id, tr.current_school_id) = cs.id
        LEFT JOIN circuits cc ON cs.circuit_id = cc.id
        LEFT JOIN regions cr ON cc.region_id = cr.id
        WHERE tr.id = :id
    ";
    // </CHANGE>

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $requestId]);
    $transfer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transfer) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Transfer request not found']);
        exit;
    }

    // Fetch Destinations (Schools/Circuits/Regions)
    $destSql = "
        SELECT 
            trd.id,
            r.name as region_name,
            c.name as circuit_name,
            s.name as school_name
        FROM transfer_request_destinations trd
        LEFT JOIN regions r ON trd.region_id = r.id
        LEFT JOIN circuits c ON trd.circuit_id = c.id
        LEFT JOIN schools s ON trd.school_id = s.id
        WHERE trd.request_id = :id
    ";
    
    $destStmt = $pdo->prepare($destSql);
    $destStmt->execute(['id' => $requestId]);
    $destinations = $destStmt->fetchAll(PDO::FETCH_ASSOC);

    $transfer['destinations'] = $destinations;

    echo json_encode(['success' => true, 'data' => $transfer]);

} catch (Exception $e) {
    error_log("[TRANSFER_DETAIL_ERROR] " . $e->getMessage() . " | File: " . $e->getFile() . " | Line: " . $e->getLine());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server Error: ' . $e->getMessage(),
        'error_code' => $e->getCode(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}
?>
