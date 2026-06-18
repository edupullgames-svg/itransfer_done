<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

try {
    // - users.name instead of first_name/last_name
    // - current_region_id/desired_region_id instead of from_region_id/to_region_id
    $sql = "
        SELECT 
            tr.id, 
            tr.created_at,
            tr.user_id,
            tr.is_featured,
            u.name,
            u.profile_picture_url,
            u.gender,
            s_current.name as current_school_name,
            r_current.name as current_region_name,
            r_desired.name as desired_region_name,
            (SELECT GROUP_CONCAT(DISTINCT r_dest.name SEPARATOR ', ') 
             FROM transfer_request_destinations trd 
             LEFT JOIN regions r_dest ON trd.region_id = r_dest.id 
             WHERE trd.request_id = tr.id) as destinations_list
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s_current ON COALESCE(p.current_school_id, tr.current_school_id) = s_current.id
        LEFT JOIN regions r_current ON tr.current_region_id = r_current.id
        LEFT JOIN regions r_desired ON tr.desired_region_id = r_desired.id
        WHERE tr.status = 'active' 
            AND (tr.expires_at IS NULL OR tr.expires_at > NOW())
        ORDER BY tr.is_featured DESC, tr.created_at DESC
        LIMIT 6
    ";
    
    $stmt = $pdo->query($sql);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data for frontend
    $formattedRequests = array_map(function($req) {
        // Split name and show only first letter of last name for privacy
        $nameParts = explode(' ', $req['name'] ?? 'Unknown User');
        $displayName = $nameParts[0];
        if (count($nameParts) > 1) {
            $displayName .= ' ' . substr($nameParts[count($nameParts) - 1], 0, 1) . '.';
        }
        
        $avatarUrl = $req['profile_picture_url'];
        if (empty($avatarUrl) || strpos($avatarUrl, 'null') !== false) {
            $gender = strtolower($req['gender'] ?? 'male');
            if ($gender !== 'male' && $gender !== 'female') {
                $gender = 'male';
            }
            $avatarUrl = BASE_PATH . '/assets/images/avatars/' . $gender . '.webp';
        } else if (!preg_match('/^https?:\/\//', $avatarUrl)) {
            // Make sure avatar URL is absolute
            $avatarUrl = BASE_PATH . '/' . ltrim($avatarUrl, '/');
        }
        
        // Use destinations_list if desired_region_name is empty
        $toRegion = $req['desired_region_name'];
        if (empty($toRegion) && !empty($req['destinations_list'])) {
            $toRegion = $req['destinations_list'];
        }
        if (empty($toRegion)) {
            $toRegion = 'Any Region';
        }
        
        return [
            'id' => $req['id'],
            'user_id' => $req['user_id'],
            'teacher_name' => $displayName,
            'avatar_url' => $avatarUrl,
            'current_school' => $req['current_school_name'] ?? 'School Not Listed',
            'from_region' => $req['current_region_name'] ?? 'Region Not Listed',
            'to_region' => $toRegion,
            'date' => date('M d, Y', strtotime($req['created_at'])),
            'is_featured' => (bool)$req['is_featured']
        ];
    }, $requests);

    echo json_encode([
        'success' => true,
        'data' => $formattedRequests
    ]);

} catch (PDOException $e) {
    error_log("Latest Requests API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error occurred', 'debug' => $e->getMessage()]);
}
?>
