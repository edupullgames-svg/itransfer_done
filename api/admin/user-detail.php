<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
set_time_limit(30); // Max 30 seconds
ini_set('max_execution_time', 30);

$debugMode = isset($_GET['debug']) && $_GET['debug'] == '1';

if ($debugMode) {
    error_log('[v0] DEBUG MODE ENABLED for user-detail API');
}

/**
 * Admin User Detail API - Enterprise Level
 * Returns complete user data including profile, documents, payments, and transfers
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

error_log('[v0] Checkpoint: API user-detail.php called at ' . date('Y-m-d H:i:s'));

try {
    error_log('[v0] Checkpoint: Checking authentication...');
    
    if (!Auth::check()) {
        error_log('[v0] ERROR: User not authenticated (Auth::check() returned false)');
        http_response_code(403);
        echo json_encode([
            'success' => false, 
            'message' => 'Not authenticated. Please log in.',
            'debug_info' => $debugMode ? [
                'session_status' => session_status(),
                'session_id' => session_id(),
                'has_user_id' => isset($_SESSION['user_id'])
            ] : null
        ]);
        exit;
    }
    
    $currentUser = Auth::user();
    if (!$currentUser) {
        error_log('[v0] ERROR: Auth::user() returned null');
        http_response_code(403);
        echo json_encode([
            'success' => false, 
            'message' => 'Could not load user data. Session may have expired.',
            'debug_info' => $debugMode ? ['user_id' => $_SESSION['user_id'] ?? 'not set'] : null
        ]);
        exit;
    }
    
    if (!in_array($currentUser['role'], ['admin', 'super_admin', 'sales_admin'])) {
        error_log('[v0] ERROR: Unauthorized role: ' . $currentUser['role']);
        http_response_code(403);
        echo json_encode([
            'success' => false, 
            'message' => 'Unauthorized. Admin access required.',
            'debug_info' => $debugMode ? ['role' => $currentUser['role']] : null
        ]);
        exit;
    }
    
    error_log('[v0] Checkpoint: Authentication successful');
    
    $userId = $_GET['id'] ?? null;
    $include = $_GET['include'] ?? '';
    
    error_log('[v0] Checkpoint: User ID: ' . ($userId ?: 'MISSING'));
    error_log('[v0] Checkpoint: Include params: ' . $include);
    
    if (!$userId) {
        error_log('[v0] ERROR: User ID required but not provided');
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }
    
    error_log('[v0] Checkpoint: Executing main user query...');
    
    $stmt = $pdo->prepare("
        SELECT u.*, 
               p.bio, p.id_number, p.employer_code, p.qualification,
               p.subjects_taught, p.grades_taught, p.years_experience, p.teaching_phase,
               p.preferred_regions, p.current_school_id, p.current_circuit_id, p.current_region_id,
               s.name as current_school_name,
               c.name as current_circuit_name,
               r.name as current_region_name
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON COALESCE(p.current_school_id, u.current_school_id) = s.id
        LEFT JOIN circuits c ON COALESCE(p.current_circuit_id, u.current_circuit_id, s.circuit_id) = c.id
        LEFT JOIN regions r ON COALESCE(p.current_region_id, u.current_region_id, c.region_id) = r.id
        WHERE u.id = ?
    ");
    
    if (!$stmt) {
        error_log('[v0] ERROR: Failed to prepare statement: ' . print_r($pdo->errorInfo(), true));
        throw new Exception('Failed to prepare database query');
    }
    
    $executeResult = $stmt->execute([$userId]);
    
    if (!$executeResult) {
        error_log('[v0] ERROR: Failed to execute statement: ' . print_r($stmt->errorInfo(), true));
        throw new Exception('Failed to execute database query');
    }
    
    error_log('[v0] Checkpoint: Query executed successfully');
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        error_log('[v0] ERROR: User not found with ID: ' . $userId);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    error_log('[v0] Checkpoint: User record found: ' . $user['name'] . ' (' . $user['email'] . ')');
    
    $calculatedPhases = calculatePhasesFromGrades($user['grades_taught'] ?? '');
    
    // Include profile data
    if (strpos($include, 'profile') !== false) {
        $user['profile'] = [
            'bio' => $user['bio'] ?? '',
            'id_number' => $user['id_number'] ?? '',
            'employer_code' => $user['employer_code'] ?? '',
            'qualification' => $user['qualification'] ?? '',
            'subjects_taught' => $user['subjects_taught'] ?? '',
            'grades_taught' => $user['grades_taught'] ?? '',
            'years_experience' => $user['years_experience'] ?? 0,
            'teaching_phase' => $user['teaching_phase'] ?? '',
            'calculated_phases' => $calculatedPhases,
            'preferred_regions' => $user['preferred_regions'] ?? '',
            'current_school_name' => $user['current_school_name'] ?? '',
            'current_circuit_name' => $user['current_circuit_name'] ?? '',
            'current_region_name' => $user['current_region_name'] ?? ''
        ];
        
        $phaseSubjectMapping = getPhaseSubjectMapping($userId, $pdo);
        $user['profile']['phase_subject_mapping'] = $phaseSubjectMapping;
    }
    
    $user['calculated_phases'] = $calculatedPhases;

    if (strpos($include, 'documents') !== false) {
        $docStmt = $pdo->prepare("
            SELECT id, document_type, document_url as file_path, document_url as file_url,
                   document_name as original_name, 
                   is_verified as verification_status, verified_at, verified_by, created_at
            FROM user_documents 
            WHERE user_id = ? 
            ORDER BY created_at DESC
        ");
        $docStmt->execute([$userId]);
        $user['documents'] = $docStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if (strpos($include, 'payments') !== false) {
        $payStmt = $pdo->prepare("
            SELECT id, amount, payment_type, payment_method, status, 
                   proof_url, proof_filepath, transaction_reference,
                   sender_name, sender_bank, created_at, approved_at
            FROM payments 
            WHERE user_id = ? 
            ORDER BY created_at DESC
            LIMIT 20
        ");
        $payStmt->execute([$userId]);
        $user['payments'] = $payStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if (strpos($include, 'transfers') !== false) {
        $transferStmt = $pdo->prepare("
            SELECT tr.*, 
                   s.name as current_school_name,
                   c.name as current_circuit_name,
                   r.name as current_region_name,
                   ds.name as desired_school_name,
                   dc.name as desired_circuit_name,
                   dr.name as desired_region_name,
                   GROUP_CONCAT(DISTINCT reg.name SEPARATOR ', ') as preferred_regions
            FROM transfer_requests tr
            LEFT JOIN schools s ON tr.current_school_id = s.id
            LEFT JOIN circuits c ON tr.current_circuit_id = c.id
            LEFT JOIN regions r ON tr.current_region_id = r.id
            LEFT JOIN schools ds ON tr.desired_school_id = ds.id
            LEFT JOIN circuits dc ON tr.desired_circuit_id = dc.id
            LEFT JOIN regions dr ON tr.desired_region_id = dr.id
            LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
            LEFT JOIN regions reg ON trd.region_id = reg.id
            WHERE tr.user_id = ?
            GROUP BY tr.id
            ORDER BY tr.created_at DESC
            LIMIT 10
        ");
        $transferStmt->execute([$userId]);
        $transfers = $transferStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Enrich transfer data with calculated phases and profile data
        foreach ($transfers as &$transfer) {
            $transfer['calculated_phases'] = $calculatedPhases;
            $transfer['grades_taught'] = $user['grades_taught'] ?? '';
            $transfer['subjects_taught'] = $user['subjects_taught'] ?? '';
        }
        unset($transfer);
        
        // Ensure transfers is always an array, never null
        $user['transfers'] = $transfers ?: [];
        
        error_log('[v0] Checkpoint: Loaded ' . count($user['transfers']) . ' transfer requests for user ' . $userId);
    }
    
    $subStmt = $pdo->prepare("
        SELECT id, plan, status, start_date as starts_at, end_date as expires_at, created_at
        FROM subscriptions 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $subStmt->execute([$userId]);
    $user['subscription'] = $subStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $user]);
    
    error_log('[v0] Checkpoint: API response sent successfully at ' . date('Y-m-d H:i:s'));
    
} catch (PDOException $e) {
    error_log("[v0] PDO ERROR in user-detail API: " . $e->getMessage());
    error_log("[v0] Error file: " . $e->getFile() . " Line: " . $e->getLine());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
} catch (Exception $e) {
    error_log("[v0] ERROR in user-detail API: " . $e->getMessage());
    error_log("[v0] Error file: " . $e->getFile() . " Line: " . $e->getLine());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}

function calculatePhasesFromGrades($gradesString) {
    if (empty($gradesString)) {
        return [];
    }
    
    $grades = array_map('intval', array_filter(
        explode(',', $gradesString),
        function($g) {
            $grade = intval(trim($g));
            return $grade >= 1 && $grade <= 12;
        }
    ));
    
    if (empty($grades)) {
        return [];
    }
    
    $phases = [];
    
    if (array_intersect($grades, [1, 2, 3])) {
        $phases[] = "Junior Primary";
    }
    
    if (array_intersect($grades, [4, 5, 6, 7])) {
        $phases[] = "Upper Primary";
    }
    
    if (array_intersect($grades, [8, 9])) {
        $phases[] = "Junior Secondary";
    }
    
    if (array_intersect($grades, [10, 11, 12])) {
        $phases[] = "Senior Secondary";
    }
    
    return $phases;
}

function getPhaseSubjectMapping($userId, $pdo) {
    $stmt = $pdo->prepare("
        SELECT p.grades_taught, p.subjects_taught
        FROM profiles p
        WHERE p.user_id = ?
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$profile || empty($profile['grades_taught']) || empty($profile['subjects_taught'])) {
        return [];
    }
    
    $gradesRaw = array_map('trim', explode(',', $profile['grades_taught']));
    $grades = array_map('intval', array_filter($gradesRaw, function($g) {
        $grade = intval(trim($g));
        return $grade >= 1 && $grade <= 12;
    }));
    
    $subjects = array_map('trim', array_filter(explode(',', $profile['subjects_taught'])));
    
    if (empty($grades) || empty($subjects)) {
        return [];
    }
    
    $phaseData = [];
    
    $jpGrades = array_values(array_intersect($grades, [1, 2, 3]));
    if (!empty($jpGrades)) {
        $phaseData['Junior Primary'] = ['grades' => $jpGrades, 'subjects' => []];
    }
    
    $upGrades = array_values(array_intersect($grades, [4, 5, 6, 7]));
    if (!empty($upGrades)) {
        $phaseData['Upper Primary'] = ['grades' => $upGrades, 'subjects' => []];
    }
    
    $jsGrades = array_values(array_intersect($grades, [8, 9]));
    if (!empty($jsGrades)) {
        $phaseData['Junior Secondary'] = ['grades' => $jsGrades, 'subjects' => []];
    }
    
    $ssGrades = array_values(array_intersect($grades, [10, 11, 12]));
    if (!empty($ssGrades)) {
        $phaseData['Senior Secondary'] = ['grades' => $ssGrades, 'subjects' => []];
    }
    
    $primarySubjects = ['English', 'Mathematics', 'Life Skills', 'Physical Education', 'Creative Arts', 'Afrikaans', 'Oshindonga', 'Oshikwanyama', 'Otjiherero', 'Rukwangali', 'Silozi', 'Setswana', 'Damara/Nama', 'German'];
    $seniorSubjects = ['Accounting', 'Economics', 'Business Studies', 'Physical Science', 'Development Studies', 'Entrepreneurship', 'Geography', 'History', 'Biology'];
    
    foreach ($subjects as $subject) {
        $assigned = false;
        
        if (in_array($subject, $primarySubjects)) {
            if (isset($phaseData['Upper Primary'])) {
                $phaseData['Upper Primary']['subjects'][] = $subject;
                $assigned = true;
            } elseif (isset($phaseData['Junior Primary'])) {
                $phaseData['Junior Primary']['subjects'][] = $subject;
                $assigned = true;
            }
        }
        
        if (!$assigned && in_array($subject, $seniorSubjects)) {
            if (isset($phaseData['Senior Secondary'])) {
                $phaseData['Senior Secondary']['subjects'][] = $subject;
                $assigned = true;
            } elseif (isset($phaseData['Junior Secondary'])) {
                $phaseData['Junior Secondary']['subjects'][] = $subject;
                $assigned = true;
            }
        }
        
        if (!$assigned) {
            if (isset($phaseData['Senior Secondary'])) {
                $phaseData['Senior Secondary']['subjects'][] = $subject;
            } elseif (isset($phaseData['Junior Secondary'])) {
                $phaseData['Junior Secondary']['subjects'][] = $subject;
            } elseif (isset($phaseData['Upper Primary'])) {
                $phaseData['Upper Primary']['subjects'][] = $subject;
            } elseif (isset($phaseData['Junior Primary'])) {
                $phaseData['Junior Primary']['subjects'][] = $subject;
            }
        }
    }
    
    return $phaseData;
}
