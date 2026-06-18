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

$input = json_decode(file_get_contents('php://input'), true);
$fixType = $input['fix_type'] ?? '';

try {
    
    switch ($fixType) {
        
        case 'populate_data':
            // Populate user_grades and user_subjects from profiles
            $results = [];
            
            // 1. Populate grades (default to grade 8 for all teachers without data)
            $gradesInserted = $pdo->exec("
                INSERT IGNORE INTO user_grades (user_id, grade_level, is_primary)
                SELECT DISTINCT 
                    u.id, 
                    8 as grade_level,
                    1 as is_primary
                FROM users u
                WHERE u.role IN ('teacher', 'hod', 'principal')
                  AND u.status = 'active'
                  AND NOT EXISTS (SELECT 1 FROM user_grades WHERE user_id = u.id)
            ");
            
            $results['grades_inserted'] = $gradesInserted;
            
            // 2. Check if profiles table has subjects_taught column
            $hasSubjectsColumn = $pdo->query("
                SELECT COUNT(*) 
                FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'profiles' 
                  AND COLUMN_NAME = 'subjects_taught'
            ")->fetchColumn();
            
            if ($hasSubjectsColumn) {
                // Try to populate from profiles.subjects_taught if it exists
                $subjectsInserted = $pdo->exec("
                    INSERT IGNORE INTO user_subjects (user_id, subject_id, is_primary)
                    SELECT DISTINCT p.user_id, 1 as subject_id, 1 as is_primary
                    FROM profiles p
                    INNER JOIN users u ON p.user_id = u.id
                    WHERE u.role IN ('teacher', 'hod', 'principal')
                      AND u.status = 'active'
                      AND NOT EXISTS (SELECT 1 FROM user_subjects WHERE user_id = p.user_id)
                    LIMIT 500
                ");
            } else {
                // Just add default subject for all users without data
                $subjectsInserted = $pdo->exec("
                    INSERT IGNORE INTO user_subjects (user_id, subject_id, is_primary)
                    SELECT DISTINCT u.id, 1 as subject_id, 1 as is_primary
                    FROM users u
                    WHERE u.role IN ('teacher', 'hod', 'principal')
                      AND u.status = 'active'
                      AND NOT EXISTS (SELECT 1 FROM user_subjects WHERE user_id = u.id)
                    LIMIT 500
                ");
            }
            
            $results['subjects_inserted'] = $subjectsInserted;
            
            // Verify
            $gradeCount = $pdo->query("SELECT COUNT(*) FROM user_grades")->fetchColumn();
            $subjectCount = $pdo->query("SELECT COUNT(*) FROM user_subjects")->fetchColumn();
            
            echo json_encode([
                'success' => true,
                'message' => 'Data populated successfully',
                'details' => [
                    'grades_added' => $gradesInserted,
                    'subjects_added' => $subjectsInserted,
                    'total_grade_records' => $gradeCount,
                    'total_subject_records' => $subjectCount
                ]
            ]);
            break;
            
        case 'recalculate_matches':
            // Execute match calculation script
            $scriptPath = __DIR__ . '/../../scripts/calculate-matches.php';
            
            if (!file_exists($scriptPath)) {
                throw new Exception('Match calculation script not found');
            }
            
            // Execute the script
            $output = [];
            $returnVar = 0;
            exec("php " . escapeshellarg($scriptPath) . " 2>&1", $output, $returnVar);
            
            // Get updated statistics
            $stats = $pdo->query("
                SELECT 
                    COUNT(*) as total,
                    COUNT(DISTINCT compatibility_score) as unique_scores,
                    MIN(compatibility_score) as min_score,
                    MAX(compatibility_score) as max_score
                FROM match_scores
            ")->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => $returnVar === 0,
                'message' => 'Match recalculation completed',
                'details' => [
                    'total_matches' => $stats['total'],
                    'unique_scores' => $stats['unique_scores'],
                    'score_range' => $stats['min_score'] . ' - ' . $stats['max_score'],
                    'execution_output' => implode("\n", array_slice($output, -10))
                ]
            ]);
            break;
            
        default:
            throw new Exception('Unknown fix type: ' . $fixType);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => DEBUG ? $e->getTraceAsString() : null
    ]);
}
