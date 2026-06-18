<?php
/**
 * Get Match Profile Details API
 * Returns full profile information for a matched user
 */
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';

// Check authentication
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error_code' => 'AUTH_REQUIRED',
        'message' => 'Authentication required'
    ]);
    exit;
}

$currentUserId = Auth::id();
$userPlan = PlanHelper::getUserPlan($pdo, $currentUserId);

// Get match user ID from query params
$matchUserId = $_GET['user_id'] ?? $_GET['match_id'] ?? null;

if (!$matchUserId) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error_code' => 'MISSING_USER_ID',
        'message' => 'User ID is required'
    ]);
    exit;
}

// Check if user can view full matches
if (!PlanHelper::canViewFullMatch($userPlan)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error_code' => 'UPGRADE_REQUIRED',
        'message' => 'Upgrade to Standard or Premium plan to view full match profiles',
        'upgrade_url' => BASE_PATH . '/dashboard/subscription',
        'required_plan' => 'standard'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.role,
            u.gender,
            u.subscription_plan,
            u.profile_picture_url,
            u.bio,
            u.created_at,
            u.qualification_level,
            u.years_experience,
            u.primary_teaching_phase,
            u.position,
            u.current_school,
            u.current_circuit_id,
            u.current_region_id,
            u.current_school_id
        FROM users u
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->execute([$matchUserId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$profile) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error_code' => 'USER_NOT_FOUND',
            'message' => 'User profile not found',
            'debug' => "User ID $matchUserId not found in database"
        ]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT 
            upa.phase,
            GROUP_CONCAT(DISTINCT upa.grade_level ORDER BY upa.grade_level) as grades,
            GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects
        FROM user_phase_assignments upa
        JOIN subjects s ON upa.subject_id = s.id
        WHERE upa.user_id = ?
        GROUP BY upa.phase
        ORDER BY 
            CASE upa.phase
                WHEN 'Junior Primary' THEN 1
                WHEN 'Upper Primary' THEN 2
                WHEN 'Junior Secondary' THEN 3
                WHEN 'Senior Secondary' THEN 4
                ELSE 5
            END
    ");
    $stmt->execute([$matchUserId]);
    $phaseAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Store phase-specific data
    $profile['phase_assignments'] = $phaseAssignments;

    $phaseStrings = [];
    foreach ($phaseAssignments as $assignment) {
        $phaseStrings[] = $assignment['phase'] . " (Gr " . $assignment['grades'] . ")";
    }
    $profile['phase'] = !empty($phaseStrings) ? implode(' + ', $phaseStrings) : 'Not specified';
    
    if ($profile['current_region_id']) {
        $stmt = $pdo->prepare("SELECT name FROM regions WHERE id = ?");
        $stmt->execute([$profile['current_region_id']]);
        $profile['current_region_name'] = $stmt->fetchColumn() ?: 'Not specified';
    } else {
        $profile['current_region_name'] = 'Not specified';
    }

    if ($profile['current_circuit_id']) {
        $stmt = $pdo->prepare("SELECT name FROM circuits WHERE id = ?");
        $stmt->execute([$profile['current_circuit_id']]);
        $profile['current_circuit_name'] = $stmt->fetchColumn() ?: 'Not specified';
    } else {
        $profile['current_circuit_name'] = 'Not specified';
    }

    if ($profile['current_school_id']) {
        $stmt = $pdo->prepare("SELECT name FROM schools WHERE id = ?");
        $stmt->execute([$profile['current_school_id']]);
        $profile['current_school_name'] = $stmt->fetchColumn() ?: 'Not specified';
    } else {
        $profile['current_school_name'] = $profile['current_school'] ?? 'Not specified';
    }

    $stmt = $pdo->prepare("
        SELECT 
            id as transfer_request_id,
            desired_school,
            desired_circuit_id,
            desired_region_id,
            reason,
            transfer_type,
            urgency,
            status as request_status,
            view_count
        FROM transfer_requests
        WHERE user_id = ? AND status = 'active'
        LIMIT 1
    ");
    $stmt->execute([$matchUserId]);
    $transferData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($transferData) {
        $profile = array_merge($profile, $transferData);
        
        if ($transferData['desired_region_id']) {
            $stmt = $pdo->prepare("SELECT name FROM regions WHERE id = ?");
            $stmt->execute([$transferData['desired_region_id']]);
            $profile['desired_region_name'] = $stmt->fetchColumn() ?: 'Any Region';
        } else {
            $profile['desired_region_name'] = 'Any Region';
        }
        
        if ($transferData['desired_circuit_id']) {
            $stmt = $pdo->prepare("SELECT name FROM circuits WHERE id = ?");
            $stmt->execute([$transferData['desired_circuit_id']]);
            $profile['desired_circuit_name'] = $stmt->fetchColumn() ?: 'Any Circuit';
        } else {
            $profile['desired_circuit_name'] = 'Any Circuit';
        }
    }

    $stmt = $pdo->prepare("
        SELECT total_score, region_score, circuit_score, subject_score, grade_score, phase_score
        FROM match_scores
        WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
        LIMIT 1
    ");
    $stmt->execute([$currentUserId, $matchUserId, $matchUserId, $currentUserId]);
    $matchData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($matchData) {
        $profile['match_score'] = $matchData['total_score'];
        $profile['region_score'] = $matchData['region_score'];
        $profile['circuit_score'] = $matchData['circuit_score'];
        $profile['subject_score'] = $matchData['subject_score'];
        $profile['grade_score'] = $matchData['grade_score'];
        $profile['phase_score'] = $matchData['phase_score'];
    }
    
    $avatar = $profile['profile_picture_url'] ?? '';
    if (empty($avatar) || !file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($avatar, '/'))) {
        $gender = strtolower(trim($profile['gender'] ?? 'male'));
        $avatar = APP_URL . '/assets/images/avatars/' . ($gender === 'female' ? 'female.webp' : 'male.webp');
    } elseif (!str_starts_with($avatar, 'http')) {
        $avatar = APP_URL . '/' . ltrim($avatar, '/');
    }
    $profile['avatar'] = $avatar;
    
    $profile['full_name'] = $profile['name'];
    $profile['user_id'] = $profile['id'];
    $profile['plan'] = $profile['subscription_plan'];
    $profile['qualification'] = $profile['qualification_level'] ?? 'Not specified';
    $profile['experience_years'] = $profile['years_experience'] ?? 0;
    $profile['current_school'] = $profile['current_school_name'] ?? $profile['current_school'] ?? 'Not specified';
    $profile['current_circuit'] = $profile['current_circuit_name'] ?? 'Not specified';
    $profile['current_region'] = $profile['current_region_name'] ?? 'Not specified';
    $profile['desired_school'] = $profile['desired_school'] ?? 'Flexible';
    $profile['desired_circuit'] = $profile['desired_circuit_name'] ?? 'Any Circuit';
    $profile['desired_region'] = $profile['desired_region_name'] ?? 'Any Region';
    $profile['transfer_reason'] = $profile['reason'] ?? 'Not specified';
    
    echo json_encode([
        'success' => true,
        'data' => $profile,
        'can_message' => true,
        'can_make_offer' => PlanHelper::hasFeatureAccess($userPlan, 'escrow')
    ]);
    
} catch (PDOException $e) {
    error_log("Match profile API error for user $matchUserId: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error_code' => 'DATABASE_ERROR',
        'message' => 'Failed to load profile',
        'debug' => $e->getMessage(),
        'sql_state' => $e->getCode()
    ]);
}
