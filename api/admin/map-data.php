<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Ensure admin access
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

try {
    // Get active transfer requests with location data
    // Use LEFT JOINs to ensure we get data even if some relations are missing
    $stmt = $pdo->prepare("
        SELECT 
            tr.id,
            tr.latitude,
            tr.longitude,
            tr.status,
            tr.notes,
            u.id as user_id,
            u.name as user_name,
            u.role as user_role,
            COALESCE(cs.name, u.current_school, 'Unknown School') as current_school_name,
            COALESCE(cr.name, 'Unknown Region') as current_region_name
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        WHERE tr.status IN ('active', 'open', 'matched') 
        AND tr.latitude IS NOT NULL 
        AND tr.longitude IS NOT NULL
    ");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($requests); // Return direct array as expected by some views, or wrap in object
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
