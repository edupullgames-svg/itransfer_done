<?php
/**
 * Verify Match Data API
 * Checks data population status for match calculation
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !Auth::isAdminLevel()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

try {
    global $pdo;
    
    $issues = [];
    $recommendations = [];
    
    // Check user_grades table
    $userGradesCount = 0;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM user_grades");
        $userGradesCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    } catch (Exception $e) {
        $issues[] = "user_grades table does not exist or is inaccessible";
        $recommendations[] = "Run database migration to create user_grades table";
    }
    
    // Check user_subjects table
    $userSubjectsCount = 0;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM user_subjects");
        $userSubjectsCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    } catch (Exception $e) {
        $issues[] = "user_subjects table does not exist or is inaccessible";
        $recommendations[] = "Run database migration to create user_subjects table";
    }
    
    // Check match_scores table
    $matchScoresCount = 0;
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores");
        $matchScoresCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    } catch (Exception $e) {
        $issues[] = "match_scores table does not exist or is inaccessible";
        $recommendations[] = "Run database migration to create match_scores table";
    }
    
    // Check active teachers count
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'teacher' AND status = 'active' AND approval_status = 'approved'");
    $activeTeachers = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    // Check teachers with active transfer requests
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT u.id) as cnt 
        FROM users u 
        INNER JOIN transfer_requests tr ON u.id = tr.user_id 
        WHERE u.role = 'teacher' 
          AND u.status = 'active' 
          AND u.approval_status = 'approved'
          AND tr.status = 'active'
    ");
    $teachersWithRequests = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    // Check teachers with grades
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT ug.user_id) as cnt 
        FROM user_grades ug
        INNER JOIN users u ON ug.user_id = u.id
        WHERE u.role = 'teacher' AND u.status = 'active'
    ");
    $teachersWithGrades = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    // Check teachers with subjects
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT us.user_id) as cnt 
        FROM user_subjects us
        INNER JOIN users u ON us.user_id = u.id
        WHERE u.role = 'teacher' AND u.status = 'active'
    ");
    $teachersWithSubjects = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    
    // Data quality checks
    if ($userGradesCount === 0) {
        $issues[] = "No grade data found in user_grades table";
        $recommendations[] = "Populate user grade data for accurate matching";
    }
    
    if ($userSubjectsCount === 0) {
        $issues[] = "No subject data found in user_subjects table";
        $recommendations[] = "Populate user subject data for accurate matching";
    }
    
    if ($teachersWithRequests < 2) {
        $issues[] = "Less than 2 teachers have active transfer requests";
        $recommendations[] = "Need at least 2 teachers with active transfer requests to calculate matches";
    }
    
    if ($activeTeachers > 0 && $teachersWithGrades / $activeTeachers < 0.5) {
        $issues[] = "Less than 50% of active teachers have grade data";
        $recommendations[] = "Ensure teachers complete their profile with grade information";
    }
    
    if ($activeTeachers > 0 && $teachersWithSubjects / $activeTeachers < 0.5) {
        $issues[] = "Less than 50% of active teachers have subject data";
        $recommendations[] = "Ensure teachers complete their profile with subject information";
    }
    
    // Determine overall status
    $hasIssues = count($issues) > 0;
    
    echo json_encode([
        'success' => !$hasIssues,
        'message' => $hasIssues ? 'Data verification found issues' : 'All verification checks passed',
        'data' => [
            'user_grades_count' => $userGradesCount,
            'user_subjects_count' => $userSubjectsCount,
            'match_scores_count' => $matchScoresCount,
            'active_teachers' => $activeTeachers,
            'teachers_with_requests' => $teachersWithRequests,
            'teachers_with_grades' => $teachersWithGrades,
            'teachers_with_subjects' => $teachersWithSubjects,
            'grade_coverage' => $activeTeachers > 0 ? round(($teachersWithGrades / $activeTeachers) * 100, 1) : 0,
            'subject_coverage' => $activeTeachers > 0 ? round(($teachersWithSubjects / $activeTeachers) * 100, 1) : 0
        ],
        'issues' => $issues,
        'recommendations' => $recommendations
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Verification failed: ' . $e->getMessage()
    ]);
}
