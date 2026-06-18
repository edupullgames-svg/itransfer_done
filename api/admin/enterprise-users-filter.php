<?php
/**
 * Enterprise Admin Users Filter API v3.0.0
 * 
 * Supports ALL enterprise filter parameters:
 * - search: Name, email, phone
 * - role: All roles / specific role
 * - status: active / inactive / suspended
 * - approval: approved / pending / rejected
 * - transfer_status: has_active / no_active / completed
 * - region: Single region ID or name
 * - regions[]: Multiple region IDs
 * - phase: Single phase name
 * - phases[]: Multiple phase names
 * - grade: Single grade
 * - grades[]: Multiple grades
 * - subject: Single subject name
 * - subjects[]: Multiple subject names
 * - school: School name search
 * - date_from: Registration start date (YYYY-MM-DD)
 * - date_to: Registration end date (YYYY-MM-DD)
 * - page: Page number (default 1)
 * - limit: Items per page (default 25, max 100)
 * 
 * Returns: JSON with users array, total count, pagination info
 */

// CRITICAL: Suppress ALL output until we're ready
ob_start();

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Access-Control-Allow-Origin: *');

function sendJsonResponse($data, $httpCode = 200) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Shutdown handler for fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        sendJsonResponse([
            'success' => false,
            'message' => 'A fatal PHP error occurred: ' . $error['message'],
            'file' => basename($error['file']),
            'line' => $error['line']
        ], 500);
    }
});

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
} catch (Exception $e) {
    sendJsonResponse(['success' => false, 'message' => 'Failed to load dependencies: ' . $e->getMessage()], 500);
}

// Clear buffer and set headers again
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');

// Auth check
if (!Auth::check()) {
    sendJsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'sales_admin', 'super_admin'])) {
    sendJsonResponse(['success' => false, 'message' => 'Admin access required'], 403);
}

