<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

// Check admin access
try {
    $admin = requireAdminAccess();
} catch (Exception $e) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

try {
    // 1. Get match statistics
    $matchStats = $pdo->query("
        SELECT 
            COUNT(*) as total_matches,
            COUNT(DISTINCT compatibility_score) as unique_scores,
            AVG(compatibility_score) as avg_score,
            MIN(compatibility_score) as min_score,
            MAX(compatibility_score) as max_score,
            SUM(CASE WHEN compatibility_score = 75.00 THEN 1 ELSE 0 END) as matches_at_75
        FROM match_scores
    ")->fetch(PDO::FETCH_ASSOC);
    
    // 2. Get data integrity analysis
    $totalUsers = $pdo->query("
        SELECT COUNT(*) FROM users 
        WHERE role IN ('teacher', 'hod', 'principal') 
        AND status = 'active'
    ")->fetchColumn();
    
    $gradeData = $pdo->query("
        SELECT 
            COUNT(*) as total_records,
            COUNT(DISTINCT user_id) as users_with_data
        FROM user_grades
    ")->fetch(PDO::FETCH_ASSOC);
    
    $subjectData = $pdo->query("
        SELECT 
            COUNT(*) as total_records,
            COUNT(DISTINCT user_id) as users_with_data
        FROM user_subjects
    ")->fetch(PDO::FETCH_ASSOC);
    
    // Calculate coverage percentages
    $gradeCoverage = $totalUsers > 0 ? round(($gradeData['users_with_data'] / $totalUsers) * 100, 1) : 0;
    $subjectCoverage = $totalUsers > 0 ? round(($subjectData['users_with_data'] / $totalUsers) * 100, 1) : 0;
    
    // 3. Identify issues
    $issues = [];
    $severity = 'healthy';
    
    // Issue: All matches score exactly 75.00
    if ($matchStats['total_matches'] > 0 && $matchStats['unique_scores'] == 1 && $matchStats['avg_score'] == 75.00) {
        $issues[] = [
            'title' => 'CRITICAL: All matches have identical score of 75.00',
            'description' => "All {$matchStats['total_matches']} matches are scoring exactly 75.00, indicating the match algorithm is returning default/neutral scores instead of calculating real compatibility.",
            'impact' => 'Match system is completely non-functional. Users cannot find compatible transfer partners.',
            'root_cause' => 'Empty user_grades and/or user_subjects tables causing algorithm to skip grade/subject scoring',
            'affected_files' => [
                'scripts/calculate-matches.php',
                'includes/AdvancedMatchingService.php',
                'user_grades table',
                'user_subjects table'
            ]
        ];
        $severity = 'critical';
    }
    
    // Issue: Empty user_grades table
    if ($gradeData['total_records'] == 0) {
        $issues[] = [
            'title' => 'Empty user_grades table',
            'description' => "The user_grades table has 0 records. The match algorithm cannot calculate phase compatibility scores.",
            'impact' => 'Phase scoring returns default 15 points for all matches',
            'root_cause' => 'Migration not run or data not populated from user profiles',
            'affected_files' => [
                'database/migrations/005_create_user_grades_and_subjects_tables.sql',
                'scripts/calculate-matches.php (lines 150-180)',
                'includes/AdvancedMatchingService.php'
            ]
        ];
    }
    
    // Issue: Empty user_subjects table
    if ($subjectData['total_records'] == 0) {
        $issues[] = [
            'title' => 'Empty user_subjects table',
            'description' => "The user_subjects table has 0 records. The match algorithm cannot calculate subject compatibility scores.",
            'impact' => 'Subject scoring returns default 10 points for all matches',
            'root_cause' => 'Migration not run or data not populated from user profiles',
            'affected_files' => [
                'database/migrations/005_create_user_grades_and_subjects_tables.sql',
                'scripts/calculate-matches.php (lines 200-230)',
                'includes/AdvancedMatchingService.php'
            ]
        ];
    }
    
    // Issue: Low coverage
    if ($gradeCoverage < 50 && $gradeCoverage > 0) {
        $issues[] = [
            'title' => 'Low grade data coverage',
            'description' => "Only {$gradeCoverage}% of users have grade data populated.",
            'impact' => 'Reduced match quality for users without grade data',
            'root_cause' => 'Incomplete data population',
            'affected_files' => []
        ];
        if ($severity === 'healthy') $severity = 'warning';
    }
    
    if ($subjectCoverage < 50 && $subjectCoverage > 0) {
        $issues[] = [
            'title' => 'Low subject data coverage',
            'description' => "Only {$subjectCoverage}% of users have subject data populated.",
            'impact' => 'Reduced match quality for users without subject data',
            'root_cause' => 'Incomplete data population',
            'affected_files' => []
        ];
        if ($severity === 'healthy') $severity = 'warning';
    }
    
    // 4. Generate recommended fixes
    $recommendedFixes = [];
    
    if ($gradeData['total_records'] == 0 || $subjectData['total_records'] == 0) {
        $recommendedFixes[] = [
            'fix_type' => 'populate_data',
            'priority' => 'critical',
            'title' => '1. Populate Missing Data Tables',
            'description' => 'Automatically populate user_grades and user_subjects from existing user profile data',
            'action' => 'Extracts grade and subject information from profiles table and populates relational tables',
            'estimated_time' => '5-10 seconds'
        ];
    }
    
    if ($matchStats['unique_scores'] <= 3) {
        $recommendedFixes[] = [
            'fix_type' => 'recalculate_matches',
            'priority' => 'critical',
            'title' => '2. Recalculate All Matches',
            'description' => 'Run the match calculation algorithm to generate proper compatibility scores',
            'action' => 'Executes scripts/calculate-matches.php to recalculate all match scores with proper algorithm',
            'estimated_time' => '30-60 seconds'
        ];
    }
    
    // 5. Build response
    $response = [
        'success' => true,
        'severity' => $severity,
        'stats' => [
            'total_matches' => (int)$matchStats['total_matches'],
            'unique_scores' => (int)$matchStats['unique_scores'],
            'avg_score' => round($matchStats['avg_score'], 2),
            'min_score' => round($matchStats['min_score'], 2),
            'max_score' => round($matchStats['max_score'], 2),
            'matches_at_75' => (int)$matchStats['matches_at_75'],
            'total_users' => (int)$totalUsers
        ],
        'data_analysis' => [
            'user_grades' => [
                'total' => (int)$gradeData['total_records'],
                'users_with_data' => (int)$gradeData['users_with_data'],
                'coverage' => $gradeCoverage
            ],
            'user_subjects' => [
                'total' => (int)$subjectData['total_records'],
                'users_with_data' => (int)$subjectData['users_with_data'],
                'coverage' => $subjectCoverage
            ]
        ],
        'issues' => $issues,
        'recommended_fixes' => $recommendedFixes,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Diagnostic failed: ' . $e->getMessage(),
        'trace' => DEBUG ? $e->getTraceAsString() : null
    ]);
}
