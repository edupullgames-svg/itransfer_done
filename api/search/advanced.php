<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/Security.php';

header('Content-Type: application/json');

// Check authentication
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = Auth::user();

try {
    // Get search parameters
    $search = $_GET['search'] ?? '';
    $region = $_GET['region'] ?? '';
    $circuit = $_GET['circuit'] ?? '';
    $subject = $_GET['subject'] ?? '';
    $status = $_GET['status'] ?? 'active';
    $sortBy = $_GET['sort_by'] ?? 'created_at';
    $sortOrder = $_GET['sort_order'] ?? 'DESC';
    $page = (int)($_GET['page'] ?? 1);
    $perPage = (int)($_GET['per_page'] ?? 12);
    $offset = ($page - 1) * $perPage;
    
    // Build query with filters
    $where = ["tr.status = :status"];
    $params = [':status' => $status];
    
    if (!empty($search)) {
        $where[] = "(u.name LIKE :search OR tr.notes LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    
    if (!empty($region)) {
        $where[] = "(tr.current_region_id = :region OR tr.desired_region_id = :region)";
        $params[':region'] = $region;
    }
    
    if (!empty($circuit)) {
        $where[] = "(tr.current_circuit_id = :circuit OR tr.desired_circuit_id = :circuit)";
        $params[':circuit'] = $circuit;
    }
    
    if (!empty($subject)) {
        $where[] = "tr.subject_id = :subject";
        $params[':subject'] = $subject;
    }
    
    $whereSQL = implode(' AND ', $where);
    
    // Validate sort column to prevent SQL injection
    $allowedSortColumns = ['created_at', 'is_featured', 'updated_at'];
    if (!in_array($sortBy, $allowedSortColumns)) {
        $sortBy = 'created_at';
    }
    
    // Validate sort order
    $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
    // </CHANGE>
    
    // Get total count - Use LEFT JOINs to handle missing relations
    $countSQL = "
        SELECT COUNT(DISTINCT tr.id) as total
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN regions r_from ON tr.current_region_id = r_from.id
        LEFT JOIN circuits c_from ON tr.current_circuit_id = c_from.id
        LEFT JOIN regions r_to ON tr.desired_region_id = r_to.id
        LEFT JOIN circuits c_to ON tr.desired_circuit_id = c_to.id
        WHERE $whereSQL
    ";
    
    $stmt = $pdo->prepare($countSQL);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];
    
    $sql = "
        SELECT 
            tr.*,
            u.name as user_name,
            COALESCE(u.profile_picture_url, u.avatar_url) as profile_picture,
            p.qualification,
            COALESCE(p.years_experience, p.experience_years, 0) as years_experience,
            r_from.name as current_region,
            c_from.name as current_circuit,
            r_to.name as desired_region,
            c_to.name as desired_circuit
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN regions r_from ON tr.current_region_id = r_from.id
        LEFT JOIN circuits c_from ON tr.current_circuit_id = c_from.id
        LEFT JOIN regions r_to ON tr.desired_region_id = r_to.id
        LEFT JOIN circuits c_to ON tr.desired_circuit_id = c_to.id
        WHERE $whereSQL
        ORDER BY tr." . $sortBy . " " . $sortOrder . "
        LIMIT :perPage OFFSET :offset
    ";
    // </CHANGE>
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    // </CHANGE>
    
    $results = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $results,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Advanced search error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Search failed']);
}
