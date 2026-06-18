<?php
/**
 * FIXED VERSION - Admin User Detail API
 * Addresses output buffering and header issues
 */

// Clear any output buffers that might have been started
while (ob_get_level()) {
    ob_end_clean();
}

// Start fresh output buffer
ob_start();

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Clear buffer and send JSON header
ob_end_clean();
header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $userId = $_GET['id'] ?? null;
    $include = $_GET['include'] ?? '';
    
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }
    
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
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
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
        
        // Include phase subject mapping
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
    
    echo json_encode(['success' => true, 'data' => $user]);
    
} catch (PDOException $e) {
    error_log("User detail API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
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
?>
