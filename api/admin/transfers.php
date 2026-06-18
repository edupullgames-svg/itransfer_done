<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $search = $_GET['search'] ?? '';
    $role = $_GET['role'] ?? '';
    $status = $_GET['status'] ?? '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

    // Updated query to use the new columns and handle missing joins gracefully
    $sql = "
        SELECT tr.*, 
               u.name as user_name, u.email as user_email, u.role, u.profile_picture_url, u.gender,
               COALESCE(cs.name, u.current_school, 'N/A') as current_school_name,
               COALESCE(cr.name, 'N/A') as current_region_name,
               (SELECT GROUP_CONCAT(r.name SEPARATOR ', ') 
                FROM transfer_request_destinations trd 
                JOIN regions r ON trd.region_id = r.id 
                WHERE trd.request_id = tr.id) as desired_region_names
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (u.name LIKE :search OR u.email LIKE :search)";
        $params['search'] = "%$search%";
    }
    
    if (!empty($role)) {
        $sql .= " AND u.role = :role";
        $params['role'] = $role;
    }
    
    if (!empty($status)) {
        $sql .= " AND tr.status = :status";
        $params['status'] = $status;
    }
    
    $sql .= " ORDER BY tr.created_at DESC LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue(":$key", $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    
    $stmt->execute();
    $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $transfers]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
