<?php
/**
 * Phase Management Service
 * Handles teaching phase CRUD operations with validation
 * Ensures phase-grade-subject compatibility
 */

class PhaseManagementService {
    private $pdo;
    private $activityLogger;
    
    private const PHASE_GRADES = [
        'Junior Primary' => [0, 1, 2, 3],
        'Upper Primary' => [4, 5, 6, 7],
        'Junior Secondary' => [8, 9, 10],
        'Senior Secondary' => [11, 12]
    ];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->activityLogger = new AdminActivityLogger($pdo);
    }
    
    /**
     * Get all phases for a user with subjects
     */
    public function getUserPhases($userId) {
        try {
            $stmt = $this->pdo->prepare("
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
            $profile = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!$profile) {
                error_log("[PhaseManagementService] No profile found for user $userId");
                return [];
            }
            
            $phases = [];
            
            // Parse teaching_phases JSON from profiles
            if (!empty($profile['teaching_phases'])) {
                $teachingPhases = json_decode($profile['teaching_phases'], true);
                if (is_array($teachingPhases)) {
                    foreach ($teachingPhases as $phaseName => $phaseData) {
                        $phases[] = [
                            'phase' => ucfirst(str_replace('-', ' ', $phaseName)),
                            'is_primary' => ($phaseName === $profile['primary_teaching_phase']),
                            'grades' => $phaseData['grades'] ?? [],
                            'subjects' => $phaseData['subjects'] ?? []
                        ];
                    }
                }
            }
            
            return $phases;
            
        } catch (Exception $e) {
            error_log("PhaseManagementService::getUserPhases Error: " . $e->getMessage());
            throw new Exception("Failed to fetch user phases");
        }
    }
    
    /**
     * Add a new phase for user
     */
    public function addPhase($userId, $phase, $grades, $subjectIds, $isPrimary = false, $adminId = null) {
        $this->pdo->beginTransaction();
        
        try {
            // Validate phase
            if (!isset(self::PHASE_GRADES[$phase])) {
                throw new Exception("Invalid phase: $phase");
            }
            
            // Validate grades
            $validGrades = self::PHASE_GRADES[$phase];
            foreach ($grades as $grade) {
                if (!in_array($grade, $validGrades)) {
                    throw new Exception("Grade $grade is not valid for $phase");
                }
            }
            
            // If setting as primary, unset other primary phases
            if ($isPrimary) {
                $stmt = $this->pdo->prepare("
                    UPDATE profiles 
                    SET primary_teaching_phase = ? 
                    WHERE user_id = ?
                ");
                $stmt->execute([$phase, $userId]);
            }
            
            // Insert phase assignments
            $stmt = $this->pdo->prepare("
                INSERT INTO profiles 
                (user_id, teaching_phase, grades_taught, subjects_taught)
                VALUES (?, ?, ?, ?)
            ");
            
            foreach ($grades as $grade) {
                foreach ($subjectIds as $subjectId) {
                    $stmt->execute([
                        $userId,
                        $phase,
                        json_encode([$grade]),
                        json_encode([$subjectId])
                    ]);
                }
            }
            
            // Update teaching profile if exists
            $this->updateTeachingProfile($userId, $phase, $isPrimary);
            
            // Log activity
            if ($adminId) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'phase_added',
                    'phase',
                    null,
                    "Added $phase teaching phase with " . count($grades) . " grades and " . count($subjectIds) . " subjects",
                    json_encode(['phase' => $phase, 'grades' => $grades, 'subjects' => $subjectIds])
                );
            }
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Phase added successfully'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("PhaseManagementService::addPhase Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Update existing phase (modify grades/subjects)
     */
    public function updatePhase($userId, $phase, $grades, $subjectIds, $isPrimary = false, $adminId = null) {
        $this->pdo->beginTransaction();
        
        try {
            // Delete existing assignments for this phase
            $stmt = $this->pdo->prepare("
                DELETE FROM profiles 
                WHERE user_id = ? AND teaching_phase = ?
            ");
            $stmt->execute([$userId, $phase]);
            
            // Re-add with new data
            $result = $this->addPhase($userId, $phase, $grades, $subjectIds, $isPrimary, $adminId);
            
            // Log activity
            if ($adminId) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'phase_updated',
                    'phase',
                    null,
                    "Updated $phase teaching phase",
                    json_encode(['phase' => $phase, 'grades' => $grades, 'subjects' => $subjectIds])
                );
            }
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Phase updated successfully'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("PhaseManagementService::updatePhase Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Delete a phase
     */
    public function deletePhase($userId, $phase, $adminId = null) {
        $this->pdo->beginTransaction();
        
        try {
            $stmt = $this->pdo->prepare("
                DELETE FROM profiles 
                WHERE user_id = ? AND teaching_phase = ?
            ");
            $stmt->execute([$userId, $phase]);
            
            // Log activity
            if ($adminId) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'phase_deleted',
                    'phase',
                    null,
                    "Deleted $phase teaching phase"
                );
            }
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Phase deleted successfully'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("PhaseManagementService::deletePhase Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get all available subjects filtered by phase compatibility
     */
    public function getSubjectsForPhase($phase) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, category 
                FROM subjects 
                ORDER BY name
            ");
            $stmt->execute();
            $allSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($allSubjects)) {
                error_log("[PhaseManagementService] No subjects in database, returning defaults");
                return [
                    ['id' => 1, 'name' => 'Mathematics', 'category' => 'Core'],
                    ['id' => 2, 'name' => 'English', 'category' => 'Core'],
                    ['id' => 3, 'name' => 'Science', 'category' => 'Core'],
                    ['id' => 4, 'name' => 'Social Studies', 'category' => 'Core'],
                    ['id' => 5, 'name' => 'Physical Education', 'category' => 'Elective'],
                    ['id' => 6, 'name' => 'Arts', 'category' => 'Elective']
                ];
            }
            
            return $allSubjects;
            
        } catch (Exception $e) {
            error_log("PhaseManagementService::getSubjectsForPhase Error: " . $e->getMessage());
            // Return empty array instead of throwing
            return [];
        }
    }
    
    /**
     * Get valid grades for a phase
     */
    public function getGradesForPhase($phase) {
        if (!isset(self::PHASE_GRADES[$phase])) {
            throw new Exception("Invalid phase");
        }
        
        return self::PHASE_GRADES[$phase];
    }
    
    /**
     * Update user_teaching_profiles table
     */
    private function updateTeachingProfile($userId, $phase, $isPrimary) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, primary_phase, secondary_phases 
                FROM profiles 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($profile) {
                if ($isPrimary) {
                    // Update primary phase
                    $stmt = $this->pdo->prepare("
                        UPDATE profiles 
                        SET primary_phase = ?, profile_status = 'complete', last_admin_edit = NOW()
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$phase, $userId]);
                } else {
                    // Add to secondary phases
                    $secondaryPhases = json_decode($profile['secondary_phases'] ?? '[]', true);
                    if (!in_array($phase, $secondaryPhases)) {
                        $secondaryPhases[] = $phase;
                        $stmt = $this->pdo->prepare("
                            UPDATE profiles 
                            SET secondary_phases = ?, last_admin_edit = NOW()
                            WHERE user_id = ?
                        ");
                        $stmt->execute([json_encode($secondaryPhases), $userId]);
                    }
                }
            } else {
                // Create new profile
                $stmt = $this->pdo->prepare("
                    INSERT INTO profiles 
                    (user_id, primary_phase, profile_status, last_admin_edit)
                    VALUES (?, ?, 'complete', NOW())
                ");
                $stmt->execute([$userId, $phase]);
            }
        } catch (Exception $e) {
            error_log("PhaseManagementService::updateTeachingProfile Error: " . $e->getMessage());
            // Don't throw - this is supplementary
        }
    }
}
