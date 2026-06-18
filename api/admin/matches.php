<?php
/**
 * Admin Matches API v2.9.0 - ENHANCED SEARCH & MULTI-REQUEST SUPPORT
 * 
 * Fixed:
 * - Enhanced search to include school, circuit, region names
 * - Fixed duplicate rows when users have multiple transfer requests
 * - Added request_count field for multi-request users
 * - Dynamic column detection with proper error reporting
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Fatal PHP Error: ' . $error['message'],
            'error_type' => 'FATAL_ERROR',
            'error_message' => $error['message'],
            'file' => basename($error['file']),
            'line' => $error['line'],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
});

$requiredFiles = [
    'config' => __DIR__ . '/../../config.php',
    'auth' => __DIR__ . '/../../includes/Auth.php',
    'avatar' => __DIR__ . '/../../includes/AvatarHelper.php'
];

foreach ($requiredFiles as $name => $file) {
    if (!file_exists($file)) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => "Missing Required File: {$name}",
            'error_type' => 'FILE_NOT_FOUND',
            'missing_file' => $name,
            'expected_path' => $file,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
}

require_once $requiredFiles['config'];
require_once $requiredFiles['auth'];
require_once $requiredFiles['avatar'];

set_time_limit(45);
ini_set('memory_limit', '512M');

function columnExists($pdo, $table, $column) {
    static $cache = [];
    $key = "{$table}.{$column}";
    
    if (!isset($cache[$key])) {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM information_schema.columns 
                WHERE table_schema = DATABASE() 
                AND table_name = ? 
                AND column_name = ?
            ");
            $stmt->execute([$table, $column]);
            $cache[$key] = $stmt->fetchColumn() > 0;
        } catch (Exception $e) {
            error_log("columnExists error for {$table}.{$column}: " . $e->getMessage());
            $cache[$key] = false;
        }
    }
    
    return $cache[$key];
}

function getTableColumns($pdo, $table) {
    static $cache = [];
    
    if (!isset($cache[$table])) {
        try {
            $stmt = $pdo->prepare("
                SELECT column_name 
                FROM information_schema.columns 
                WHERE table_schema = DATABASE() 
                AND table_name = ?
            ");
            $stmt->execute([$table]);
            $cache[$table] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            error_log("getTableColumns error for {$table}: " . $e->getMessage());
            $cache[$table] = [];
        }
    }
    
    return $cache[$table];
}

try {
    if (!isset($pdo)) {
        throw new Exception('Database connection ($pdo) not defined. Check config.php');
    }
    
    if (!($pdo instanceof PDO)) {
        throw new Exception('$pdo is not a valid PDO instance. Type: ' . gettype($pdo));
    }
    
    // Test connection
    $pdo->query("SELECT 1");
    
    // Set execution timeout
    try {
        $pdo->exec("SET SESSION MAX_EXECUTION_TIME=15000");
    } catch (Exception $e) {
        // Ignore - not all MySQL versions support this
    }

    $matchScoresCols = getTableColumns($pdo, 'match_scores');
    $profilesCols = getTableColumns($pdo, 'profiles');
    $usersCols = getTableColumns($pdo, 'users');
    $transferRequestsCols = getTableColumns($pdo, 'transfer_requests');
    
    // Validate we got columns back
    if (empty($matchScoresCols)) {
        throw new Exception('Could not read match_scores table structure. Table may not exist.');
    }
    if (empty($usersCols)) {
        throw new Exception('Could not read users table structure. Table may not exist.');
    }
    
    // Check for critical columns
    $hasIsMutualMatch = in_array('is_mutual_match', $matchScoresCols);
    $hasIsMutual = in_array('is_mutual', $matchScoresCols);
    $hasMatchStatus = in_array('match_status', $matchScoresCols);
    $hasLastCalculated = in_array('last_calculated', $matchScoresCols);
    $hasNotifiedAt = in_array('notified_at', $matchScoresCols);
    $hasRoleColumns = in_array('user_a_role', $matchScoresCols);
    $hasCreatedAt = in_array('created_at', $matchScoresCols);
    
    $hasPrimaryTeachingPhase = in_array('primary_teaching_phase', $profilesCols);
    $hasTeachingPhase = in_array('teaching_phase', $profilesCols);
    $hasSubjectsTaught = in_array('subjects_taught', $profilesCols);
    $hasGradesTaught = in_array('grades_taught', $profilesCols);
    
    $hasDesiredRegionId = in_array('desired_region_id', $transferRequestsCols);
    $hasDesiredCircuitId = in_array('desired_circuit_id', $transferRequestsCols);
    $hasDesiredSchoolId = in_array('desired_school_id', $transferRequestsCols);
    
    if (!Auth::check()) {
        http_response_code(401);
        echo json_encode([
            'success' => false, 
            'message' => 'Unauthorized - Please log in',
            'error_type' => 'AUTH_ERROR'
        ]);
        exit;
    }

    $currentUser = Auth::user();
    if (!$currentUser || !in_array($currentUser['role'] ?? '', ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode([
            'success' => false, 
            'message' => 'Forbidden - Admin access required',
            'error_type' => 'PERMISSION_ERROR'
        ]);
        exit;
    }

    // Parse request parameters
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(50, max(10, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $perPage;
    
    $search = trim($_GET['search'] ?? '');
    $userId = $_GET['user_id'] ?? '';
    $quality = $_GET['quality'] ?? '';
    $mutual = $_GET['mutual'] ?? '';
    $status = $_GET['status'] ?? '';
    $role = $_GET['role'] ?? '';
    
    $sortBy = $_GET['sort_by'] ?? 'created';
    $sortDir = strtoupper($_GET['sort_dir'] ?? 'DESC');
    
    if (!in_array($sortDir, ['ASC', 'DESC'])) {
        $sortDir = 'DESC';
    }
    
    // Build sort fields based on available columns
    $sortFields = [
        'score' => 'ms.total_score',
        'user_a' => 'ua.name',
        'user_b' => 'ub.name',
        'id' => 'ms.id'
    ];
    
    if ($hasLastCalculated) {
        $sortFields['created'] = 'ms.last_calculated';
    } elseif ($hasCreatedAt) {
        $sortFields['created'] = 'ms.created_at';
    } else {
        $sortFields['created'] = 'ms.id';
    }
    
    if ($hasIsMutualMatch) {
        $sortFields['mutual'] = 'ms.is_mutual_match';
    } elseif ($hasIsMutual) {
        $sortFields['mutual'] = 'ms.is_mutual';
    }
    
    if ($hasMatchStatus) {
        $sortFields['status'] = 'ms.match_status';
    }
    
    if (!isset($sortFields[$sortBy])) {
        $sortBy = 'created';
    }
    
    $orderByColumn = $sortFields[$sortBy];
    
    if ($sortBy === 'mutual' || $sortBy === 'status') {
        $orderByClause = "{$orderByColumn} {$sortDir}, ms.total_score DESC";
    } else {
        $orderByClause = "{$orderByColumn} {$sortDir}";
    }

    // Build WHERE clause
    $where = ['1=1'];
    $params = [];

    if (!empty($userId)) {
        $where[] = "(ms.user_a_id = ? OR ms.user_b_id = ?)";
        $params[] = $userId;
        $params[] = $userId;
    }

    // v2.9.0: Enhanced search - includes name, email, school, circuit, region
    if (!empty($search)) {
        $searchTerm = "%{$search}%";
        $where[] = "(
            ua.name LIKE ? OR ub.name LIKE ? 
            OR ua.email LIKE ? OR ub.email LIKE ?
            OR EXISTS (SELECT 1 FROM schools s WHERE s.id = ua.current_school_id AND s.name LIKE ?)
            OR EXISTS (SELECT 1 FROM schools s WHERE s.id = ub.current_school_id AND s.name LIKE ?)
            OR EXISTS (SELECT 1 FROM circuits c WHERE c.id = COALESCE(ua.current_circuit_id, (SELECT circuit_id FROM schools WHERE id = ua.current_school_id)) AND c.name LIKE ?)
            OR EXISTS (SELECT 1 FROM circuits c WHERE c.id = COALESCE(ub.current_circuit_id, (SELECT circuit_id FROM schools WHERE id = ub.current_school_id)) AND c.name LIKE ?)
            OR EXISTS (SELECT 1 FROM regions r WHERE r.id = ua.current_region_id AND r.name LIKE ?)
            OR EXISTS (SELECT 1 FROM regions r WHERE r.id = ub.current_region_id AND r.name LIKE ?)
        )";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    // v3.1.1: Quality filters for admin view (tiered thresholds)
    // Matches are stored from 65% to support all plan tiers
    if ($quality === 'perfect') {
        $where[] = "ms.total_score >= 95";
    } elseif ($quality === 'excellent') {
        $where[] = "ms.total_score >= 90 AND ms.total_score < 95";
    } elseif ($quality === 'very_good') {
        $where[] = "ms.total_score >= 85 AND ms.total_score < 90";
    } elseif ($quality === 'good') {
        $where[] = "ms.total_score >= 80 AND ms.total_score < 85";
    } elseif ($quality === 'fair') {
        $where[] = "ms.total_score >= 70 AND ms.total_score < 80";
    } elseif ($quality === 'potential') {
        $where[] = "ms.total_score >= 65 AND ms.total_score < 70";
    }
    // Note: Matches below 65% are not stored (v3.1.1 minimum threshold)

    if ($mutual === 'mutual') {
        if ($hasIsMutualMatch) {
            $where[] = "ms.is_mutual_match = 1";
        } elseif ($hasIsMutual) {
            $where[] = "ms.is_mutual = 1";
        }
    } elseif ($mutual === 'one-way') {
        if ($hasIsMutualMatch) {
            $where[] = "(ms.is_mutual_match = 0 OR ms.is_mutual_match IS NULL)";
        } elseif ($hasIsMutual) {
            $where[] = "(ms.is_mutual = 0 OR ms.is_mutual IS NULL)";
        }
    }

    if (!empty($status) && $hasMatchStatus) {
        $where[] = "ms.match_status = ?";
        $params[] = $status;
    }
    
    if (!empty($role)) {
        $roleUpper = strtoupper($role);
        if ($hasRoleColumns) {
            $where[] = "(ms.user_a_role = ? AND ms.user_b_role = ?)";
            $params[] = $roleUpper;
            $params[] = $roleUpper;
        } else {
            $where[] = "(UPPER(ua.role) = ? AND UPPER(ub.role) = ?)";
            $params[] = $roleUpper;
            $params[] = $roleUpper;
        }
    }

    $whereClause = implode(' AND ', $where);

    // Count query
    $countSql = "
        SELECT COUNT(*) 
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        WHERE {$whereClause}
    ";
    
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalMatches = (int)$countStmt->fetchColumn();
    $countStmt->closeCursor();

    // Check which score columns exist (new vs old schema)
    $hasLocationScore = in_array('location_score', $matchScoresCols);
    $hasPhaseScore = in_array('phase_score', $matchScoresCols);
    $hasRegionScore = in_array('region_score', $matchScoresCols);
    $hasCircuitScore = in_array('circuit_score', $matchScoresCols);
    
    $selectParts = [
        // Core match_scores fields
        "ms.id",
        "ms.user_a_id",
        "ms.user_b_id",
        // Use new schema columns (location_score, phase_score) with fallback to old schema (region_score, circuit_score)
        $hasLocationScore ? "ms.location_score" : ($hasRegionScore ? "ms.region_score as location_score" : "0 as location_score"),
        $hasPhaseScore ? "ms.phase_score" : ($hasCircuitScore ? "ms.circuit_score as phase_score" : "0 as phase_score"),
        "ms.subject_score",
        "ms.grade_score",
        "ms.total_score",
        
        // User A basic info
        "ua.name as user_a_name",
        "ua.email as user_a_email",
        "ua.phone as user_a_phone",
        "ua.gender as user_a_gender",
        "ua.role as user_a_role",
        "ua.profile_picture as user_a_picture",
        "ua.created_at as user_a_joined",
        "ua.current_school_id as user_a_school_id",
        "ua.current_circuit_id as user_a_circuit_id",
        "ua.current_region_id as user_a_region_id",
        
        // User B basic info
        "ub.name as user_b_name",
        "ub.email as user_b_email",
        "ub.phone as user_b_phone",
        "ub.gender as user_b_gender",
        "ub.role as user_b_role",
        "ub.profile_picture as user_b_picture",
        "ub.created_at as user_b_joined",
        "ub.current_school_id as user_b_school_id",
        "ub.current_circuit_id as user_b_circuit_id",
        "ub.current_region_id as user_b_region_id",
        
        // Location names from JOINs
        "sa.name as user_a_school",
        "ca.name as user_a_circuit",
        "ra.name as user_a_region",
        "sb.name as user_b_school",
        "cb.name as user_b_circuit",
        "rb.name as user_b_region",
        
        // v2.9.0: Count of active transfer requests per user (for multi-request users)
        "(SELECT COUNT(*) FROM transfer_requests WHERE user_id = ua.id AND status IN ('active', 'open', 'pending')) as user_a_request_count",
        "(SELECT COUNT(*) FROM transfer_requests WHERE user_id = ub.id AND status IN ('active', 'open', 'pending')) as user_b_request_count"
    ];
    
    // Add optional columns with fallbacks
    if ($hasIsMutualMatch) {
        $selectParts[] = "ms.is_mutual_match";
    } elseif ($hasIsMutual) {
        $selectParts[] = "ms.is_mutual as is_mutual_match";
    } else {
        $selectParts[] = "0 as is_mutual_match";
    }
    
    if ($hasMatchStatus) {
        $selectParts[] = "ms.match_status";
    } else {
        $selectParts[] = "'potential' as match_status";
    }
    
    if ($hasNotifiedAt) {
        $selectParts[] = "ms.notified_at";
    } else {
        $selectParts[] = "NULL as notified_at";
    }
    
    if ($hasLastCalculated) {
        $selectParts[] = "ms.last_calculated";
    } elseif ($hasCreatedAt) {
        $selectParts[] = "ms.created_at as last_calculated";
    } else {
        $selectParts[] = "NOW() as last_calculated";
    }
    
    // Profile columns
    if ($hasPrimaryTeachingPhase) {
        $selectParts[] = "pa.primary_teaching_phase as user_a_teaching_phase";
        $selectParts[] = "pb.primary_teaching_phase as user_b_teaching_phase";
    } elseif ($hasTeachingPhase) {
        $selectParts[] = "pa.teaching_phase as user_a_teaching_phase";
        $selectParts[] = "pb.teaching_phase as user_b_teaching_phase";
    } else {
        $selectParts[] = "NULL as user_a_teaching_phase";
        $selectParts[] = "NULL as user_b_teaching_phase";
    }
    
    if ($hasSubjectsTaught) {
        $selectParts[] = "pa.subjects_taught as user_a_subjects";
        $selectParts[] = "pb.subjects_taught as user_b_subjects";
    } else {
        $selectParts[] = "NULL as user_a_subjects";
        $selectParts[] = "NULL as user_b_subjects";
    }
    
    if ($hasGradesTaught) {
        $selectParts[] = "pa.grades_taught as user_a_grades";
        $selectParts[] = "pb.grades_taught as user_b_grades";
    } else {
        $selectParts[] = "NULL as user_a_grades";
        $selectParts[] = "NULL as user_b_grades";
    }
    
    // Desired location columns - only if they exist
    if ($hasDesiredRegionId) {
        $selectParts[] = "tra.desired_region_id as user_a_desired_region_id";
        $selectParts[] = "trb.desired_region_id as user_b_desired_region_id";
        $selectParts[] = "dra.name as user_a_desired_region";
        $selectParts[] = "drb.name as user_b_desired_region";
    } else {
        $selectParts[] = "NULL as user_a_desired_region_id";
        $selectParts[] = "NULL as user_b_desired_region_id";
        $selectParts[] = "NULL as user_a_desired_region";
        $selectParts[] = "NULL as user_b_desired_region";
    }
    
    if ($hasDesiredCircuitId) {
        $selectParts[] = "tra.desired_circuit_id as user_a_desired_circuit_id";
        $selectParts[] = "trb.desired_circuit_id as user_b_desired_circuit_id";
        $selectParts[] = "dca.name as user_a_desired_circuit";
        $selectParts[] = "dcb.name as user_b_desired_circuit";
    } else {
        $selectParts[] = "NULL as user_a_desired_circuit_id";
        $selectParts[] = "NULL as user_b_desired_circuit_id";
        $selectParts[] = "NULL as user_a_desired_circuit";
        $selectParts[] = "NULL as user_b_desired_circuit";
    }
    
    if ($hasDesiredSchoolId) {
        $selectParts[] = "tra.desired_school_id as user_a_desired_school_id";
        $selectParts[] = "trb.desired_school_id as user_b_desired_school_id";
        $selectParts[] = "dsa.name as user_a_desired_school";
        $selectParts[] = "dsb.name as user_b_desired_school";
    } else {
        $selectParts[] = "NULL as user_a_desired_school_id";
        $selectParts[] = "NULL as user_b_desired_school_id";
        $selectParts[] = "NULL as user_a_desired_school";
        $selectParts[] = "NULL as user_b_desired_school";
    }
    
    $selectClause = implode(",\n            ", $selectParts);

    // v2.9.0: Fixed duplicate rows by using DISTINCT subquery for transfer_requests
    // This prevents multiple rows when users have multiple transfer requests
    $joinClause = "
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        
        LEFT JOIN profiles pa ON ua.id = pa.user_id
        LEFT JOIN profiles pb ON ub.id = pb.user_id
        
        LEFT JOIN schools sa ON ua.current_school_id = sa.id
        LEFT JOIN circuits ca ON COALESCE(ua.current_circuit_id, sa.circuit_id) = ca.id
        LEFT JOIN regions ra ON COALESCE(ua.current_region_id, ca.region_id) = ra.id
        
        LEFT JOIN schools sb ON ub.current_school_id = sb.id
        LEFT JOIN circuits cb ON COALESCE(ub.current_circuit_id, sb.circuit_id) = cb.id
        LEFT JOIN regions rb ON COALESCE(ub.current_region_id, cb.region_id) = rb.id
        
        -- v2.9.0 FIX: Use correlated subquery with LIMIT 1 to get only ONE transfer request per user
        -- This prevents duplicate match rows when a user has multiple transfer requests
        LEFT JOIN transfer_requests tra ON tra.id = (
            SELECT id FROM transfer_requests 
            WHERE user_id = ua.id AND status IN ('active', 'open', 'pending')
            ORDER BY created_at DESC LIMIT 1
        )
        LEFT JOIN transfer_requests trb ON trb.id = (
            SELECT id FROM transfer_requests 
            WHERE user_id = ub.id AND status IN ('active', 'open', 'pending')
            ORDER BY created_at DESC LIMIT 1
        )
    ";
    
    // Add destination JOINs only if columns exist
    if ($hasDesiredRegionId) {
        $joinClause .= "
        LEFT JOIN regions dra ON tra.desired_region_id = dra.id
        LEFT JOIN regions drb ON trb.desired_region_id = drb.id";
    }
    
    if ($hasDesiredCircuitId) {
        $joinClause .= "
        LEFT JOIN circuits dca ON tra.desired_circuit_id = dca.id
        LEFT JOIN circuits dcb ON trb.desired_circuit_id = dcb.id";
    }
    
    if ($hasDesiredSchoolId) {
        $joinClause .= "
        LEFT JOIN schools dsa ON tra.desired_school_id = dsa.id
        LEFT JOIN schools dsb ON trb.desired_school_id = dsb.id";
    }

    // Build final query
    $sql = "
        SELECT 
            {$selectClause}
        {$joinClause}
        WHERE {$whereClause}
        ORDER BY {$orderByClause}
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $perPage;
    $params[] = $offset;
    
    $startTime = microtime(true);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $queryTime = round((microtime(true) - $startTime) * 1000, 2);
    $stmt->closeCursor();

    // Process results
    foreach ($matches as &$match) {
        $userAData = [
            'gender' => $match['user_a_gender'],
            'profile_picture' => $match['user_a_picture']
        ];
        
        $userBData = [
            'gender' => $match['user_b_gender'],
            'profile_picture' => $match['user_b_picture']
        ];
        
        $userAPhoto = AvatarHelper::getAvatarUrl($userAData);
        $userBPhoto = AvatarHelper::getAvatarUrl($userBData);
        
        // Parse subjects and grades
        $userASubjects = [];
        $userBSubjects = [];
        $userAGrades = [];
        $userBGrades = [];
        
        if (!empty($match['user_a_subjects'])) {
            $decoded = json_decode($match['user_a_subjects'], true);
            $userASubjects = $decoded ?: explode(',', $match['user_a_subjects']);
        }
        
        if (!empty($match['user_b_subjects'])) {
            $decoded = json_decode($match['user_b_subjects'], true);
            $userBSubjects = $decoded ?: explode(',', $match['user_b_subjects']);
        }
        
        if (!empty($match['user_a_grades'])) {
            $decoded = json_decode($match['user_a_grades'], true);
            $userAGrades = $decoded ?: explode(',', $match['user_a_grades']);
        }
        
        if (!empty($match['user_b_grades'])) {
            $decoded = json_decode($match['user_b_grades'], true);
            $userBGrades = $decoded ?: explode(',', $match['user_b_grades']);
        }
        
        $match['user_a'] = [
            'id' => $match['user_a_id'],
            'name' => $match['user_a_name'] ?: 'Unknown User',
            'email' => $match['user_a_email'],
            'phone' => $match['user_a_phone'] ?: 'Not provided',
            'gender' => $match['user_a_gender'],
            'role' => strtoupper($match['user_a_role'] ?: 'TEACHER'),
            'photo' => $userAPhoto,
            'joined' => $match['user_a_joined'],
            'school' => $match['user_a_school'] ?? 'N/A',
            'circuit' => $match['user_a_circuit'] ?? 'N/A',
            'region' => $match['user_a_region'] ?? 'N/A',
            'teaching_phase' => $match['user_a_teaching_phase'] ?? 'N/A',
            'subjects' => $userASubjects,
            'grades' => $userAGrades,
            'desired_region' => $match['user_a_desired_region'] ?? $match['user_a_region'] ?? 'N/A',
            'desired_circuit' => $match['user_a_desired_circuit'] ?? 'Any',
            'desired_school' => $match['user_a_desired_school'] ?? 'Any',
            'request_count' => (int)($match['user_a_request_count'] ?? 1) // v2.9.0: Multi-request support
        ];
        
        $match['user_b'] = [
            'id' => $match['user_b_id'],
            'name' => $match['user_b_name'] ?: 'Unknown User',
            'email' => $match['user_b_email'],
            'phone' => $match['user_b_phone'] ?: 'Not provided',
            'gender' => $match['user_b_gender'],
            'role' => strtoupper($match['user_b_role'] ?: 'TEACHER'),
            'photo' => $userBPhoto,
            'joined' => $match['user_b_joined'],
            'school' => $match['user_b_school'] ?? 'N/A',
            'circuit' => $match['user_b_circuit'] ?? 'N/A',
            'region' => $match['user_b_region'] ?? 'N/A',
            'teaching_phase' => $match['user_b_teaching_phase'] ?? 'N/A',
            'subjects' => $userBSubjects,
            'grades' => $userBGrades,
            'desired_region' => $match['user_b_desired_region'] ?? $match['user_b_region'] ?? 'N/A',
            'desired_circuit' => $match['user_b_desired_circuit'] ?? 'Any',
            'desired_school' => $match['user_b_desired_school'] ?? 'Any',
            'request_count' => (int)($match['user_b_request_count'] ?? 1) // v2.9.0: Multi-request support
        ];
        
        $match['scores'] = [
            'total' => (float)$match['total_score'],
            'location' => (int)($match['location_score'] ?? 0),
            'phase' => (int)($match['phase_score'] ?? 0),
            'subject' => (float)$match['subject_score'],
            'grade' => (int)$match['grade_score']
        ];
        
        $totalScore = (float)$match['total_score'];
        if ($totalScore >= 85) {
            $match['quality'] = 'Perfect Match';
            $match['quality_class'] = 'perfect';
        } elseif ($totalScore >= 70) {
            $match['quality'] = 'Excellent Match';
            $match['quality_class'] = 'excellent';
        } elseif ($totalScore >= 55) {
            $match['quality'] = 'Good Match';
            $match['quality_class'] = 'good';
        } else {
            $match['quality'] = 'Fair Match';
            $match['quality_class'] = 'fair';
        }
        
        $match['is_mutual'] = (bool)$match['is_mutual_match'];
        $match['status'] = $match['match_status'] ?? 'potential';
        
        // Remove raw columns
        unset(
            $match['user_a_name'], $match['user_a_email'], $match['user_a_phone'],
            $match['user_a_gender'], $match['user_a_picture'], $match['user_a_joined'],
            $match['user_a_school_id'], $match['user_a_circuit_id'], $match['user_a_region_id'],
            $match['user_a_school'], $match['user_a_circuit'], $match['user_a_region'],
            $match['user_a_teaching_phase'], $match['user_a_subjects'], $match['user_a_grades'],
            $match['user_a_desired_region'], $match['user_a_desired_circuit'], $match['user_a_desired_school'],
            $match['user_a_desired_region_id'], $match['user_a_desired_circuit_id'], $match['user_a_desired_school_id'],
            $match['user_b_name'], $match['user_b_email'], $match['user_b_phone'],
            $match['user_b_gender'], $match['user_b_picture'], $match['user_b_joined'],
            $match['user_b_school_id'], $match['user_b_circuit_id'], $match['user_b_region_id'],
            $match['user_b_school'], $match['user_b_circuit'], $match['user_b_region'],
            $match['user_b_teaching_phase'], $match['user_b_subjects'], $match['user_b_grades'],
            $match['user_b_desired_region'], $match['user_b_desired_circuit'], $match['user_b_desired_school'],
            $match['user_b_desired_region_id'], $match['user_b_desired_circuit_id'], $match['user_b_desired_school_id'],
            $match['location_score'], $match['phase_score'], $match['subject_score'], $match['grade_score'],
            $match['is_mutual_match'], $match['match_status'], $match['notified_at']
        );
    }
    unset($match);

    // Success response
    echo json_encode([
        'success' => true,
        'data' => $matches,
        'total' => $totalMatches,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($totalMatches / $perPage),
        'query_time_ms' => $queryTime,
        'sort_by' => $sortBy,
        'sort_dir' => $sortDir,
        'filters_applied' => [
            'role' => $role ?: 'all',
            'quality' => $quality ?: 'all',
            'mutual' => $mutual ?: 'all'
        ],
        'schema_info' => [
            'has_is_mutual_match' => $hasIsMutualMatch,
            'has_match_status' => $hasMatchStatus,
            'has_last_calculated' => $hasLastCalculated,
            'has_primary_teaching_phase' => $hasPrimaryTeachingPhase,
            'has_desired_region_id' => $hasDesiredRegionId,
            'has_desired_circuit_id' => $hasDesiredCircuitId,
            'has_desired_school_id' => $hasDesiredSchoolId,
            'has_location_score' => $hasLocationScore,
            'has_phase_score' => $hasPhaseScore,
            'using_unified_engine' => $hasLocationScore && $hasPhaseScore
        ]
    ]);

} catch (PDOException $e) {
    error_log("Admin matches API DB error: " . $e->getMessage());
    
    http_response_code(500);
    
    $errorDetails = [
        'success' => false,
        'message' => 'Database query failed: ' . $e->getMessage(),
        'error_type' => 'DATABASE_ERROR',
        'error_message' => $e->getMessage(),
        'sql_state' => $e->errorInfo[0] ?? 'Unknown',
        'driver_code' => $e->errorInfo[1] ?? 'Unknown',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Add helpful hints
    if (strpos($e->getMessage(), 'max_execution_time') !== false || 
        strpos($e->getMessage(), 'Query execution was interrupted') !== false) {
        $errorDetails['issue_type'] = 'QUERY_TIMEOUT';
        $errorDetails['solution'] = 'Query timeout - try reducing per_page or adding filters';
    } elseif (strpos($e->getMessage(), 'Column not found') !== false || 
              strpos($e->getMessage(), 'Unknown column') !== false) {
        $errorDetails['issue_type'] = 'MISSING_COLUMN';
        $errorDetails['solution'] = 'A required column is missing from the database';
    } elseif (strpos($e->getMessage(), "doesn't exist") !== false) {
        $errorDetails['issue_type'] = 'MISSING_TABLE';
        $errorDetails['solution'] = 'A required table does not exist';
    }
    
    echo json_encode($errorDetails);
    
} catch (Exception $e) {
    error_log("Admin matches API error: " . $e->getMessage());
    
    http_response_code(500);
    
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'error_type' => get_class($e),
        'error_message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
