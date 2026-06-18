<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/AvatarHelper.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'account_manager'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $matchId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);

    if ($matchId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid match ID']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT 
            ms.*,
            ua.name as user_a_name,
            ua.email as user_a_email,
            ua.phone as user_a_phone,
            ua.gender as user_a_gender,
            ua.role as user_a_role,
            ua.profile_picture as user_a_photo,
            ua.current_school_id as user_a_school_id,
            ua.current_circuit_id as user_a_circuit_id,
            ua.current_region_id as user_a_region_id,
            
            ub.name as user_b_name,
            ub.email as user_b_email,
            ub.phone as user_b_phone,
            ub.gender as user_b_gender,
            ub.role as user_b_role,
            ub.profile_picture as user_b_photo,
            ub.current_school_id as user_b_school_id,
            ub.current_circuit_id as user_b_circuit_id,
            ub.current_region_id as user_b_region_id,
            
            pa.teaching_phase as user_a_phase,
            pa.teaching_phases as user_a_phases_json,
            pa.primary_teaching_phase as user_a_primary_phase,
            pa.subjects_taught as user_a_subjects,
            pa.grades_taught as user_a_grades,
            
            pb.teaching_phase as user_b_phase,
            pb.teaching_phases as user_b_phases_json,
            pb.primary_teaching_phase as user_b_primary_phase,
            pb.subjects_taught as user_b_subjects,
            pb.grades_taught as user_b_grades,
            
            sa.name as user_a_school,
            ca.name as user_a_circuit,
            ra.name as user_a_region,
            
            sb.name as user_b_school,
            cb.name as user_b_circuit,
            rb.name as user_b_region
            
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        
        LEFT JOIN profiles pa ON ua.id = pa.user_id
        LEFT JOIN profiles pb ON ub.id = pb.user_id
        
        LEFT JOIN schools sa ON ua.current_school_id = sa.id
        LEFT JOIN circuits ca ON ua.current_circuit_id = ca.id OR sa.circuit_id = ca.id
        LEFT JOIN regions ra ON ua.current_region_id = ra.id OR ca.region_id = ra.id
        
        LEFT JOIN schools sb ON ub.current_school_id = sb.id
        LEFT JOIN circuits cb ON ub.current_circuit_id = cb.id OR sb.circuit_id = cb.id
        LEFT JOIN regions rb ON ub.current_region_id = rb.id OR cb.region_id = rb.id
        
        WHERE ms.id = ?
        LIMIT 1
    ");
    
    $stmt->execute([$matchId]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$match) {
        http_response_code(404);
        echo json_encode([
            'success' => false, 
            'message' => 'Match not found',
            'debug' => ['match_id' => $matchId]
        ]);
        exit;
    }
    
    $userAData = [
        'gender' => $match['user_a_gender'],
        'profile_picture' => $match['user_a_photo']
    ];
    
    $userBData = [
        'gender' => $match['user_b_gender'],
        'profile_picture' => $match['user_b_photo']
    ];
    
    $match['user_a_photo'] = AvatarHelper::getAvatarUrl($userAData);
    $match['user_b_photo'] = AvatarHelper::getAvatarUrl($userBData);
    
    $match['scores'] = [
        'total' => (int)($match['total_score'] ?? 0),
        'region' => (int)($match['region_score'] ?? 0),
        'subjects' => (int)($match['subject_score'] ?? 0),
        'grades' => (int)($match['grade_score'] ?? 0),
        'circuit' => (int)($match['circuit_score'] ?? 0)
    ];

    $match['user_a_teaching_phase'] = $match['user_a_primary_phase'] ?? $match['user_a_phase'] ?? 'Not specified';
    $match['user_a_multi_phases'] = !empty($match['user_a_phases_json']) ? json_decode($match['user_a_phases_json'], true) : null;
    
    $match['user_a_subjects'] = [];
    if (!empty($match['user_a_subjects'])) {
        $decoded = json_decode($match['user_a_subjects'], true);
        $match['user_a_subjects'] = is_array($decoded) ? $decoded : explode(',', $match['user_a_subjects']);
    }
    
    $match['user_a_grades'] = $match['user_a_grades'] ?? 'Not specified';

    $match['user_b_teaching_phase'] = $match['user_b_primary_phase'] ?? $match['user_b_phase'] ?? 'Not specified';
    $match['user_b_multi_phases'] = !empty($match['user_b_phases_json']) ? json_decode($match['user_b_phases_json'], true) : null;
    
    $match['user_b_subjects'] = [];
    if (!empty($match['user_b_subjects'])) {
        $decoded = json_decode($match['user_b_subjects'], true);
        $match['user_b_subjects'] = is_array($decoded) ? $decoded : explode(',', $match['user_b_subjects']);
    }
    
    $match['user_b_grades'] = $match['user_b_grades'] ?? 'Not specified';
    
    $totalScore = $match['scores']['total'];
    if ($totalScore >= 85) {
        $match['quality_label'] = 'Perfect Match';
        $match['quality_color'] = '#10b981';
    } elseif ($totalScore >= 70) {
        $match['quality_label'] = 'Excellent Match';
        $match['quality_color'] = '#3b82f6';
    } elseif ($totalScore >= 55) {
        $match['quality_label'] = 'Good Match';
        $match['quality_color'] = '#f59e0b';
    } else {
        $match['quality_label'] = 'Fair Match';
        $match['quality_color'] = '#ef4444';
    }

    echo json_encode(['success' => true, 'data' => $match]);

} catch (Exception $e) {
    error_log("Match detail error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server error occurred', 
        'error' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}
