<?php
/**
 * Transfer Feed API - OPTIMIZED WITHOUT SESSION LOCKING
 * Returns transfer requests with complete information for premium card display
 */

set_time_limit(15);
ini_set('max_execution_time', '15');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

ob_start();

define('NO_SESSION', true);

require_once __DIR__ . '/../../config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (ob_get_level()) {
    ob_end_clean();
}

try {
    $currentUserId = 0;
    $userPlan = 'free';
    
    if (isset($_COOKIE['PHPSESSID'])) {
        $sessionId = $_COOKIE['PHPSESSID'];
        $sessionFile = session_save_path() . '/sess_' . $sessionId;
        
        if (file_exists($sessionFile)) {
            $sessionData = file_get_contents($sessionFile);
            if (preg_match('/user_id\|i:(\d+)/', $sessionData, $matches)) {
                $currentUserId = (int)$matches[1];
            }
        }
    }
    
    if ($currentUserId > 0) {
        $stmt = $pdo->prepare("SELECT subscription_plan FROM users WHERE id = ?");
        $stmt->execute([$currentUserId]);
        $user = $stmt->fetch();
        if ($user) {
            $userPlan = $user['subscription_plan'] ?? 'free';
        }
    }

    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 20;
    $offset = ($page - 1) * $limit;
    
    $excludeUserId = $currentUserId;

    $whereConditions = ["tr.status IN ('active', 'open', 'pending')"];
    $params = [];
    
    if ($excludeUserId > 0) {
        $whereConditions[] = "tr.user_id != :exclude_user";
        $params[':exclude_user'] = $excludeUserId;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    $sql = "
        SELECT 
            tr.id,
            tr.user_id,
            tr.notes,
            tr.urgency,
            tr.transfer_type,
            tr.reason,
            tr.created_at,
            tr.status,
            tr.is_featured,
            tr.subjects,
            tr.grades,
            tr.teaching_phases,
            tr.current_school,
            tr.current_circuit,
            tr.current_region,
            tr.desired_school,
            tr.desired_circuit,
            tr.desired_region,
            tr.view_count,
            tr.interest_count,
            tr.last_viewed_at,
            
            u.name as user_name,
            u.gender,
            u.role as user_role,
            u.subscription_plan,
            u.profile_picture_url
            
        FROM transfer_requests tr
        INNER JOIN users u ON tr.user_id = u.id
        
        WHERE $whereClause
        ORDER BY tr.is_featured DESC, tr.created_at DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $countSql = "SELECT COUNT(*) FROM transfer_requests tr WHERE $whereClause";
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $countStmt->execute();
    $totalCount = (int)$countStmt->fetchColumn();

    foreach ($requests as &$req) {
        $avatar = $req['profile_picture_url'] ?? '';
        if (empty($avatar)) {
            $gender = strtolower(trim($req['gender'] ?? 'male'));
            $avatar = APP_URL . '/assets/images/avatars/' . ($gender === 'female' ? 'female.webp' : 'male.webp');
        } elseif (!str_starts_with($avatar, 'http')) {
            $avatar = APP_URL . '/' . ltrim($avatar, '/');
        }
        $req['user_avatar'] = $avatar;
        unset($req['profile_picture_url']);
        
        $subjects = $req['subjects'] ?? '';
        $req['subjects'] = !empty($subjects) ? $subjects : 'Not specified';
        
        $grades = $req['grades'] ?? '';
        $req['grades'] = !empty($grades) ? $grades : 'Not specified';
        
        $calculatedPhases = [];
        $phaseGrades = [];
        $phaseSubjects = [];
        
        if (!empty($req['teaching_phases'])) {
            $teachingPhases = json_decode($req['teaching_phases'], true);
            if (is_array($teachingPhases)) {
                $phaseMap = [
                    'junior-primary' => 'Junior Primary',
                    'upper-primary' => 'Upper Primary',
                    'junior-secondary' => 'Junior Secondary',
                    'senior-secondary' => 'Senior Secondary'
                ];
                
                foreach ($teachingPhases as $phaseKey => $phaseData) {
                    if (!empty($phaseData['grades']) && !empty($phaseData['subjects'])) {
                        $phaseName = $phaseMap[$phaseKey] ?? ucwords(str_replace('-', ' ', $phaseKey));
                        $calculatedPhases[] = $phaseName;
                        $phaseGrades[$phaseName] = $phaseData['grades'];
                        $phaseSubjects[$phaseName] = $phaseData['subjects'];
                    }
                }
            }
        }
        
        $req['calculated_phases'] = $calculatedPhases;
        $req['phase_grades'] = $phaseGrades;
        $req['phase_subjects'] = $phaseSubjects;
        
        $role = strtolower(trim($req['user_role'] ?? 'teacher'));
        $roleMap = ['teacher' => 'Teacher', 'hod' => 'HOD', 'principal' => 'Principal', 'secretary' => 'Secretary'];
        $req['user_role'] = $roleMap[$role] ?? ucfirst($role);
        
        $req['desired_regions'] = $req['desired_region'] ?? 'Open to offers';
        $req['urgency'] = $req['urgency'] ?? 'normal';
        $req['transfer_type'] = $req['transfer_type'] ?? 'either';
        $req['reason'] = $req['reason'] ?? $req['notes'] ?? '';
        
        $transferTypeMap = ['mutual' => 'Mutual Exchange', 'one_way' => 'One-way', 'either' => 'Either'];
        $urgencyMap = ['normal' => 'Normal', 'urgent' => 'Urgent', 'flexible' => 'Flexible'];
        
        $req['transfer_type_display'] = $transferTypeMap[$req['transfer_type']] ?? 'Either';
        $req['urgency_display'] = $urgencyMap[$req['urgency']] ?? 'Normal';
        
        $req['current_school'] = $req['current_school'] ?? 'Not specified';
        $req['current_circuit'] = $req['current_circuit'] ?? 'Not specified';
        $req['current_region'] = $req['current_region'] ?? 'Not specified';
        $req['desired_school'] = $req['desired_school'] ?? 'Flexible';
        $req['desired_circuit'] = $req['desired_circuit'] ?? 'Any Circuit';
        
        $req['view_count'] = (int)($req['view_count'] ?? 0);
        $req['interest_count'] = (int)($req['interest_count'] ?? 0);
        
        $daysSinceCreated = max(1, (time() - strtotime($req['created_at'])) / 86400);
        $viewVelocity = $req['view_count'] / $daysSinceCreated;
        
        if ($viewVelocity > 10) {
            $req['demand_level'] = 'high';
        } elseif ($viewVelocity > 3) {
            $req['demand_level'] = 'medium';
        } else {
            $req['demand_level'] = 'low';
        }
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $response = [
        'success' => true,
        'message' => 'Feed loaded successfully',
        'data' => $requests,
        'plan' => $userPlan,
        'hasMore' => $totalCount > ($offset + count($requests)),
        'has_more' => $totalCount > ($offset + count($requests)),
        'totalAvailable' => $totalCount,
        'page' => $page,
        'count' => count($requests)
    ];
    
    echo json_encode($response);
    exit;
    
} catch (PDOException $e) {
    while (ob_get_level() > 0) ob_end_clean();
    error_log("SQL Error in feed.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => defined('APP_ENV') && APP_ENV === 'development' ? $e->getMessage() : 'Contact administrator'
    ]);
    exit;
    
} catch (Exception $e) {
    while (ob_get_level() > 0) ob_end_clean();
    error_log("Error in feed.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred',
        'error' => $e->getMessage()
    ]);
    exit;
}
