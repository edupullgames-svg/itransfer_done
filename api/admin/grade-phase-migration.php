<?php
/**
 * Grade-to-Phase Migration API
 * Backend logic for analyzing grades and migrating users to correct phases
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AuditLogger.php';

header('Content-Type: application/json');

// Authenticate
requireLogin();
$adminUser = requireAdminAccess();

global $pdo;

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'analyze':
            $result = analyzeAllUsers($pdo);
            echo json_encode(['success' => true, 'data' => $result]);
            break;
            
        case 'migrate':
            $analysisData = $input['data'] ?? null;
            if (!$analysisData) {
                throw new Exception('No analysis data provided');
            }
            $result = executeMigration($pdo, $analysisData, $adminUser);
            echo json_encode(['success' => true, ...$result]);
            break;
            
        case 'get_audit_log':
            $logs = getAuditLog($pdo);
            echo json_encode(['success' => true, 'logs' => $logs]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Analyze all users and identify their grades from multiple sources
 */
function analyzeAllUsers($pdo) {
    // Get all users (teachers, HODs, principals)
    $stmt = $pdo->query("
        SELECT id, name, email, role 
        FROM users 
        WHERE role IN ('teacher', 'hod', 'principal') 
        AND status = 'active'
        ORDER BY role, name
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $analysisResults = [
        'total_users' => count($users),
        'teachers' => 0,
        'hods' => 0,
        'principals' => 0,
        'users_with_grades' => 0,
        'users_without_grades' => 0,
        'total_phases_calculated' => 0,
        'users' => []
    ];
    
    foreach ($users as $user) {
        // Count by role
        if ($user['role'] === 'teacher') $analysisResults['teachers']++;
        if ($user['role'] === 'hod') $analysisResults['hods']++;
        if ($user['role'] === 'principal') $analysisResults['principals']++;
        
        // Identify grades from multiple sources
        $grades = identifyUserGrades($pdo, $user['id']);
        $gradeSource = $grades['source'];
        $gradeList = $grades['grades'];
        
        // Calculate phases from grades
        $phases = calculatePhasesFromGrades($gradeList);
        
        // Determine status
        $status = 'pending';
        if (count($gradeList) === 0) {
            $status = 'no-data';
            $analysisResults['users_without_grades']++;
        } else {
            $analysisResults['users_with_grades']++;
            $analysisResults['total_phases_calculated'] += count($phases);
        }
        
        $analysisResults['users'][] = [
            'user_id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'grades' => $gradeList,
            'grade_source' => $gradeSource,
            'phases' => $phases,
            'status' => $status
        ];
    }
    
    return $analysisResults;
}

/**
 * Identify which grades a user teaches from multiple data sources
 */
function identifyUserGrades($pdo, $userId) {
    $grades = [];
    $source = 'Not Found';
    
    // Source 1: user_grades table (primary source)
    $stmt = $pdo->prepare("
        SELECT DISTINCT grade_level 
        FROM user_grades 
        WHERE user_id = ? 
        ORDER BY grade_level
    ");
    $stmt->execute([$userId]);
    $userGrades = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($userGrades) > 0) {
        $grades = $userGrades;
        $source = 'user_grades table';
        return ['grades' => $grades, 'source' => $source];
    }
    
    // Source 2: profiles.grades_taught (legacy format: "1-3" or "8-12")
    $stmt = $pdo->prepare("
        SELECT grades_taught 
        FROM profiles 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($profile && !empty($profile['grades_taught'])) {
        $gradesTaught = $profile['grades_taught'];
        
        // Parse formats like "1-3", "8-12", "5-7"
        if (preg_match('/(\d+)-(\d+)/', $gradesTaught, $matches)) {
            $start = (int)$matches[1];
            $end = (int)$matches[2];
            for ($i = $start; $i <= $end; $i++) {
                $grades[] = $i;
            }
            $source = 'profiles.grades_taught';
            return ['grades' => $grades, 'source' => $source];
        }
    }
    
    // Source 3: transfer_requests (if user has active transfer request)
    $stmt = $pdo->prepare("
        SELECT notes 
        FROM transfer_requests 
        WHERE user_id = ? 
        AND status = 'active' 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($request && !empty($request['notes'])) {
        // Try to extract grade mentions from notes (e.g., "Grade 10", "grades 8-12")
        if (preg_match_all('/grade\s*(\d+)/i', $request['notes'], $matches)) {
            $grades = array_unique(array_map('intval', $matches[1]));
            sort($grades);
            $source = 'transfer_requests.notes';
            return ['grades' => $grades, 'source' => $source];
        }
    }
    
    // Source 4: School type inference (last resort - assign typical grades)
    $stmt = $pdo->prepare("
        SELECT s.type 
        FROM profiles p 
        INNER JOIN schools s ON p.current_school_id = s.id 
        WHERE p.user_id = ?
    ");
    $stmt->execute([$userId]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($school && !empty($school['type'])) {
        $schoolType = $school['type'];
        
        switch ($schoolType) {
            case 'Primary':
                $grades = [1, 2, 3, 4, 5, 6, 7];
                break;
            case 'Junior Secondary':
                $grades = [8, 9];
                break;
            case 'Senior Secondary':
                $grades = [10, 11, 12];
                break;
            case 'Combined':
                $grades = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
                break;
        }
        
        if (!empty($grades)) {
            $source = 'schools.type (inferred from ' . $schoolType . ')';
            return ['grades' => $grades, 'source' => $source];
        }
    }
    
    return ['grades' => [], 'source' => 'Not Found'];
}

/**
 * Calculate education phases from grade list
 * Rules:
 * - Grades 1-3: Junior Primary
 * - Grades 4-7: Upper Primary
 * - Grades 8-9: Junior Secondary
 * - Grades 10-12: Senior Secondary
 * 
 * Returns ALL phases that teacher covers (can be multiple)
 */
function calculatePhasesFromGrades($grades) {
    if (empty($grades)) {
        return [];
    }
    
    $phases = [];
    
    // Check each phase - teacher can teach multiple phases simultaneously
    $hasJuniorPrimary = !empty(array_intersect($grades, [1, 2, 3]));
    $hasUpperPrimary = !empty(array_intersect($grades, [4, 5, 6, 7]));
    $hasJuniorSecondary = !empty(array_intersect($grades, [8, 9]));
    $hasSeniorSecondary = !empty(array_intersect($grades, [10, 11, 12]));
    
    if ($hasJuniorPrimary) $phases[] = 'Junior Primary';
    if ($hasUpperPrimary) $phases[] = 'Upper Primary';
    if ($hasJuniorSecondary) $phases[] = 'Junior Secondary';
    if ($hasSeniorSecondary) $phases[] = 'Senior Secondary';
    
    return $phases;
}

/**
 * Execute the migration: insert phase records into user_phases table
 */
function executeMigration($pdo, $analysisData, $adminUser) {
    $pdo->beginTransaction();
    
    try {
        // Create user_phases table if it doesn't exist
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_phases (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                phase VARCHAR(50) NOT NULL,
                is_primary TINYINT(1) DEFAULT 1 COMMENT 'Is this the user primary phase',
                grade_range VARCHAR(20) COMMENT 'Grade range for this phase (e.g. 1-3)',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_user_phase (user_id, phase),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user (user_id),
                INDEX idx_phase (phase)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        $migratedCount = 0;
        $totalPhases = 0;
        $errors = [];
        
        foreach ($analysisData['users'] as $user) {
            if ($user['status'] === 'no-data') {
                continue; // Skip users with no grade data
            }
            
            $userId = $user['user_id'];
            $phases = $user['phases'];
            $grades = $user['grades'];
            
            if (empty($phases)) {
                continue;
            }
            
            // Delete existing phases for this user
            $stmt = $pdo->prepare("DELETE FROM user_phases WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Insert new phases
            $isPrimary = true; // First phase is primary
            foreach ($phases as $phase) {
                $gradeRange = getGradeRangeForPhase($phase, $grades);
                
                $stmt = $pdo->prepare("
                    INSERT INTO user_phases (user_id, phase, is_primary, grade_range)
                    VALUES (?, ?, ?, ?)
                ");
                
                $stmt->execute([$userId, $phase, $isPrimary ? 1 : 0, $gradeRange]);
                $isPrimary = false; // Subsequent phases are not primary
                $totalPhases++;
            }
            
            $migratedCount++;
        }
        
        $pdo->commit();
        
        // Log the migration in audit trail
        $auditLogger = new AuditLogger($pdo, $adminUser);
        $auditLogger->log(
            'phase_migration',
            'user_phases',
            0,
            [
                'users_migrated' => $migratedCount,
                'phases_created' => $totalPhases,
                'users_skipped' => $analysisData['users_without_grades']
            ],
            "Migrated {$migratedCount} users to {$totalPhases} education phases"
        );
        
        return [
            'migrated_count' => $migratedCount,
            'total_phases' => $totalPhases,
            'errors' => $errors
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Get grade range string for a phase
 */
function getGradeRangeForPhase($phase, $userGrades) {
    $phaseGrades = [];
    
    switch ($phase) {
        case 'Junior Primary':
            $phaseGrades = array_intersect($userGrades, [1, 2, 3]);
            break;
        case 'Upper Primary':
            $phaseGrades = array_intersect($userGrades, [4, 5, 6, 7]);
            break;
        case 'Junior Secondary':
            $phaseGrades = array_intersect($userGrades, [8, 9]);
            break;
        case 'Senior Secondary':
            $phaseGrades = array_intersect($userGrades, [10, 11, 12]);
            break;
    }
    
    if (empty($phaseGrades)) {
        return null;
    }
    
    sort($phaseGrades);
    $min = min($phaseGrades);
    $max = max($phaseGrades);
    
    return $min === $max ? (string)$min : "{$min}-{$max}";
}

/**
 * Get audit log for phase migrations
 */
function getAuditLog($pdo) {
    $stmt = $pdo->prepare("
        SELECT * 
        FROM admin_audit_log 
        WHERE action = 'phase_migration' 
        ORDER BY created_at DESC 
        LIMIT 50
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
