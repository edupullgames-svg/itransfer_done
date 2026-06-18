<?php
// Advanced User Phase Assignments Migration Tool
// Robust data handling with diagnostics, repair, and rollback capabilities
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(600);

require_once 'config.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    global $pdo;
    
    try {
        switch ($_POST['action']) {
            case 'run_migration':
                $dryRun = isset($_POST['dry_run']) && $_POST['dry_run'] === 'true';
                $specificUserId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
                $result = runMigration($pdo, $dryRun, $specificUserId);
                echo json_encode(['success' => true, 'data' => $result]);
                break;
                
            case 'fix_invalid_grades':
                $result = fixInvalidGrades($pdo);
                echo json_encode(['success' => true, 'data' => $result]);
                break;
                
            case 'create_backup':
                $result = createBackup($pdo);
                echo json_encode(['success' => true, 'data' => $result]);
                break;
                
            case 'restore_backup':
                $result = restoreBackup($pdo);
                echo json_encode(['success' => true, 'data' => $result]);
                break;
                
            case 'get_diagnostics':
                $specificUserId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
                $result = getDiagnostics($pdo, $specificUserId);
                echo json_encode(['success' => true, 'data' => $result]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

function runMigration($conn, $dryRun = false, $specificUserId = null) {
    $results = [
        'inserted' => 0,
        'skipped' => 0,
        'errors' => [],
        'warnings' => [],
        'users_affected' => [],
        'details' => [],
        'method_used' => []
    ];
    
    $whereClauses = ["u.role IN ('teacher', 'hod', 'principal')", "u.approval_status = 'approved'"];
    $params = [];
    
    if ($specificUserId) {
        $whereClauses[] = "u.id = ?";
        $params[] = $specificUserId;
    }
    
    // Get users with their profile data
    $usersQuery = "
        SELECT 
            u.id,
            u.name,
            u.email,
            p.teaching_phases,
            p.primary_teaching_phase
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        WHERE " . implode(" AND ", $whereClauses) . "
        ORDER BY u.id
    ";
    
    $stmt = $conn->prepare($usersQuery);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        $userId = $user['id'];
        $userName = $user['name'];
        $teachingPhasesJson = $user['teaching_phases'];
        
        // Try to parse teaching_phases JSON
        $teachingPhases = null;
        if (!empty($teachingPhasesJson)) {
            $teachingPhases = json_decode($teachingPhasesJson, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $teachingPhases = null;
            }
        }
        
        // METHOD 1: Use teaching_phases data (PREFERRED - Phase-specific)
        if (!empty($teachingPhases) && is_array($teachingPhases)) {
            $results['method_used'][$userId] = 'teaching_phases';
            
            // Get subject ID mapping
            $subjectStmt = $conn->query("SELECT id, name FROM subjects");
            $subjectMap = [];
            while ($row = $subjectStmt->fetch(PDO::FETCH_ASSOC)) {
                $subjectMap[strtolower(trim($row['name']))] = $row['id'];
            }
            
            foreach ($teachingPhases as $phaseName => $phaseData) {
                if (!isset($phaseData['subjects']) || !isset($phaseData['grades'])) {
                    continue;
                }
                
                $phaseSubjects = is_array($phaseData['subjects']) ? $phaseData['subjects'] : [$phaseData['subjects']];
                $phaseGrades = is_array($phaseData['grades']) ? $phaseData['grades'] : [$phaseData['grades']];
                
                // Extract grade numbers
                $gradeNumbers = [];
                foreach ($phaseGrades as $grade) {
                    $gradeNum = (int)preg_replace('/[^0-9]/', '', $grade);
                    if ($gradeNum >= 1 && $gradeNum <= 12) {
                        $gradeNumbers[] = $gradeNum;
                    }
                }
                
                // Create assignments for each grade × subject in THIS PHASE ONLY
                foreach ($gradeNumbers as $gradeNum) {
                    foreach ($phaseSubjects as $subjectName) {
                        $subjectKey = strtolower(trim($subjectName));
                        
                        if (!isset($subjectMap[$subjectKey])) {
                            $results['warnings'][] = "Subject '$subjectName' not found in database for user $userName";
                            continue;
                        }
                        
                        $subjectId = $subjectMap[$subjectKey];
                        
                        // Check if already exists
                        $checkStmt = $conn->prepare("
                            SELECT id FROM user_phase_assignments 
                            WHERE user_id = ? AND phase = ? AND grade_level = ? AND subject_id = ?
                        ");
                        $checkStmt->execute([$userId, $phaseName, $gradeNum, $subjectId]);
                        
                        if ($checkStmt->fetch()) {
                            $results['skipped']++;
                            continue;
                        }
                        
                        if (!$dryRun) {
                            $insertStmt = $conn->prepare("
                                INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id) 
                                VALUES (?, ?, ?, ?)
                            ");
                            
                            if ($insertStmt->execute([$userId, $phaseName, $gradeNum, $subjectId])) {
                                $results['inserted']++;
                                $results['users_affected'][$userId] = $userName;
                                $results['details'][] = [
                                    'user_id' => $userId,
                                    'user_name' => $userName,
                                    'phase' => $phaseName,
                                    'grade' => $gradeNum,
                                    'subject' => $subjectName,
                                    'method' => 'teaching_phases'
                                ];
                            } else {
                                $errorInfo = $insertStmt->errorInfo();
                                $results['errors'][] = "Failed to insert: User $userName, Phase $phaseName, Grade $gradeNum, Subject $subjectName - Error: " . $errorInfo[2];
                            }
                        } else {
                            $results['inserted']++;
                            $results['users_affected'][$userId] = $userName;
                            $results['details'][] = [
                                'user_id' => $userId,
                                'user_name' => $userName,
                                'phase' => $phaseName,
                                'grade' => $gradeNum,
                                'subject' => $subjectName,
                                'method' => 'teaching_phases'
                            ];
                        }
                    }
                }
            }
        } 
        // METHOD 2: Fallback to user_grades × user_subjects (LEGACY - Creates all combinations)
        else {
            $results['method_used'][$userId] = 'legacy_cross_join';
            $results['warnings'][] = "User $userName has no teaching_phases data - using legacy method (may create incorrect assignments)";
            
            $phaseMapping = [
                1 => 'Junior Primary',
                2 => 'Junior Primary',
                3 => 'Junior Primary',
                4 => 'Upper Primary',
                5 => 'Upper Primary',
                6 => 'Upper Primary',
                7 => 'Upper Primary',
                8 => 'Junior Secondary',
                9 => 'Junior Secondary',
                10 => 'Junior Secondary',
                11 => 'Senior Secondary',
                12 => 'Senior Secondary'
            ];
            
            $legacyQuery = "
                SELECT DISTINCT 
                    ug.grade_level,
                    us.subject_id,
                    s.name as subject_name
                FROM user_grades ug
                CROSS JOIN user_subjects us ON ug.user_id = us.user_id
                INNER JOIN subjects s ON us.subject_id = s.id
                WHERE ug.user_id = ? AND ug.grade_level BETWEEN 1 AND 12
                ORDER BY ug.grade_level, s.name
            ";
            
            $stmt = $conn->prepare($legacyQuery);
            $stmt->execute([$userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($rows as $row) {
                $gradeLevel = $row['grade_level'];
                $subjectId = $row['subject_id'];
                $phase = $phaseMapping[$gradeLevel];
                
                $checkStmt = $conn->prepare("
                    SELECT id FROM user_phase_assignments 
                    WHERE user_id = ? AND phase = ? AND grade_level = ? AND subject_id = ?
                ");
                $checkStmt->execute([$userId, $phase, $gradeLevel, $subjectId]);
                
                if ($checkStmt->fetch()) {
                    $results['skipped']++;
                    continue;
                }
                
                if (!$dryRun) {
                    $insertStmt = $conn->prepare("
                        INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id) 
                        VALUES (?, ?, ?, ?)
                    ");
                    
                    if ($insertStmt->execute([$userId, $phase, $gradeLevel, $subjectId])) {
                        $results['inserted']++;
                        $results['users_affected'][$userId] = $userName;
                        $results['details'][] = [
                            'user_id' => $userId,
                            'user_name' => $userName,
                            'phase' => $phase,
                            'grade' => $gradeLevel,
                            'subject' => $row['subject_name'],
                            'method' => 'legacy_cross_join'
                        ];
                    }
                } else {
                    $results['inserted']++;
                    $results['users_affected'][$userId] = $userName;
                }
            }
        }
    }
    
    return $results;
}

function fixInvalidGrades($conn) {
    $results = ['fixed' => 0, 'deleted' => 0, 'users' => []];
    
    // Find users with grade level 0
    $query = "
        SELECT ug.id, ug.user_id, ug.grade_level, u.name, u.email
        FROM user_grades ug
        INNER JOIN users u ON ug.user_id = u.id
        WHERE ug.grade_level NOT BETWEEN 1 AND 12
    ";
    
    $stmt = $conn->query($query);
    $invalidGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($invalidGrades as $grade) {
        // Check if user has other valid grades
        $validGradesStmt = $conn->prepare("
            SELECT COUNT(*) as count FROM user_grades 
            WHERE user_id = ? AND grade_level BETWEEN 1 AND 12
        ");
        $validGradesStmt->execute([$grade['user_id']]);
        $hasValidGrades = $validGradesStmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
        
        if ($hasValidGrades) {
            // Delete invalid grade since user has valid ones
            $deleteStmt = $conn->prepare("DELETE FROM user_grades WHERE id = ?");
            $deleteStmt->execute([$grade['id']]);
            $results['deleted']++;
        } else {
            // Assign default grade 8 if no valid grades exist
            $updateStmt = $conn->prepare("
                UPDATE user_grades SET grade_level = 8 WHERE id = ?
            ");
            $updateStmt->execute([$grade['id']]);
            $results['fixed']++;
        }
        
        $results['users'][] = [
            'id' => $grade['user_id'],
            'name' => $grade['name'],
            'email' => $grade['email'],
            'old_grade' => $grade['grade_level'],
            'action' => $hasValidGrades ? 'deleted' : 'fixed_to_8'
        ];
    }
    
    return $results;
}

function createBackup($conn) {
    // Create backup table
    $conn->exec("DROP TABLE IF EXISTS user_phase_assignments_backup");
    $conn->exec("
        CREATE TABLE user_phase_assignments_backup LIKE user_phase_assignments
    ");
    
    $result = $conn->exec("
        INSERT INTO user_phase_assignments_backup 
        SELECT * FROM user_phase_assignments
    ");
    
    return [
        'rows_backed_up' => $result,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

function restoreBackup($conn) {
    // Check if backup exists
    $check = $conn->query("SHOW TABLES LIKE 'user_phase_assignments_backup'");
    if (!$check->fetch()) {
        throw new Exception('No backup found');
    }
    
    $conn->exec("TRUNCATE TABLE user_phase_assignments");
    $result = $conn->exec("
        INSERT INTO user_phase_assignments 
        SELECT * FROM user_phase_assignments_backup
    ");
    
    return [
        'rows_restored' => $result,
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

function getDiagnostics($conn, $specificUserId = null) {
    $diagnostics = [];
    
    if ($specificUserId) {
        // Get detailed info for specific user including teaching_phases
        $stmt = $conn->prepare("
            SELECT 
                u.id, u.name, u.email, u.role,
                p.teaching_phases,
                p.primary_teaching_phase,
                GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades,
                COUNT(DISTINCT ug.grade_level) as grades_count,
                GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects,
                COUNT(DISTINCT us.subject_id) as subjects_count
            FROM users u
            LEFT JOIN profiles p ON u.id = p.user_id
            LEFT JOIN user_grades ug ON u.id = ug.user_id
            LEFT JOIN user_subjects us ON u.id = us.user_id
            LEFT JOIN subjects s ON us.subject_id = s.id
            WHERE u.id = ?
            GROUP BY u.id
        ");
        $stmt->execute([$specificUserId]);
        $userInfo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Parse teaching_phases
        $teachingPhases = null;
        if (!empty($userInfo['teaching_phases'])) {
            $teachingPhases = json_decode($userInfo['teaching_phases'], true);
        }
        $userInfo['teaching_phases_parsed'] = $teachingPhases;
        
        $diagnostics['user_info'] = $userInfo;
        
        // Get current phase assignments for this user
        $stmt = $conn->prepare("
            SELECT 
                upa.phase,
                upa.grade_level,
                s.name as subject_name,
                upa.created_at
            FROM user_phase_assignments upa
            JOIN subjects s ON upa.subject_id = s.id
            WHERE upa.user_id = ?
            ORDER BY upa.phase, upa.grade_level, s.name
        ");
        $stmt->execute([$specificUserId]);
        $diagnostics['current_assignments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate expected assignments based on teaching_phases
        $expectedAssignments = [];
        if (!empty($teachingPhases) && is_array($teachingPhases)) {
            $subjectStmt = $conn->query("SELECT id, name FROM subjects");
            $subjectMap = [];
            while ($row = $subjectStmt->fetch(PDO::FETCH_ASSOC)) {
                $subjectMap[strtolower(trim($row['name']))] = $row['id'];
            }
            
            foreach ($teachingPhases as $phaseName => $phaseData) {
                if (!isset($phaseData['subjects']) || !isset($phaseData['grades'])) {
                    continue;
                }
                
                $phaseSubjects = is_array($phaseData['subjects']) ? $phaseData['subjects'] : [$phaseData['subjects']];
                $phaseGrades = is_array($phaseData['grades']) ? $phaseData['grades'] : [$phaseData['grades']];
                
                foreach ($phaseGrades as $grade) {
                    $gradeNum = (int)preg_replace('/[^0-9]/', '', $grade);
                    if ($gradeNum >= 1 && $gradeNum <= 12) {
                        foreach ($phaseSubjects as $subjectName) {
                            $expectedAssignments[] = [
                                'phase' => $phaseName,
                                'grade_level' => $gradeNum,
                                'subject_name' => $subjectName
                            ];
                        }
                    }
                }
            }
        } else {
            // Fallback: use cross join for legacy users
            $stmt = $conn->prepare("
                SELECT DISTINCT
                    ug.grade_level,
                    CASE 
                        WHEN ug.grade_level IN (1,2,3) THEN 'Junior Primary'
                        WHEN ug.grade_level IN (4,5,6,7) THEN 'Upper Primary'
                        WHEN ug.grade_level IN (8,9,10) THEN 'Junior Secondary'
                        WHEN ug.grade_level IN (11,12) THEN 'Senior Secondary'
                    END as expected_phase,
                    s.name as subject_name
                FROM user_grades ug
                CROSS JOIN user_subjects us ON ug.user_id = us.user_id
                JOIN subjects s ON us.subject_id = s.id
                WHERE ug.user_id = ? AND ug.grade_level BETWEEN 1 AND 12
                ORDER BY ug.grade_level, s.name
            ");
            $stmt->execute([$specificUserId]);
            $expectedAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        $diagnostics['expected_assignments'] = $expectedAssignments;
        $diagnostics['is_specific_user'] = true;
        $diagnostics['has_teaching_phases'] = !empty($teachingPhases);
    }
    
    // Total statistics
    $stmt = $conn->query("
        SELECT 
            COUNT(DISTINCT user_id) as total_users,
            COUNT(*) as total_assignments
        FROM user_phase_assignments
    ");
    $diagnostics['totals'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Phase breakdown
    $stmt = $conn->query("
        SELECT 
            phase,
            COUNT(DISTINCT user_id) as user_count,
            COUNT(*) as assignment_count
        FROM user_phase_assignments
        GROUP BY phase
        ORDER BY FIELD(phase, 'Junior Primary', 'Upper Primary', 'Junior Secondary', 'Senior Secondary')
    ");
    $diagnostics['phases'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Invalid grades
    $stmt = $conn->query("
        SELECT COUNT(*) as count
        FROM user_grades
        WHERE grade_level < 0 OR grade_level > 12
    ");
    $diagnostics['invalid_grades'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Users needing repair
    $whereClause = $specificUserId ? "AND u.id = $specificUserId" : "";
    $stmt = $conn->query("
        SELECT 
            u.id, u.name, u.email,
            p.teaching_phases,
            GROUP_CONCAT(DISTINCT ug.grade_level ORDER BY ug.grade_level) as grades,
            GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') as subjects,
            (SELECT COUNT(*) FROM user_phase_assignments WHERE user_id = u.id) as current_assignments
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN user_grades ug ON u.id = ug.user_id
        LEFT JOIN user_subjects us ON u.id = us.user_id
        LEFT JOIN subjects s ON us.subject_id = s.id
        WHERE u.role IN ('teacher', 'hod', 'principal')
            AND u.approval_status = 'approved'
            $whereClause
        GROUP BY u.id
        ORDER BY u.id
        LIMIT 100
    ");
    
    $missingAssignments = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $teachingPhases = null;
        if (!empty($row['teaching_phases'])) {
            $teachingPhases = json_decode($row['teaching_phases'], true);
        }
        
        $expectedCount = 0;
        if (!empty($teachingPhases) && is_array($teachingPhases)) {
            foreach ($teachingPhases as $phaseData) {
                if (isset($phaseData['subjects']) && isset($phaseData['grades'])) {
                    $subjectCount = is_array($phaseData['subjects']) ? count($phaseData['subjects']) : 1;
                    $gradeCount = is_array($phaseData['grades']) ? count($phaseData['grades']) : 1;
                    $expectedCount += $subjectCount * $gradeCount;
                }
            }
        } else {
            // Fallback calculation for legacy users
            $gradeCount = empty($row['grades']) ? 0 : count(explode(',', $row['grades']));
            $subjectCount = empty($row['subjects']) ? 0 : count(explode(',', $row['subjects']));
            $expectedCount = $gradeCount * $subjectCount;
        }
        
        $row['expected_assignments'] = $expectedCount;
        
        if ($expectedCount > $row['current_assignments']) {
            $missingAssignments[] = $row;
        }
    }
    
    $diagnostics['missing_assignments'] = $missingAssignments;
    
    // Backup status
    $stmt = $conn->query("SHOW TABLES LIKE 'user_phase_assignments_backup'");
    $diagnostics['backup_exists'] = $stmt->fetch() ? true : false;
    
    return $diagnostics;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expert Phase Assignments Migration Tool</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
            color: #1a202c;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.35);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2.5rem;
        }
        
        .header h1 {
            font-size: 2.25rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }
        
        .header p {
            opacity: 0.95;
            font-size: 1.1rem;
        }
        
        .content {
            padding: 2.5rem;
        }
        
        .toolbar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .tool-button {
            padding: 1.25rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .tool-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .tool-button.secondary {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
        }
        
        .tool-button.warning {
            background: linear-gradient(135deg, #ed8936 0%, #dd6b20 100%);
        }
        
        .tool-button.danger {
            background: linear-gradient(135deg, #f56565 0%, #c53030 100%);
        }
        
        .tool-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .section {
            background: #f7fafc;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 2px solid #e2e8f0;
        }
        
        .section h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .icon {
            font-size: 1.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #667eea;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.95rem;
            color: #718096;
            font-weight: 500;
        }
        
        .message {
            padding: 1rem 1.25rem;
            border-radius: 10px;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 2px solid #bee5eb;
        }
        
        .warning {
            background: #fff3cd;
            color: #856404;
            border: 2px solid #ffeeba;
        }
        
        .console {
            background: #1a202c;
            color: #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            max-height: 500px;
            overflow-y: auto;
            line-height: 1.6;
        }
        
        .console-line {
            margin: 0.25rem 0;
        }
        
        .console-success { color: #48bb78; }
        .console-error { color: #f56565; }
        .console-warning { color: #ed8936; }
        .console-info { color: #4299e1; }
        
        .user-list {
            list-style: none;
            padding: 0;
        }
        
        .user-item {
            padding: 1rem;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            margin: 0.5rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info {
            flex: 1;
        }
        
        .user-name {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.25rem;
        }
        
        .user-meta {
            font-size: 0.875rem;
            color: #718096;
        }
        
        .badge {
            display: inline-block;
            padding: 0.35rem 0.85rem;
            background: #667eea;
            color: white;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 0.25rem;
        }
        
        .badge.success { background: #48bb78; }
        .badge.danger { background: #f56565; }
        .badge.warning { background: #ed8936; }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 1rem 0;
            padding: 1rem;
            background: white;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .checkbox-group label {
            font-weight: 500;
            cursor: pointer;
        }

        .user-id-input {
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            width: 200px;
            margin-right: 1rem;
        }
        
        .user-id-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .phase-detail {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            margin: 0.5rem 0;
        }
        
        .phase-title {
            font-weight: 700;
            color: #667eea;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }
        
        .assignment-detail {
            font-size: 0.9rem;
            color: #4a5568;
            padding: 0.25rem 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Expert Phase Assignments Migration Tool</h1>
            <p>Enterprise-grade tool for populating user_phase_assignments with complete data integrity</p>
        </div>
        
        <div class="content">
            <!-- Added specific user diagnostics and repair -->
            <div class="section">
                <h2><span class="icon">🎯</span> Specific User Analysis</h2>
                <p style="margin-bottom: 1rem; color: #718096;">Enter a user ID (like 672) to analyze and repair their phase assignments</p>
                
                <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                    <input type="number" id="specificUserId" class="user-id-input" placeholder="User ID (e.g. 672)" value="672">
                    <button class="tool-button" onclick="analyzeUser()">
                        <span>🔍</span> Analyze User
                    </button>
                    <button class="tool-button secondary" onclick="repairUser()" style="margin-left: 0.5rem;">
                        <span>🔧</span> Repair This User
                    </button>
                </div>
                
                <div id="userAnalysis" style="display: none;">
                    <div id="userAnalysisContent"></div>
                </div>
            </div>
            
            <!-- Toolbar -->
            <div class="toolbar">
                <button class="tool-button" onclick="getDiagnostics()">
                    <span>🔍</span> Run Full Diagnostics
                </button>
                <button class="tool-button secondary" onclick="createBackup()">
                    <span>💾</span> Create Backup
                </button>
                <button class="tool-button warning" onclick="fixInvalidGrades()">
                    <span>🔧</span> Fix Invalid Grades
                </button>
                <button class="tool-button danger" onclick="restoreBackup()">
                    <span>↩️</span> Restore Backup
                </button>
            </div>
            
            <!-- Migration Controls -->
            <div class="section">
                <h2><span class="icon">🚀</span> Bulk Migration Controls</h2>
                
                <div class="checkbox-group">
                    <input type="checkbox" id="dryRun" checked>
                    <label for="dryRun">Dry Run Mode (Preview changes without applying)</label>
                </div>
                
                <button class="tool-button" onclick="runMigration()" style="width: 100%;">
                    <span>▶️</span> Run Bulk Migration (All Users)
                </button>
            </div>
            
            <!-- Statistics -->
            <div class="section" id="statsSection" style="display: none;">
                <h2><span class="icon">📊</span> Current Statistics</h2>
                <div id="statsContent" class="stats-grid"></div>
            </div>
            
            <!-- Console Output -->
            <div class="section">
                <h2><span class="icon">💻</span> Console Output</h2>
                <div id="console" class="console">
                    <div class="console-line console-info">🚀 System ready. Enter user ID 672 above and click "Analyze User" to begin...</div>
                </div>
            </div>
            
            <!-- Issues Found -->
            <div class="section" id="issuesSection" style="display: none;">
                <h2><span class="icon">⚠️</span> Issues Found</h2>
                <div id="issuesContent"></div>
            </div>
        </div>
    </div>

    <script>
        function log(message, type = 'info') {
            const console = document.getElementById('console');
            const timestamp = new Date().toLocaleTimeString();
            const line = document.createElement('div');
            line.className = `console-line console-${type}`;
            line.textContent = `[${timestamp}] ${message}`;
            console.appendChild(line);
            console.scrollTop = console.scrollHeight;
        }

        function apiCall(action, data = {}) {
            const formData = new FormData();
            formData.append('action', action);
            for (const key in data) {
                formData.append(key, data[key]);
            }
            
            return fetch(window.location.href, {
                method: 'POST',
                body: formData
            }).then(r => r.json());
        }

        async function analyzeUser() {
            const userId = document.getElementById('specificUserId').value;
            if (!userId) {
                alert('Please enter a user ID');
                return;
            }
            
            log(`Analyzing user ${userId}...`, 'info');
            
            try {
                const response = await apiCall('get_diagnostics', { user_id: userId });
                if (response.success) {
                    const data = response.data;
                    
                    if (!data.user_info) {
                        log(`User ${userId} not found`, 'error');
                        return;
                    }
                    
                    // Display user analysis
                    document.getElementById('userAnalysis').style.display = 'block';
                    
                    const currentCount = data.current_assignments.length;
                    const expectedCount = data.expected_assignments.length;
                    const missing = expectedCount - currentCount;
                    
                    let html = `
                        <div class="message info">
                            <span class="icon">👤</span>
                            <div>
                                <strong>${data.user_info.name}</strong> (ID: ${data.user_info.id})<br>
                                Email: ${data.user_info.email} | Role: ${data.user_info.role}<br>
                                Grades: ${data.user_info.grades || 'None'} | Subjects: ${data.user_info.subjects_count || 0}
                            </div>
                        </div>
                    `;
                    
                    if (data.has_teaching_phases) {
                        html += `<div class="message info"><span class="icon">📚</span> This user's assignments are managed by their 'teaching_phases' profile data.</div>`;
                    } else {
                        html += `<div class="message warning"><span class="icon">⚠️</span> This user is using the legacy cross-join method. Check their grades and subjects.</div>`;
                    }

                    if (missing > 0) {
                        html += `
                            <div class="message warning">
                                <span class="icon">⚠️</span>
                                <strong>Issue Found:</strong> This user has ${currentCount} phase assignments but should have ${expectedCount}. 
                                Missing ${missing} assignments!
                            </div>
                        `;
                    } else {
                        html += `
                            <div class="message success">
                                <span class="icon">✅</span>
                                <strong>All Good!</strong> This user has all ${currentCount} expected phase assignments.
                            </div>
                        `;
                    }
                    
                    // Show expected vs current
                    html += '<div class="phase-detail">';
                    html += '<div class="phase-title">Expected Assignments (' + expectedCount + '):</div>';
                    data.expected_assignments.forEach(a => {
                        html += `<div class="assignment-detail">Phase ${a.phase || 'N/A'} → Grade ${a.grade_level} → ${a.subject_name}</div>`;
                    });
                    html += '</div>';
                    
                    if (currentCount > 0) {
                        html += '<div class="phase-detail">';
                        html += '<div class="phase-title">Current Assignments (' + currentCount + '):</div>';
                        const grouped = {};
                        data.current_assignments.forEach(a => {
                            if (!grouped[a.phase]) grouped[a.phase] = [];
                            grouped[a.phase].push(a);
                        });
                        for (const phase in grouped) {
                            html += `<div style="margin: 0.5rem 0;"><strong>${phase}:</strong></div>`;
                            grouped[phase].forEach(a => {
                                html += `<div class="assignment-detail">• Grade ${a.grade_level} → ${a.subject_name}</div>`;
                            });
                        }
                        html += '</div>';
                    }
                    
                    document.getElementById('userAnalysisContent').innerHTML = html;
                    
                    log(`✓ Analysis complete for user ${userId}`, 'success');
                    log(`Current: ${currentCount} assignments | Expected: ${expectedCount} | Missing: ${missing}`, missing > 0 ? 'warning' : 'success');
                } else {
                    log(`Error: ${response.error}`, 'error');
                }
            } catch (error) {
                log(`Failed: ${error.message}`, 'error');
            }
        }

        async function repairUser() {
            const userId = document.getElementById('specificUserId').value;
            if (!userId) {
                alert('Please enter a user ID');
                return;
            }
            
            if (!confirm(`Repair phase assignments for user ${userId}?`)) return;
            
            log(`Repairing user ${userId}...`, 'info');
            
            try {
                const response = await apiCall('run_migration', { dry_run: false, user_id: userId });
                if (response.success) {
                    const data = response.data;
                    
                    log(`✓ Repair complete for user ${userId}`, 'success');
                    log(`Inserted: ${data.inserted} | Skipped: ${data.skipped}`, 'info');
                    
                    if (data.details.length > 0) {
                        data.details.forEach(d => {
                            log(`  → Inserted: ${d.method === 'teaching_phases' ? `Phase ${d.phase}` : ''} Grade ${d.grade} → ${d.subject}`, 'success');
                        });
                    }
                    
                    if (data.errors.length > 0) {
                        data.errors.forEach(err => log(err, 'error'));
                    }
                    
                    // Re-analyze to show updated state
                    setTimeout(() => analyzeUser(), 1000);
                } else {
                    log(`Error: ${response.error}`, 'error');
                }
            } catch (error) {
                log(`Failed: ${error.message}`, 'error');
            }
        }

        async function getDiagnostics() {
            log('Running full system diagnostics...', 'info');
            
            try {
                const response = await apiCall('get_diagnostics');
                if (response.success) {
                    const data = response.data;
                    
                    // Display statistics
                    document.getElementById('statsSection').style.display = 'block';
                    const statsHtml = `
                        <div class="stat-card">
                            <span class="stat-number">${data.totals.total_users}</span>
                            <div class="stat-label">Total Users</div>
                        </div>
                        <div class="stat-card">
                            <span class="stat-number">${data.totals.total_assignments}</span>
                            <div class="stat-label">Total Assignments</div>
                        </div>
                        ${data.phases.map(p => `
                            <div class="stat-card">
                                <span class="stat-number">${p.user_count}</span>
                                <div class="stat-label">${p.phase}</div>
                            </div>
                        `).join('')}
                    `;
                    document.getElementById('statsContent').innerHTML = statsHtml;
                    
                    // Display issues
                    if (data.invalid_grades > 0 || data.missing_assignments.length > 0) {
                        document.getElementById('issuesSection').style.display = 'block';
                        let issuesHtml = '';
                        
                        if (data.invalid_grades > 0) {
                            issuesHtml += `
                                <div class="message warning">
                                    <span class="icon">⚠️</span>
                                    Found ${data.invalid_grades} invalid grade records (outside 0-12 range)
                                </div>
                            `;
                        }
                        
                        if (data.missing_assignments.length > 0) {
                            issuesHtml += `
                                <div class="message warning">
                                    <span class="icon">⚠️</span>
                                    Found ${data.missing_assignments.length} users with incomplete phase assignments
                                </div>
                                <ul class="user-list">
                                    ${data.missing_assignments.slice(0, 20).map(u => {
                                        let methodIndicator = '';
                                        const teachingPhases = u.teaching_phases ? JSON.parse(u.teaching_phases) : null;
                                        if (teachingPhases && Object.keys(teachingPhases).length > 0) {
                                            methodIndicator = '<span class="badge success">Teaching Phases</span>';
                                        } else {
                                            methodIndicator = '<span class="badge warning">Legacy</span>';
                                        }
                                        return `
                                        <li class="user-item">
                                            <div class="user-info">
                                                <div class="user-name">${u.name} (ID: ${u.id})</div>
                                                <div class="user-meta">
                                                    ${u.email} | Current: ${u.current_assignments} | Expected: ${u.expected_assignments} | Missing: ${u.expected_assignments - u.current_assignments}
                                                </div>
                                            </div>
                                            <div>
                                                ${methodIndicator}
                                                <span class="badge danger">${u.expected_assignments - u.current_assignments} missing</span>
                                            </div>
                                        </li>
                                    `;}).join('')}
                                </ul>
                            `;
                        }
                        
                        document.getElementById('issuesContent').innerHTML = issuesHtml;
                    }
                    
                    log(`✓ Diagnostics complete. Found ${data.totals.total_users} users with ${data.totals.total_assignments} assignments`, 'success');
                    log(`${data.invalid_grades} invalid grades, ${data.missing_assignments.length} users need repair`, data.missing_assignments.length > 0 ? 'warning' : 'info');
                } else {
                    log(`Error: ${response.error}`, 'error');
                }
            } catch (error) {
                log(`Failed: ${error.message}`, 'error');
            }
        }

        async function runMigration() {
            const dryRun = document.getElementById('dryRun').checked;
            log(`Starting bulk migration (${dryRun ? 'DRY RUN' : 'LIVE MODE'})...`, 'info');
            
            try {
                const response = await apiCall('run_migration', { dry_run: dryRun });
                if (response.success) {
                    const data = response.data;
                    
                    log(`✓ Migration complete`, 'success');
                    log(`Inserted: ${data.inserted} | Skipped: ${data.skipped}`, 'info');
                    log(`Affected users: ${Object.keys(data.users_affected).length}`, 'info');
                    
                    if (data.details.length > 0) {
                        log(`Details:`, 'info');
                        data.details.forEach(d => {
                            log(`  → User ${d.user_name} (ID: ${d.user_id}): ${d.method === 'teaching_phases' ? `Phase ${d.phase}` : ''} Grade ${d.grade} → ${d.subject}`, 'success');
                        });
                    }

                    if (data.warnings.length > 0) {
                        log(`${data.warnings.length} warnings occurred:`, 'warning');
                        data.warnings.forEach(w => log(w, 'warning'));
                    }
                    
                    if (data.errors.length > 0) {
                        log(`${data.errors.length} errors occurred:`, 'error');
                        data.errors.forEach(err => log(err, 'error'));
                    }
                    
                    if (!dryRun) {
                        setTimeout(() => getDiagnostics(), 1000);
                    }
                } else {
                    log(`Error: ${response.error}`, 'error');
                }
            } catch (error) {
                log(`Failed: ${error.message}`, 'error');
            }
        }

        async function fixInvalidGrades() {
            if (!confirm('This will fix or delete invalid grade records. Continue?')) return;
            
            log('Fixing invalid grades...', 'info');
            
            try {
                const response = await apiCall('fix_invalid_grades');
                if (response.success) {
                    const data = response.data;
                    
                    log(`✓ Fixed ${data.fixed} records, deleted ${data.deleted} records`, 'success');
                    data.users.forEach(u => {
                        log(`User ${u.id} (${u.name}): ${u.action}`, 'info');
                    });
                    
                    setTimeout(() => getDiagnostics(), 1000);
                } else {
                    log(`Error: ${response.error}`, 'error');
                }
            } catch (error) {
                log(`Failed: ${error.message}`, 'error');
            }
        }

        async function createBackup() {
            log('Creating backup...', 'info');
            
            try {
                const response = await apiCall('create_backup');
                if (response.success) {
                    const data = response.data;
                    log(`✓ Backup created: ${data.rows_backed_up} rows at ${data.timestamp}`, 'success');
                } else {
                    log(`Error: ${response.error}`, 'error');
                }
            } catch (error) {
                log(`Failed: ${error.message}`, 'error');
            }
        }

        async function restoreBackup() {
            if (!confirm('⚠️ This will restore the previous backup and ERASE current data. Continue?')) return;
            
            log('Restoring backup...', 'warning');
            
            try {
                const response = await apiCall('restore_backup');
                if (response.success) {
                    const data = response.data;
                    log(`✓ Backup restored: ${data.rows_restored} rows at ${data.timestamp}`, 'success');
                    setTimeout(() => getDiagnostics(), 1000);
                } else {
                    log(`Error: ${response.error}`, 'error');
                }
            } catch (error) {
                log(`Failed: ${error.message}`, 'error');
            }
        }

        // Auto-run diagnostics on load
        window.addEventListener('load', () => {
            log('🎯 TIP: Enter user ID 672 above and click "Analyze User" to diagnose why subjects aren\'t showing', 'info');
            setTimeout(() => getDiagnostics(), 800);
        });
    </script>
</body>
</html>
800);
        });
    </script>
</body>
</html>
