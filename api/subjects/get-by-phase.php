<?php
/**
 * API: Get Subjects by Teaching Phase
 * Returns subject list filtered by Namibian education phase
 * Updated to support auto-selection for Junior Primary
 * Added better error handling and debug information
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $phase = $_GET['phase'] ?? '';
    
    if (empty($phase)) {
        echo json_encode(['success' => false, 'message' => 'Phase parameter required']);
        exit;
    }
    
    // Convert from kebab-case or any format to "Title Case"
    $normalizedPhase = ucwords(str_replace(['-', '_'], ' ', strtolower($phase)));
    
    // Validate phase
    $validPhases = ['Junior Primary', 'Upper Primary', 'Junior Secondary', 'Senior Secondary'];
    if (!in_array($normalizedPhase, $validPhases)) {
        echo json_encode(['success' => false, 'message' => 'Invalid phase: ' . $phase]);
        exit;
    }
    
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'subject_catalog'");
    if (!$checkStmt->fetch()) {
        echo json_encode([
            'success' => false, 
            'message' => 'Subject catalog table not found. Please contact administrator.',
            'debug_info' => 'subject_catalog table does not exist'
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            id,
            subject_name,
            subject_type,
            display_order
        FROM subject_catalog
        WHERE phase = ?
        AND is_active = 1
        ORDER BY 
            CASE subject_type
                WHEN 'Compulsory' THEN 1
                WHEN 'Core' THEN 2
                WHEN 'Language' THEN 3
                WHEN 'Elective' THEN 4
                WHEN 'Practical' THEN 5
                ELSE 6
            END,
            display_order,
            subject_name
    ");
    $stmt->execute([$normalizedPhase]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($subjects)) {
        $countStmt = $pdo->query("SELECT COUNT(*) as cnt FROM subject_catalog WHERE is_active = 1");
        $totalSubjects = $countStmt->fetch()['cnt'];
        
        echo json_encode([
            'success' => false,
            'message' => "No subjects found for phase: $phase",
            'debug_info' => "Total subjects in catalog: $totalSubjects, Phase queried: $normalizedPhase",
            'subjects' => [],
            'subjects_count' => 0
        ]);
        exit;
    }
    
    $gradeRanges = [
        'Junior Primary' => ['R' => 'Reception (Grade R)', '1' => 'Grade 1', '2' => 'Grade 2', '3' => 'Grade 3'],
        'Upper Primary' => ['4' => 'Grade 4', '5' => 'Grade 5', '6' => 'Grade 6', '7' => 'Grade 7'],
        'Junior Secondary' => ['8' => 'Grade 8', '9' => 'Grade 9', '10' => 'Grade 10'],
        'Senior Secondary' => ['11' => 'Grade 11', '12' => 'Grade 12']
    ];
    
    // Special handling for Junior Primary
    $isJuniorPrimary = ($normalizedPhase === 'Junior Primary');
    
    // Group subjects by type
    $groupedSubjects = [];
    foreach ($subjects as $subject) {
        $type = $subject['subject_type'];
        if (!isset($groupedSubjects[$type])) {
            $groupedSubjects[$type] = [];
        }
        $groupedSubjects[$type][] = $subject;
    }
    
    echo json_encode([
        'success' => true,
        'phase' => $normalizedPhase, // Return normalized format
        'normalized_phase' => $normalizedPhase,
        'subjects' => $subjects,
        'subjects_count' => count($subjects),
        'grouped_subjects' => $groupedSubjects,
        'grades' => $gradeRanges[$normalizedPhase],
        'is_junior_primary' => $isJuniorPrimary,
        'special_rules' => $isJuniorPrimary ? [
            'auto_select_core_subjects' => true,
            'english_default' => true,
            'select_one_additional_language' => true,
            'auto_select_all_grades' => true,
            'grade_range' => ['R', '1', '2', '3']
        ] : null
    ]);
    
} catch (Exception $e) {
    error_log("Get subjects by phase error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server error occurred', 
        'error' => $e->getMessage(),
        'debug_trace' => $e->getTraceAsString()
    ]);
}
