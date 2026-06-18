<?php
/**
 * API: Get Phase-Subject Mapping for User
 * Returns subjects grouped by education phase based on intelligent assignment
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $userId = $_GET['user_id'] ?? null;
    
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT p.grades_taught, p.subjects_taught
        FROM profiles p
        WHERE p.user_id = ?
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$profile || empty($profile['grades_taught']) || empty($profile['subjects_taught'])) {
        echo json_encode(['success' => true, 'data' => [], 'message' => 'No grade or subject data found']);
        exit;
    }
    
    // Parse grades and subjects
    $grades = array_map('intval', array_filter(
        explode(',', $profile['grades_taught']),
        function($g) {
            $grade = intval(trim($g));
            return $grade >= 1 && $grade <= 12;
        }
    ));
    
    $subjects = array_map('trim', array_filter(explode(',', $profile['subjects_taught'])));
    
    if (empty($grades) || empty($subjects)) {
        echo json_encode(['success' => true, 'data' => [], 'message' => 'Invalid grade or subject data']);
        exit;
    }
    
    // Determine which phases the user teaches
    $userPhases = [];
    if (array_intersect($grades, [1, 2, 3])) {
        $userPhases[] = 'Junior Primary';
    }
    if (array_intersect($grades, [4, 5, 6, 7])) {
        $userPhases[] = 'Upper Primary';
    }
    if (array_intersect($grades, [8, 9])) {
        $userPhases[] = 'Junior Secondary';
    }
    if (array_intersect($grades, [10, 11, 12])) {
        $userPhases[] = 'Senior Secondary';
    }
    
    // Smart assignment: if user teaches only one phase, all subjects go there
    if (count($userPhases) === 1) {
        echo json_encode(['success' => true, 'data' => [$userPhases[0] => $subjects]]);
        exit;
    }
    
    // Multi-phase teaching: distribute subjects based on typical subject-phase associations
    $phaseSubjects = [];
    foreach ($userPhases as $phase) {
        $phaseSubjects[$phase] = [];
    }
    
    // Define typical subject-to-phase mappings for Namibia
    $primarySubjects = ['English', 'Mathematics', 'Life Skills', 'Physical Education', 'Creative Arts', 'Afrikaans', 'Oshindonga', 'Oshikwanyama', 'Otjiherero', 'Rukwangali', 'Silozi', 'Setswana', 'Damara/Nama', 'German'];
    $seniorSubjects = ['Accounting', 'Economics', 'Business Studies', 'Physical Science', 'Development Studies', 'Entrepreneurship'];
    
    foreach ($subjects as $subject) {
        $assigned = false;
        
        // Primary-specific subjects
        if (in_array($subject, $primarySubjects)) {
            if (in_array('Junior Primary', $userPhases)) {
                $phaseSubjects['Junior Primary'][] = $subject;
                $assigned = true;
            } elseif (in_array('Upper Primary', $userPhases)) {
                $phaseSubjects['Upper Primary'][] = $subject;
                $assigned = true;
            }
        }
        
        // Senior secondary-specific subjects
        if (!$assigned && in_array($subject, $seniorSubjects)) {
            if (in_array('Senior Secondary', $userPhases)) {
                $phaseSubjects['Senior Secondary'][] = $subject;
                $assigned = true;
            } elseif (in_array('Junior Secondary', $userPhases)) {
                $phaseSubjects['Junior Secondary'][] = $subject;
                $assigned = true;
            }
        }
        
        // General subjects (can be taught anywhere) - assign to the highest phase the user teaches
        if (!$assigned) {
            if (in_array('Senior Secondary', $userPhases)) {
                $phaseSubjects['Senior Secondary'][] = $subject;
            } elseif (in_array('Junior Secondary', $userPhases)) {
                $phaseSubjects['Junior Secondary'][] = $subject;
            } elseif (in_array('Upper Primary', $userPhases)) {
                $phaseSubjects['Upper Primary'][] = $subject;
            } elseif (in_array('Junior Primary', $userPhases)) {
                $phaseSubjects['Junior Primary'][] = $subject;
            }
        }
    }
    
    // Remove empty phases
    $phaseSubjects = array_filter($phaseSubjects, function($subjects) {
        return !empty($subjects);
    });
    
    echo json_encode([
        'success' => true,
        'data' => $phaseSubjects,
        'phases_count' => count($phaseSubjects),
        'total_subjects' => count($subjects)
    ]);
    
} catch (Exception $e) {
    error_log("[v0] Phase-subject mapping error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
