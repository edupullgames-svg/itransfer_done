<?php
/**
 * Transfer Detail API - Enhanced with urgency, transfer_type, reason and VIEW LIMIT ENFORCEMENT
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/Auth.php';

$requestId = $_GET['id'] ?? null;

if (!$requestId || !is_numeric($requestId)) {
    echo json_encode(['success' => false, 'message' => 'Valid request ID is required']);
    exit;
}

$userId = null;
if (Auth::check()) {
    $userId = Auth::id();
    $viewPermission = PlanHelper::canViewTransferProfile($pdo, $userId, $requestId);
    
    if (!$viewPermission['can_view']) {
        echo json_encode([
            'success' => false,
            'message' => $viewPermission['reason'],
            'limit_reached' => true,
            'views_used' => $viewPermission['views_used'],
            'views_limit' => $viewPermission['views_limit'],
            'views_remaining' => $viewPermission['views_remaining'],
            'upgrade_required' => $viewPermission['upgrade_required'],
            'upgrade_url' => $viewPermission['upgrade_url']
        ]);
        exit;
    }
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            tr.id,
            tr.user_id,
            tr.status,
            tr.notes,
            tr.urgency,
            tr.transfer_type,
            tr.reason,
            tr.created_at,
            tr.updated_at,
            tr.view_count,
            
            /* User info */
            u.name as user_name, 
            u.role as user_role,
            u.gender,
            u.email as user_email,
            COALESCE(u.profile_picture_url, u.avatar_url) as user_avatar,
            COALESCE(u.subscription_plan, u.selected_package, 'free') as subscription_plan,
            
            /* Profile data */
            p.bio,
            p.subjects_taught,
            p.grades_taught,
            p.employer_code,
            p.id_number,
            p.employment_status,
            p.qualification,
            p.years_experience,
            
            /* Current location */
            COALESCE(tr.current_school, cs.name) as current_school,
            COALESCE(tr.current_circuit, cc.name) as current_circuit,
            COALESCE(tr.current_region, cr.name) as current_region,
            
            /* Desired location */
            COALESCE(tr.desired_school, '') as desired_school,
            COALESCE(tr.desired_circuit, dc.name) as desired_circuit,
            COALESCE(tr.desired_region, dr.name) as desired_region
            
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN profiles p ON u.id = p.user_id
        
        /* Current location joins */
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN circuits cc ON tr.current_circuit_id = cc.id
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        
        /* Desired location joins */
        LEFT JOIN circuits dc ON tr.desired_circuit_id = dc.id
        LEFT JOIN regions dr ON tr.desired_region_id = dr.id
        
        WHERE tr.id = ?
    ");
    
    $stmt->execute([$requestId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($request) {
        $gender = strtolower($request['gender'] ?? 'male');
        if ($gender !== 'male' && $gender !== 'female') $gender = 'male';
        
        $userForAvatar = [
            'profile_picture_url' => $request['user_avatar'],
            'gender' => $gender
        ];
        $request['user_avatar'] = AvatarHelper::getAvatarUrl($userForAvatar);
        $request['default_avatar'] = AvatarHelper::getDefaultAvatar($userForAvatar);
        
        $request['urgency'] = $request['urgency'] ?? 'normal';
        $request['transfer_type'] = $request['transfer_type'] ?? 'either';
        $request['reason'] = $request['reason'] ?? $request['notes'] ?? '';
        
        $transferTypeMap = [
            'mutual' => 'Mutual Exchange',
            'one_way' => 'One-way',
            'either' => 'Either'
        ];
        $request['transfer_type_display'] = $transferTypeMap[$request['transfer_type']] ?? 'Either';
        
        $urgencyMap = [
            'normal' => 'Normal',
            'urgent' => 'Urgent',
            'flexible' => 'Flexible'
        ];
        $request['urgency_display'] = $urgencyMap[$request['urgency']] ?? 'Normal';
        
        if ($userId) {
            PlanHelper::trackProfileView($pdo, $userId, $requestId);
        }
        
        // Increment view count
        try {
            $updateStmt = $pdo->prepare("UPDATE transfer_requests SET view_count = COALESCE(view_count, 0) + 1 WHERE id = ?");
            $updateStmt->execute([$requestId]);
        } catch (Exception $e) {
            // Ignore view count errors
        }
        
        $usageStats = null;
        $viewsRemaining = -1;
        if ($userId) {
            $usageStats = PlanHelper::getUserUsageStats($pdo, $userId);
            $viewsRemaining = $usageStats['views_remaining'] ?? -1;
        }
        
        echo json_encode([
            'success' => true, 
            'data' => $request,
            'usage_stats' => $usageStats,
            'views_remaining' => $viewsRemaining
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Transfer request not found']);
    }
    
} catch (PDOException $e) {
    error_log("Transfer detail error: " . $e->getMessage());
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                tr.*,
                u.name as user_name, 
                u.role as user_role,
                u.gender,
                COALESCE(u.profile_picture_url, u.avatar_url) as user_avatar,
                COALESCE(u.subscription_plan, 'free') as subscription_plan
            FROM transfer_requests tr
            JOIN users u ON tr.user_id = u.id
            WHERE tr.id = ?
        ");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($request) {
            $gender = strtolower($request['gender'] ?? 'male');
            $userForAvatar = [
                'profile_picture_url' => $request['user_avatar'],
                'gender' => $gender
            ];
            $request['user_avatar'] = AvatarHelper::getAvatarUrl($userForAvatar);
            $request['default_avatar'] = AvatarHelper::getDefaultAvatar($userForAvatar);
            
            echo json_encode(['success' => true, 'data' => $request]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Transfer request not found']);
        }
    } catch (PDOException $e2) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error occurred'
        ]);
    }
}
