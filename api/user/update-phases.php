<?php
/**
 * Update User Teaching Phases API
 * Completely rewritten with simplified logic and comprehensive error handling
 */

ini_set('memory_limit', '256M');
ini_set('max_execution_time', '120');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

ob_start();

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    
    error_log("=== UPDATE PHASES API START ===");
    error_log("Request Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'NONE'));
    error_log("POST data: " . print_r($_POST, true));
    error_log("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'NONE'));
    
    if (!Auth::check()) {
        throw new Exception('You must be logged in to update teaching phases', 401);
    }
    
    $userId = Auth::id();
    $user = Auth::user();
    $userRole = strtolower($user['role'] ?? '');
    
    error_log("User authenticated: ID=$userId, Role=$userRole");
    
    if (!in_array($userRole, ['teacher', 'hod', 'principal'])) {
        throw new Exception('Only educators can update teaching phases', 403);
    }
    
    $requiredTables = ['user_grades', 'user_subjects', 'profiles', 'user_phase_assignments', 'subjects'];
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        $check = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($check->rowCount() === 0) {
            $missingTables[] = $table;
        }
    }
    
    if (!empty($missingTables)) {
        $migrationUrl = BASE_PATH . "/scripts/install-migrations.php?token=iTransfer2025Migrate!";
        throw new Exception("Required database tables are missing: " . implode(', ', $missingTables) . ". Please run migrations at: $migrationUrl", 500);
    }
    
    error_log("All required tables exist");
    
    $primaryPhase = $_POST['primary_phase'] ?? '';
    $teachingPhasesJson = $_POST['teaching_phases'] ?? '{}';
    $gradesJson = $_POST['grades'] ?? '[]';
    
    error_log("Raw inputs - Primary: $primaryPhase, Phases: $teachingPhasesJson, Grades: $gradesJson");
    
    if (empty($primaryPhase)) {
        throw new Exception('Primary teaching phase is required. Please select your main teaching phase.', 400);
    }
    
    $teachingPhases = json_decode($teachingPhasesJson, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid teaching phases format: ' . json_last_error_msg(), 400);
    }
    
    $grades = json_decode($gradesJson, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid grades format: ' . json_last_error_msg(), 400);
    }
    
    if (empty($grades) || !is_array($grades)) {
        throw new Exception('Please select at least one grade level you teach.', 400);
    }
    
    error_log("Parsed successfully - " . count($teachingPhases) . " phases, " . count($grades) . " grades");
    
    $allSubjects = [];
    foreach ($teachingPhases as $phase => $data) {
        if (isset($data['subjects']) && is_array($data['subjects'])) {
            foreach ($data['subjects'] as $subject) {
                $subject = trim($subject);
                if (!empty($subject) && !in_array($subject, $allSubjects)) {
                    $allSubjects[] = $subject;
                }
            }
        }
    }
    
    error_log("Collected " . count($allSubjects) . " unique subjects: " . implode(', ', $allSubjects));
    
    if (empty($allSubjects)) {
        throw new Exception('Please select at least one subject for your teaching phases.', 400);
    }
    
    $stmt = $pdo->query("SELECT id, name FROM subjects");
    $subjectMap = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $subjectMap[strtolower(trim($row['name']))] = $row['id'];
    }
    error_log("Loaded " . count($subjectMap) . " subjects from database");
    
    $pdo->beginTransaction();
    error_log("Transaction started");
    
    try {
        $stmt = $pdo->prepare("DELETE FROM user_grades WHERE user_id = ?");
        $stmt->execute([$userId]);
        $deletedGrades = $stmt->rowCount();
        error_log("Deleted $deletedGrades old grade records");
        
        $stmt = $pdo->prepare("INSERT INTO user_grades (user_id, grade_level) VALUES (?, ?)");
        $insertedGrades = 0;
        foreach ($grades as $grade) {
            $gradeNum = (int)$grade;
            if ($gradeNum >= 1 && $gradeNum <= 12) {
                $stmt->execute([$userId, $gradeNum]);
                $insertedGrades++;
            }
        }
        error_log("Inserted $insertedGrades new grade records");
        
        $stmt = $pdo->prepare("DELETE FROM user_subjects WHERE user_id = ?");
        $stmt->execute([$userId]);
        $deletedSubjects = $stmt->rowCount();
        error_log("Deleted $deletedSubjects old subject records");
        
        $stmt = $pdo->prepare("INSERT INTO user_subjects (user_id, subject_id) VALUES (?, ?)");
        $insertedSubjects = 0;
        $missingSubjects = [];
        
        foreach ($allSubjects as $subjectName) {
            $subjectKey = strtolower(trim($subjectName));
            if (isset($subjectMap[$subjectKey])) {
                $subjectId = $subjectMap[$subjectKey];
                $stmt->execute([$userId, $subjectId]);
                $insertedSubjects++;
                error_log("Inserted subject: $subjectName (ID: $subjectId)");
            } else {
                $missingSubjects[] = $subjectName;
                error_log("WARNING: Subject not found in database: $subjectName");
            }
        }
        error_log("Inserted $insertedSubjects new subject records");
        
        $stmt = $pdo->prepare("
            INSERT INTO profiles (user_id, primary_teaching_phase, teaching_phases, updated_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
                primary_teaching_phase = VALUES(primary_teaching_phase),
                teaching_phases = VALUES(teaching_phases),
                updated_at = NOW()
        ");
        $stmt->execute([$userId, $primaryPhase, $teachingPhasesJson]);
        $profileUpdated = $stmt->rowCount();
        error_log("Profile updated (rows affected: $profileUpdated)");
        
        $stmt = $pdo->prepare("DELETE FROM user_phase_assignments WHERE user_id = ?");
        $stmt->execute([$userId]);
        $deletedAssignments = $stmt->rowCount();
        error_log("Deleted $deletedAssignments old phase assignments");
        
        $stmt = $pdo->prepare("
            INSERT INTO user_phase_assignments (user_id, phase, grade_level, subject_id)
            VALUES (?, ?, ?, ?)
        ");
        $insertedAssignments = 0;
        
        foreach ($teachingPhases as $phaseName => $phaseData) {
            if (!isset($phaseData['subjects']) || !isset($phaseData['grades'])) {
                error_log("Skipping phase $phaseName: missing subjects or grades");
                continue;
            }
            
            $phaseSubjects = is_array($phaseData['subjects']) ? $phaseData['subjects'] : [$phaseData['subjects']];
            $phaseGrades = is_array($phaseData['grades']) ? $phaseData['grades'] : [$phaseData['grades']];
            
            $gradeNumbers = [];
            foreach ($phaseGrades as $grade) {
                $gradeNum = (int)preg_replace('/[^0-9]/', '', $grade);
                if ($gradeNum >= 1 && $gradeNum <= 12) {
                    $gradeNumbers[] = $gradeNum;
                }
            }
            
            foreach ($gradeNumbers as $gradeNum) {
                foreach ($phaseSubjects as $subjectName) {
                    $subjectKey = strtolower(trim($subjectName));
                    if (isset($subjectMap[$subjectKey])) {
                        $subjectId = $subjectMap[$subjectKey];
                        $stmt->execute([$userId, $phaseName, $gradeNum, $subjectId]);
                        $insertedAssignments++;
                    }
                }
            }
        }
        error_log("Inserted $insertedAssignments new phase assignments");
        
        $pdo->commit();
        error_log("Transaction committed successfully");
        
        $scriptPath = __DIR__ . '/../../scripts/calculate-matches.php';
        if (file_exists($scriptPath)) {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                @pclose(@popen("start /B php \"$scriptPath\" > NUL 2>&1", "r"));
            } else {
                @exec("php \"$scriptPath\" > /dev/null 2>&1 &");
            }
            error_log("Background match recalculation triggered");
        }
        
        ob_end_clean();
        
        $response = [
            'success' => true,
            'message' => 'Teaching phases updated successfully!',
            'data' => [
                'grades_inserted' => $insertedGrades,
                'subjects_inserted' => $insertedSubjects,
                'assignments_created' => $insertedAssignments,
                'primary_phase' => $primaryPhase,
                'teaching_phases' => $teachingPhases
            ]
        ];
        
        if (!empty($missingSubjects)) {
            $response['warnings'] = [
                'Some subjects were not found in the database: ' . implode(', ', $missingSubjects)
            ];
        }
        
        error_log("SUCCESS: Phases updated for user $userId");
        echo json_encode($response);
        exit;
        
    } catch (PDOException $dbError) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            error_log("Transaction rolled back due to database error");
        }
        throw new Exception('Database error: ' . $dbError->getMessage(), 500);
    }
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
        error_log("Transaction rolled back in catch block");
    }
    
    error_log("ERROR in update-phases.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    ob_end_clean();
    
    $httpCode = method_exists($e, 'getCode') && $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
    http_response_code($httpCode);
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_code' => $httpCode,
        'debug' => [
            'user_id' => isset($userId) ? $userId : null,
            'primary_phase' => isset($primaryPhase) ? $primaryPhase : null,
            'file' => basename($e->getFile()),
            'line' => $e->getLine()
        ]
    ]);
    exit;
}
?>
