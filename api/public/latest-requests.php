<?php
/**
 * Public API - Latest Transfer Requests
 * Returns recent transfer requests for the landing page
 * Updated to use centralized AvatarHelper for gender-based avatars
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

try {
    $limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 12) : 6;
    
    error_log("[v0] latest-requests.php called with limit: $limit");
    
    $stmt = $pdo->prepare("
        SELECT 
            tr.id,
            tr.status,
            tr.is_featured,
            tr.created_at,
            tr.current_school,
            tr.current_circuit,
            tr.current_region,
            tr.desired_school,
            tr.desired_circuit,
            tr.desired_region,
            u.name as teacher_name,
            u.role as user_role,
            u.profile_picture as profile_picture,
            u.profile_picture_url as profile_picture_url,
            u.avatar_url as avatar_url,
            u.gender,
            u.selected_package,
            COALESCE(s.name, tr.current_school, 'School Not Specified') as school_name,
            COALESCE(cr.name, tr.current_region, 'Region Not Specified') as from_region,
            COALESCE(cc.name, tr.current_circuit, 'Circuit Not Specified') as from_circuit,
            COALESCE(dr.name, tr.desired_region, 'Any Region') as to_region,
            COALESCE(dc.name, tr.desired_circuit, 'Any Circuit') as to_circuit,
            COALESCE(ds.name, tr.desired_school, 'Any School') as preferred_school
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN schools s ON tr.current_school_id = s.id
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        LEFT JOIN circuits cc ON tr.current_circuit_id = cc.id
        LEFT JOIN regions dr ON tr.desired_region_id = dr.id
        LEFT JOIN circuits dc ON tr.desired_circuit_id = dc.id
        LEFT JOIN schools ds ON tr.desired_school = ds.name
        WHERE tr.status IN ('active', 'pending', 'open')
            AND u.status = 'active'
        ORDER BY tr.is_featured DESC, tr.created_at DESC
        LIMIT :limit
    ");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("[v0] Found " . count($requests) . " transfer requests");
    
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    
    $formattedRequests = array_map(function($req) use ($basePath) {
        $createdAt = new DateTime($req['created_at']);
        $now = new DateTime();
        $diff = $now->diff($createdAt);
        
        if ($diff->days == 0) {
            if ($diff->h == 0) {
                $date = $diff->i . ' min ago';
            } else {
                $date = $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
            }
        } elseif ($diff->days == 1) {
            $date = 'Yesterday';
        } elseif ($diff->days < 7) {
            $date = $diff->days . ' days ago';
        } else {
            $date = $createdAt->format('M j, Y');
        }
        
        // Format teacher name for privacy - show first name + initial
        $nameParts = explode(' ', $req['teacher_name'] ?? 'Anonymous');
        $displayName = $nameParts[0];
        if (count($nameParts) > 1) {
            $displayName .= ' ' . strtoupper(substr($nameParts[count($nameParts) - 1], 0, 1)) . '.';
        }
        
        $userData = [
            'gender' => strtolower(trim($req['gender'] ?? 'male')), // Normalize gender to lowercase
            'profile_picture' => $req['profile_picture'],
            'profile_picture_url' => $req['profile_picture_url'],
            'avatar_url' => $req['avatar_url']
        ];
        $avatarUrl = AvatarHelper::getAvatarUrl($userData);
        
        // Format role for display
        $role = strtoupper($req['user_role'] ?? 'teacher');
        if ($role === 'HOD') {
            $role = 'HOD';
        } else {
            $role = ucfirst(strtolower($role));
        }
        
        return [
            'id' => (int)$req['id'],
            'teacher_name' => $displayName,
            'role' => $role,
            'avatar_url' => $avatarUrl,
            'gender' => strtolower(trim($req['gender'] ?? 'male')), // Add normalized gender to response
            'current_school' => $req['school_name'] ?: $req['current_school'] ?: 'School Not Specified',
            'current_region' => $req['from_region'] ?: $req['current_region'] ?: 'Region Not Specified',
            'current_circuit' => $req['from_circuit'] ?: $req['current_circuit'] ?: 'Circuit Not Specified',
            'preferred_school' => $req['preferred_school'] ?: $req['desired_school'] ?: 'Any School',
            'preferred_region' => $req['to_region'] ?: $req['desired_region'] ?: 'Any Region',
            'preferred_circuit' => $req['to_circuit'] ?: $req['desired_circuit'] ?: 'Any Circuit',
            'is_featured' => (bool)$req['is_featured'],
            'plan' => $req['selected_package'] ?? 'free',
            'date' => $date
        ];
    }, $requests);
    
    error_log("[v0] Successfully formatted " . count($formattedRequests) . " requests");
    
    echo json_encode([
        'success' => true,
        'data' => $formattedRequests,
        'count' => count($formattedRequests)
    ]);
    
} catch (PDOException $e) {
    error_log("[v0] Database error in latest-requests: " . $e->getMessage());
    error_log("[v0] SQL State: " . $e->getCode());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error',
        'data' => []
    ]);
} catch (Exception $e) {
    error_log("[v0] General error in latest-requests: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error',
        'data' => []
    ]);
}