try {
    global $pdo;
    
    // Parse all filter parameters
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));
    $offset = ($page - 1) * $limit;
    
    // Basic filters
    $search = trim($_GET['search'] ?? '');
    $roleFilter = $_GET['role'] ?? '';
    $statusFilter = $_GET['status'] ?? '';
    $approvalFilter = $_GET['approval'] ?? '';
    $transferFilter = $_GET['transfer_status'] ?? '';
    
    // Location filters
    $regionFilter = $_GET['region'] ?? '';
    $regionFilters = !empty($_GET['regions']) ? (is_array($_GET['regions']) ? $_GET['regions'] : explode(',', $_GET['regions'])) : [];
    
    // Educational filters
    $phaseFilter = $_GET['phase'] ?? '';
    $phaseFilters = !empty($_GET['phases']) ? (is_array($_GET['phases']) ? $_GET['phases'] : explode(',', $_GET['phases'])) : [];
    
    $gradeFilter = $_GET['grade'] ?? '';
    $gradeFilters = !empty($_GET['grades']) ? (is_array($_GET['grades']) ? $_GET['grades'] : explode(',', $_GET['grades'])) : [];
    
    $subjectFilter = $_GET['subject'] ?? '';
    $subjectFilters = !empty($_GET['subjects']) ? (is_array($_GET['subjects']) ? $_GET['subjects'] : explode(',', $_GET['subjects'])) : [];
    
    // Other filters
    $schoolFilter = $_GET['school'] ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';
    
    // Build WHERE clause
    $whereConditions = ["u.role NOT IN ('admin', 'super_admin')"];
    $params = [];
    
    // Search filter
    if (!empty($search)) {
        $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    // Role filter
    if (!empty($roleFilter)) {
        $whereConditions[] = "u.role = ?";
        $params[] = $roleFilter;
    }
    
    // Status filter
    if (!empty($statusFilter)) {
        $whereConditions[] = "u.status = ?";
        $params[] = $statusFilter;
    }
    
    // Approval filter
    if (!empty($approvalFilter)) {
        $whereConditions[] = "u.approval_status = ?";
        $params[] = $approvalFilter;
    }
    
    // Transfer status filter
    if (!empty($transferFilter)) {
        if ($transferFilter === 'has_active') {
            $whereConditions[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active')";
        } elseif ($transferFilter === 'no_active') {
            $whereConditions[] = "NOT EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active')";
        } elseif ($transferFilter === 'completed') {
            $whereConditions[] = "EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'completed')";
        }
    }
    
    // Region filter(s)
    $allRegions = !empty($regionFilters) ? $regionFilters : (!empty($regionFilter) ? [$regionFilter] : []);
    if (!empty($allRegions)) {
        $regionConditions = [];
        foreach ($allRegions as $region) {
            $region = trim($region);
            if (empty($region)) continue;
            
            if (is_numeric($region)) {
                $regionConditions[] = "(
                    EXISTS (SELECT 1 FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active' AND (tr.current_region_id = ? OR tr.desired_region_id = ?))
                )";
                $params[] = $region;
                $params[] = $region;
            } else {
                $regionConditions[] = "(
                    EXISTS (SELECT 1 FROM transfer_requests tr 
                            JOIN regions r ON tr.current_region_id = r.id OR tr.desired_region_id = r.id
                            WHERE tr.user_id = u.id AND tr.status = 'active' AND r.name LIKE ?)
                )";
                $params[] = '%' . $region . '%';
            }
        }
        if (!empty($regionConditions)) {
            $whereConditions[] = "(" . implode(' OR ', $regionConditions) . ")";
        }
    }
    
    // Phase filter(s)
    $allPhases = !empty($phaseFilters) ? $phaseFilters : (!empty($phaseFilter) ? [$phaseFilter] : []);
    if (!empty($allPhases)) {
        $phaseConditions = [];
        foreach ($allPhases as $phase) {
            $phase = trim($phase);
            if (empty($phase)) continue;
            
            $phaseConditions[] = "(
                EXISTS (SELECT 1 FROM user_phase_assignments upa WHERE upa.user_id = u.id AND upa.phase = ?)
                OR EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND (p.primary_teaching_phase = ? OR p.teaching_phases LIKE ?))
            )";
            $params[] = $phase;
            $params[] = $phase;
            $params[] = '%"' . $phase . '"%';
        }
        if (!empty($phaseConditions)) {
            $whereConditions[] = "(" . implode(' OR ', $phaseConditions) . ")";
        }
    }
    
    // Grade filter(s)
    $allGrades = !empty($gradeFilters) ? $gradeFilters : (!empty($gradeFilter) ? [$gradeFilter] : []);
    if (!empty($allGrades)) {
        $gradeConditions = [];
        foreach ($allGrades as $grade) {
            $grade = trim($grade);
            if (empty($grade)) continue;
            
            $gradeNum = preg_replace('/\D/', '', $grade);
            $gradeConditions[] = "(
                EXISTS (SELECT 1 FROM user_grades ug WHERE ug.user_id = u.id AND (ug.grade_level = ? OR ug.grade_level = ?))
                OR EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND (p.grades_taught LIKE ? OR p.teaching_grades LIKE ?))
            )";
            $params[] = $grade;
            $params[] = $gradeNum;
            $params[] = '%' . $grade . '%';
            $params[] = '%"' . $grade . '"%';
        }
        if (!empty($gradeConditions)) {
            $whereConditions[] = "(" . implode(' OR ', $gradeConditions) . ")";
        }
    }
    
    // Subject filter(s)
    $allSubjects = !empty($subjectFilters) ? $subjectFilters : (!empty($subjectFilter) ? [$subjectFilter] : []);
    if (!empty($allSubjects)) {
        $subjectConditions = [];
        foreach ($allSubjects as $subject) {
            $subject = trim($subject);
            if (empty($subject)) continue;
            
            $subjectConditions[] = "(
                EXISTS (SELECT 1 FROM user_subjects us JOIN subjects s ON us.subject_id = s.id WHERE us.user_id = u.id AND s.name LIKE ?)
                OR EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.subjects_taught LIKE ?)
            )";
            $params[] = '%' . $subject . '%';
            $params[] = '%' . $subject . '%';
        }
        if (!empty($subjectConditions)) {
            $whereConditions[] = "(" . implode(' OR ', $subjectConditions) . ")";
        }
    }
    
    // School filter
    if (!empty($schoolFilter)) {
        $whereConditions[] = "(
            EXISTS (SELECT 1 FROM profiles p WHERE p.user_id = u.id AND p.current_school LIKE ?)
        )";
        $params[] = '%' . $schoolFilter . '%';
    }
    
    // Date range filter
    if (!empty($dateFrom)) {
        $whereConditions[] = "DATE(u.created_at) >= ?";
        $params[] = $dateFrom;
    }
    if (!empty($dateTo)) {
        $whereConditions[] = "DATE(u.created_at) <= ?";
        $params[] = $dateTo;
    }
    
    $whereSQL = implode(' AND ', $whereConditions);
    
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(DISTINCT u.id) as cnt FROM users u WHERE $whereSQL");
    $countStmt->execute($params);
    $totalUsers = (int)($countStmt->fetch()['cnt'] ?? 0);
    $totalPages = ceil($totalUsers / $limit);
    
    // Get users with additional data
    $stmt = $pdo->prepare("
        SELECT 
            u.id, 
            u.name, 
            u.email, 
            u.phone, 
            u.role, 
            u.status, 
            u.approval_status, 
            u.selected_package,
            u.created_at, 
            u.last_login,
            (SELECT COUNT(*) FROM transfer_requests tr WHERE tr.user_id = u.id AND tr.status = 'active') as active_transfers_count,
            (SELECT p.current_school FROM profiles p WHERE p.user_id = u.id LIMIT 1) as current_school,
            (SELECT p.primary_teaching_phase FROM profiles p WHERE p.user_id = u.id LIMIT 1) as primary_phase,
            (SELECT GROUP_CONCAT(DISTINCT r.name) 
             FROM transfer_requests tr 
             JOIN regions r ON tr.current_region_id = r.id 
             WHERE tr.user_id = u.id AND tr.status = 'active') as current_regions,
            (SELECT GROUP_CONCAT(DISTINCT r.name) 
             FROM transfer_requests tr 
             JOIN regions r ON tr.desired_region_id = r.id 
             WHERE tr.user_id = u.id AND tr.status = 'active') as desired_regions
        FROM users u
        WHERE $whereSQL 
        ORDER BY u.created_at DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format response
    foreach ($users as &$user) {
        $user['role_formatted'] = ucwords(str_replace('_', ' ', $user['role']));
        $user['status_formatted'] = ucfirst($user['status']);
        $user['approval_formatted'] = ucfirst($user['approval_status']);
        $user['has_active_transfer'] = (int)$user['active_transfers_count'] > 0;
        $user['registered_date'] = date('M j, Y', strtotime($user['created_at']));
        $user['last_login_formatted'] = $user['last_login'] ? date('M j, Y H:i', strtotime($user['last_login'])) : 'Never';
    }
    
    sendJsonResponse([
        'success' => true,
        'data' => $users,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $totalUsers,
            'total_pages' => $totalPages,
            'has_more' => $page < $totalPages
        ],
        'filters_applied' => [
            'search' => $search ?: null,
            'role' => $roleFilter ?: null,
            'status' => $statusFilter ?: null,
            'approval' => $approvalFilter ?: null,
            'transfer_status' => $transferFilter ?: null,
            'regions' => !empty($allRegions) ? $allRegions : null,
            'phases' => !empty($allPhases) ? $allPhases : null,
            'grades' => !empty($allGrades) ? $allGrades : null,
            'subjects' => !empty($allSubjects) ? $allSubjects : null,
            'school' => $schoolFilter ?: null,
            'date_from' => $dateFrom ?: null,
            'date_to' => $dateTo ?: null
        ],
        'query_time' => microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']
    ]);
    
} catch (PDOException $e) {
    error_log("Enterprise filter API DB error: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'sql_state' => $e->errorInfo[0] ?? 'Unknown'
    ], 500);
} catch (Exception $e) {
    error_log("Enterprise filter API error: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ], 500);
}
