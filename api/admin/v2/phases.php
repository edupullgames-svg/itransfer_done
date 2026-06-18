<?php
/**
 * Phase Management API v2.0
 * Get, add, update, or delete teaching phases
 * Methods: GET, POST, PATCH, DELETE
 * 
 * Added match recalculation after phase updates
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/AdminActivityLogger.php';
require_once __DIR__ . '/../../../includes/AdvancedMatchingService.php';

header('Content-Type: application/json; charset=utf-8');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * New function to recalculate matches for a user after phase change
 */
function recalculateUserMatches($pdo, $userId) {
    try {
        $matchingService = new AdvancedMatchingService($pdo);
        
        // Get all users with active transfer requests to recalculate against
        $stmt = $pdo->prepare("
            SELECT DISTINCT u.id 
            FROM users u
            JOIN transfer_requests tr ON u.id = tr.user_id
            WHERE u.id != ? 
            AND u.status = 'active'
            AND tr.status = 'active'
            LIMIT 100
        ");
        $stmt->execute([$userId]);
        $candidates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $recalculatedCount = 0;
        foreach ($candidates as $candidateId) {
            $matchingService->calculateMatchScore($userId, $candidateId);
            $matchingService->calculateMatchScore($candidateId, $userId);
            $recalculatedCount++;
        }
        
        error_log("[Phases API] Recalculated {$recalculatedCount} matches for user {$userId}");
        return $recalculatedCount;
        
    } catch (Exception $e) {
        error_log("[Phases API] Match recalculation error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Update user_grades table to sync with teaching_phases
 */
function syncUserGrades($pdo, $userId, $teachingPhases) {
    try {
        // Delete existing grades
        $stmt = $pdo->prepare("DELETE FROM user_grades WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Insert new grades from all phases
        $allGrades = [];
        foreach ($teachingPhases as $phaseKey => $phaseData) {
            if (isset($phaseData['grades']) && is_array($phaseData['grades'])) {
                foreach ($phaseData['grades'] as $grade) {
                    $allGrades[$grade] = true; // Use as set to avoid duplicates
                }
            }
        }
        
        if (!empty($allGrades)) {
            $stmt = $pdo->prepare("INSERT INTO user_grades (user_id, grade_level) VALUES (?, ?)");
            foreach (array_keys($allGrades) as $grade) {
                $stmt->execute([$userId, $grade]);
            }
        }
        
        error_log("[Phases API] Synced " . count($allGrades) . " grades for user {$userId}");
        return count($allGrades);
        
    } catch (Exception $e) {
        error_log("[Phases API] Grade sync error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Update user_subjects table to sync with teaching_phases
 */
function syncUserSubjects($pdo, $userId, $teachingPhases) {
    try {
        // Delete existing subjects
        $stmt = $pdo->prepare("DELETE FROM user_subjects WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Insert new subjects from all phases
        $allSubjects = [];
        foreach ($teachingPhases as $phaseKey => $phaseData) {
            if (isset($phaseData['subjects']) && is_array($phaseData['subjects'])) {
                foreach ($phaseData['subjects'] as $subject) {
                    $subjectId = $subject['id'] ?? $subject['subject_id'] ?? null;
                    if ($subjectId) {
                        $allSubjects[$subjectId] = true;
                    }
                }
            }
        }
        
        if (!empty($allSubjects)) {
            $stmt = $pdo->prepare("INSERT INTO user_subjects (user_id, subject_id) VALUES (?, ?)");
            foreach (array_keys($allSubjects) as $subjectId) {
                $stmt->execute([$userId, $subjectId]);
            }
        }
        
        error_log("[Phases API] Synced " . count($allSubjects) . " subjects for user {$userId}");
        return count($allSubjects);
        
    } catch (Exception $e) {
        error_log("[Phases API] Subject sync error: " . $e->getMessage());
        return 0;
    }
}

try {
    $admin = requireAdminAccess();
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $userId = $_GET['user_id'] ?? $input['user_id'] ?? null;
    
    if (!$userId) {
        error_log("Phases API Error: User ID missing. Method: $method, GET: " . json_encode($_GET) . ", Input: " . json_encode($input));
        jsonResponse(false, 'User ID required', [], 400);
    }
    
    if (!is_numeric($userId) || $userId <= 0) {
        error_log("Phases API Error: Invalid user ID provided: $userId");
        jsonResponse(false, 'Invalid User ID', [], 400);
    }
    
    switch ($method) {
        case 'GET':
            // Get all phases for user
            $stmt = $pdo->prepare("
                SELECT 
                    teaching_phase,
                    primary_teaching_phase,
                    teaching_phases,
                    subjects_taught,
                    grades_taught
                FROM profiles
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $phases = [];
            if ($profile && !empty($profile['teaching_phases'])) {
                $teachingPhases = json_decode($profile['teaching_phases'], true);
                if (is_array($teachingPhases)) {
                    foreach ($teachingPhases as $phaseName => $phaseData) {
                        $phases[] = [
                            'phase_name' => ucfirst(str_replace('-', ' ', $phaseName)),
                            'phase_key' => $phaseName,
                            'is_primary' => ($phaseName === $profile['primary_teaching_phase']),
                            'grades' => $phaseData['grades'] ?? [],
                            'subjects' => $phaseData['subjects'] ?? []
                        ];
                    }
                }
            }
            
            jsonResponse(true, 'Phases fetched successfully', ['phases' => $phases]);
            break;
            
        case 'POST':
            // Add new phase
            if (!isset($input['phase']) || !isset($input['grades']) || !isset($input['subject_ids'])) {
                jsonResponse(false, 'Phase name, grades, and subjects required', [], 400);
            }
            
            $phaseName = $input['phase'];
            $phaseKey = strtolower(str_replace(' ', '-', $phaseName));
            $grades = $input['grades'];
            $subjectIds = $input['subject_ids'];
            $isPrimary = $input['is_primary'] ?? false;
            
            // Fetch current teaching_phases JSON
            $stmt = $pdo->prepare("SELECT teaching_phases, primary_teaching_phase FROM profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $teachingPhases = $profile && $profile['teaching_phases'] ? json_decode($profile['teaching_phases'], true) : [];
            
            $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
            $stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE id IN ($placeholders)");
            $stmt->execute($subjectIds);
            $subjectDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $subjectsArray = [];
            foreach ($subjectDetails as $subject) {
                $subjectsArray[] = [
                    'id' => (int)$subject['id'],
                    'subject_id' => (int)$subject['id'],
                    'name' => $subject['name'],
                    'subject_name' => $subject['name']
                ];
            }
            
            // Add new phase
            $teachingPhases[$phaseKey] = [
                'grades' => $grades,
                'subjects' => $subjectsArray
            ];
            
            // Update teaching_phases JSON
            $stmt = $pdo->prepare("UPDATE profiles SET teaching_phases = ? WHERE user_id = ?");
            $stmt->execute([json_encode($teachingPhases), $userId]);
            
            // Update primary phase if needed
            if ($isPrimary) {
                $stmt = $pdo->prepare("UPDATE profiles SET primary_teaching_phase = ? WHERE user_id = ?");
                $stmt->execute([$phaseKey, $userId]);
            }
            
            syncUserGrades($pdo, $userId, $teachingPhases);
            syncUserSubjects($pdo, $userId, $teachingPhases);
            
            $matchesRecalculated = recalculateUserMatches($pdo, $userId);
            
            // Log activity
            $activityLogger = new AdminActivityLogger($pdo);
            $activityLogger->log(
                $admin['id'],
                $userId,
                'phase_added',
                'phase',
                null,
                "Admin added $phaseName teaching phase (recalculated $matchesRecalculated matches)",
                json_encode(['phase' => $phaseName, 'grades' => $grades, 'subjects' => count($subjectIds)])
            );
            
            jsonResponse(true, 'Phase added successfully', [
                'matches_recalculated' => $matchesRecalculated
            ]);
            break;
            
        case 'PATCH':
        case 'PUT':
            // Update existing phase
            if (!isset($input['phase']) || !isset($input['grades']) || !isset($input['subject_ids'])) {
                jsonResponse(false, 'Phase name, grades, and subjects required', [], 400);
            }
            
            $phaseName = $input['phase'];
            $phaseKey = $input['phase_key'] ?? strtolower(str_replace(' ', '-', $phaseName));
            $grades = $input['grades'];
            $subjectIds = $input['subject_ids'];
            $isPrimary = $input['is_primary'] ?? false;
            
            // Fetch current teaching_phases JSON
            $stmt = $pdo->prepare("SELECT teaching_phases, primary_teaching_phase FROM profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $teachingPhases = $profile && $profile['teaching_phases'] ? json_decode($profile['teaching_phases'], true) : [];
            
            $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
            $stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE id IN ($placeholders)");
            $stmt->execute($subjectIds);
            $subjectDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $subjectsArray = [];
            foreach ($subjectDetails as $subject) {
                $subjectsArray[] = [
                    'id' => (int)$subject['id'],
                    'subject_id' => (int)$subject['id'],
                    'name' => $subject['name'],
                    'subject_name' => $subject['name']
                ];
            }
            
            $teachingPhases[$phaseKey] = [
                'grades' => $grades,
                'subjects' => $subjectsArray
            ];
            
            // Update teaching_phases JSON
            $stmt = $pdo->prepare("UPDATE profiles SET teaching_phases = ? WHERE user_id = ?");
            $stmt->execute([json_encode($teachingPhases), $userId]);
            
            // Update primary phase if needed
            if ($isPrimary) {
                $stmt = $pdo->prepare("UPDATE profiles SET primary_teaching_phase = ? WHERE user_id = ?");
                $stmt->execute([$phaseKey, $userId]);
            } elseif ($profile['primary_teaching_phase'] === $phaseKey) {
                // If unchecking primary, clear it
                $stmt = $pdo->prepare("UPDATE profiles SET primary_teaching_phase = NULL WHERE user_id = ?");
                $stmt->execute([$userId]);
            }
            
            syncUserGrades($pdo, $userId, $teachingPhases);
            syncUserSubjects($pdo, $userId, $teachingPhases);
            
            $matchesRecalculated = recalculateUserMatches($pdo, $userId);
            
            // Log activity
            $activityLogger = new AdminActivityLogger($pdo);
            $activityLogger->log(
                $admin['id'],
                $userId,
                'phase_updated',
                'phase',
                null,
                "Admin updated $phaseName teaching phase (recalculated $matchesRecalculated matches)",
                json_encode(['phase' => $phaseName, 'grades' => $grades, 'subjects' => count($subjectIds)])
            );
            
            jsonResponse(true, 'Phase updated successfully', [
                'matches_recalculated' => $matchesRecalculated
            ]);
            break;
            
        case 'DELETE':
            // Delete phase
            $phaseToDelete = $input['phase_key'] ?? $input['phase'] ?? $input['phase_id'] ?? null;
            
            if (!$phaseToDelete) {
                error_log("Phases DELETE: Missing phase identifier. Received: " . json_encode($input));
                jsonResponse(false, 'Phase key required', [], 400);
            }
            
            $phaseKey = is_string($phaseToDelete) && strpos($phaseToDelete, '-') !== false 
                ? $phaseToDelete 
                : strtolower(str_replace(' ', '-', $phaseToDelete));
            
            // Fetch current teaching_phases JSON
            $stmt = $pdo->prepare("SELECT teaching_phases FROM profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $teachingPhases = $profile && $profile['teaching_phases'] ? json_decode($profile['teaching_phases'], true) : [];
            
            if (isset($teachingPhases[$phaseKey])) {
                unset($teachingPhases[$phaseKey]);
                
                // Update teaching_phases JSON
                $stmt = $pdo->prepare("UPDATE profiles SET teaching_phases = ? WHERE user_id = ?");
                $stmt->execute([json_encode($teachingPhases), $userId]);
                
                syncUserGrades($pdo, $userId, $teachingPhases);
                syncUserSubjects($pdo, $userId, $teachingPhases);
                
                $matchesRecalculated = recalculateUserMatches($pdo, $userId);
                
                // Log activity
                $activityLogger = new AdminActivityLogger($pdo);
                $activityLogger->log(
                    $admin['id'],
                    $userId,
                    'phase_deleted',
                    'phase',
                    null,
                    "Admin deleted $phaseKey teaching phase (recalculated $matchesRecalculated matches)",
                    null
                );
                
                jsonResponse(true, 'Phase deleted successfully', [
                    'matches_recalculated' => $matchesRecalculated
                ]);
            } else {
                error_log("Phases DELETE: Phase key '$phaseKey' not found in profile. Available: " . implode(', ', array_keys($teachingPhases)));
                jsonResponse(false, 'Phase not found', [], 404);
            }
            break;
            
        default:
            jsonResponse(false, 'Method not allowed', [], 405);
    }
    
} catch (Exception $e) {
    error_log("Phases API Error: " . $e->getMessage());
    jsonResponse(false, $e->getMessage(), [], 500);
}
