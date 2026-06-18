<?php
session_start();
require_once '../../config.php';
require_once '../../includes/Auth.php';

header('Content-Type: application/json');

Auth::requireAdmin();

try {
    // Get score distribution
    $stmt = $pdo->query("
        SELECT 
            total_score,
            region_score,
            circuit_score,
            school_score,
            phase_score,
            subject_score,
            distance_score,
            COUNT(*) as count
        FROM match_scores
        GROUP BY total_score, region_score, circuit_score, school_score, phase_score, subject_score, distance_score
        ORDER BY count DESC
        LIMIT 20
    ");
    $scorePatterns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get sample matches with full details
    $stmt = $pdo->query("
        SELECT 
            ms.*,
            u1.name as user_a_name,
            u1.email as user_a_email,
            u2.name as user_b_name,
            u2.email as user_b_email
        FROM match_scores ms
        JOIN users u1 ON ms.user_a_id = u1.id
        JOIN users u2 ON ms.user_b_id = u2.id
        LIMIT 5
    ");
    $sampleMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if users actually have grade/subject data
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(DISTINCT user_id) FROM user_grades) as users_with_grades,
            (SELECT COUNT(DISTINCT user_id) FROM user_subjects) as users_with_subjects,
            (SELECT COUNT(*) FROM users WHERE role = 'teacher') as total_teachers
    ");
    $dataCoverage = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Analyze the pattern
    $analysis = [];
    
    foreach ($scorePatterns as $pattern) {
        $issues = [];
        
        if ($pattern['phase_score'] == 15 || $pattern['phase_score'] == 75) {
            $issues[] = "Phase score is default (no grade match data)";
        }
        if ($pattern['subject_score'] == 10) {
            $issues[] = "Subject score is default (no subject match data)";
        }
        if ($pattern['region_score'] == 0) {
            $issues[] = "Region score is 0 (possible data issue)";
        }
        if ($pattern['distance_score'] == 0) {
            $issues[] = "Distance score is 0 (possible location data missing)";
        }
        
        $pattern['identified_issues'] = $issues;
        $analysis[] = $pattern;
    }
    
    echo json_encode([
        'success' => true,
        'scorePatterns' => $analysis,
        'sampleMatches' => $sampleMatches,
        'dataCoverage' => $dataCoverage,
        'diagnosis' => count($analysis) <= 5 ? 'CRITICAL: Very few unique scores detected' : 'HEALTHY: Good score variation'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
