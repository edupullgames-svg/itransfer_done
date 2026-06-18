<?php
/**
 * Teaching Profile Service
 * Manages user teaching profiles with proper validation and conflict resolution
 */

class TeachingProfileService {
    private $pdo;
    private $auditLogger;
    
    // Phase-grade validation rules
    private const PHASE_GRADE_RANGES = [
        'Junior Primary' => [0, 1, 2, 3],
        'Upper Primary' => [4, 5, 6, 7],
        'Junior Secondary' => [8, 9, 10],
        'Senior Secondary' => [11, 12]
    ];
    
    public function __construct($pdo, $auditLogger = null) {
        $this->pdo = $pdo;
        $this->auditLogger = $auditLogger;
    }
    
    /**
     * Get teaching profile for a user
     */
    public function getProfile($userId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM user_teaching_profiles 
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($profile && $profile['secondary_phases']) {
            $profile['secondary_phases'] = json_decode($profile['secondary_phases'], true);
        }
        
        return $profile;
    }
    
    /**
     * Update teaching profile (user-initiated)
     */
    public function updateProfileByUser($userId, $data) {
        return $this->updateProfile($userId, $data, false);
    }
    
    /**
     * Update teaching profile (admin-initiated)
     */
    public function updateProfileByAdmin($userId, $data, $adminId) {
        return $this->updateProfile($userId, $data, true, $adminId);
    }
    
    /**
     * Internal update method with conflict detection
     */
    private function updateProfile($userId, $data, $isAdmin = false, $adminId = null) {
        // Validate input
        $errors = $this->validateProfileData($data);
        if (!empty($errors)) {
            throw new Exception('Validation errors: ' . implode(', ', $errors));
        }
        
        $this->pdo->beginTransaction();
        
        try {
            // Get current profile with lock
            $stmt = $this->pdo->prepare("
                SELECT * FROM user_teaching_profiles 
                WHERE user_id = ? 
                FOR UPDATE
            ");
            $stmt->execute([$userId]);
            $currentProfile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Check version for optimistic locking
            if ($currentProfile && isset($data['version'])) {
                if ($currentProfile['version'] != $data['version']) {
                    throw new Exception('Profile was modified by another process. Please reload and try again.');
                }
            }
            
            // Prepare update data
            $primaryPhase = $data['primary_phase'];
            $secondaryPhases = isset($data['secondary_phases']) ? json_encode($data['secondary_phases']) : null;
            $newVersion = ($currentProfile['version'] ?? 0) + 1;
            
            if ($currentProfile) {
                // Update existing profile
                $updateFields = [
                    'primary_phase = ?',
                    'secondary_phases = ?',
                    'version = ?',
                    'updated_at = NOW()'
                ];
                
                $params = [$primaryPhase, $secondaryPhases, $newVersion];
                
                if ($isAdmin) {
                    $updateFields[] = 'last_admin_edit = NOW()';
                    $updateFields[] = 'edited_by_admin_id = ?';
                    $params[] = $adminId;
                } else {
                    $updateFields[] = 'last_user_edit = NOW()';
                }
                
                if (isset($data['profile_status'])) {
                    $updateFields[] = 'profile_status = ?';
                    $params[] = $data['profile_status'];
                } elseif (!$isAdmin) {
                    $updateFields[] = 'profile_status = ?';
                    $params[] = 'complete';
                }
                
                if (isset($data['notes'])) {
                    $updateFields[] = 'notes = ?';
                    $params[] = $data['notes'];
                }
                
                $params[] = $userId;
                
                $sql = "UPDATE user_teaching_profiles SET " . implode(', ', $updateFields) . " WHERE user_id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                
            } else {
                // Insert new profile
                $stmt = $this->pdo->prepare("
                    INSERT INTO user_teaching_profiles 
                    (user_id, primary_phase, secondary_phases, profile_status, last_user_edit, last_admin_edit, edited_by_admin_id, version)
                    VALUES (?, ?, ?, ?, " . ($isAdmin ? 'NULL' : 'NOW()') . ", " . ($isAdmin ? 'NOW()' : 'NULL') . ", ?, 1)
                ");
                $stmt->execute([
                    $userId,
                    $primaryPhase,
                    $secondaryPhases,
                    $data['profile_status'] ?? 'complete',
                    $isAdmin ? $adminId : null
                ]);
            }
            
            // Rebuild user_phase_assignments from teaching_phases JSON
            $this->rebuildPhaseAssignments($userId, $data, $newVersion);
            
            // Log audit trail
            if ($this->auditLogger) {
                $this->auditLogger->log(
                    $isAdmin ? 'admin_profile_update' : 'user_profile_update',
                    'teaching_profile',
                    $userId,
                    [
                        'primary_phase' => $primaryPhase,
                        'has_secondary_phases' => !empty($data['secondary_phases']),
                        'version' => $newVersion,
                        'is_admin' => $isAdmin
                    ],
                    $isAdmin ? "Admin updated teaching profile" : "User updated teaching profile"
                );
            }
            
            $this->pdo->commit();
            
            // Queue match recalculation
            $this->queueMatchRecalculation($userId);
            
            return [
                'success' => true,
                'version' => $newVersion,
                'message' => 'Profile updated successfully'
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    /**
     * Rebuild user_phase_assignments from teaching_phases data
     */
    private function rebuildPhaseAssignments($userId, $data, $version) {
        // Delete old assignments
        $stmt = $this->pdo->prepare("DELETE FROM user_phase_assignments WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Get teaching phases data
        $teachingPhases = [];
        
        // If we have teaching_phases JSON (from user dashboard)
        if (isset($data['teaching_phases'])) {
            $teachingPhases = is_string($data['teaching_phases']) 
                ? json_decode($data['teaching_phases'], true) 
                : $data['teaching_phases'];
        }
        // If we have structured phase data (from admin interface)
        elseif (isset($data['phases'])) {
            $teachingPhases = $data['phases'];
        }
        
        if (empty($teachingPhases)) {
            return;
        }
        
        // Get subject mapping
        $stmt = $this->pdo->query("SELECT id, name FROM subjects");
        $subjectMap = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $subjectMap[strtolower(trim($row['name']))] = $row['id'];
        }
        
        // Insert new assignments
        $insertStmt = $this->pdo->prepare("
            INSERT INTO user_phase_assignments 
            (user_id, phase, grade_level, subject_id, is_primary_assignment, profile_version, sync_status)
            VALUES (?, ?, ?, ?, ?, ?, 'synced')
        ");
        
        $isPrimary = true;
        foreach ($teachingPhases as $phaseName => $phaseData) {
            if (!isset($phaseData['grades']) || !isset($phaseData['subjects'])) {
                continue;
            }
            
            $grades = is_array($phaseData['grades']) ? $phaseData['grades'] : [$phaseData['grades']];
            $subjects = is_array($phaseData['subjects']) ? $phaseData['subjects'] : [$phaseData['subjects']];
            
            // Parse grade numbers
            $gradeNumbers = [];
            foreach ($grades as $grade) {
                $gradeNum = is_numeric($grade) ? (int)$grade : (int)preg_replace('/[^0-9]/', '', $grade);
                if ($gradeNum >= 0 && $gradeNum <= 12) {
                    $gradeNumbers[] = $gradeNum;
                }
            }
            
            // Insert for each grade-subject combination
            foreach ($gradeNumbers as $gradeNum) {
                foreach ($subjects as $subjectName) {
                    $subjectKey = strtolower(trim($subjectName));
                    if (isset($subjectMap[$subjectKey])) {
                        $subjectId = $subjectMap[$subjectKey];
                        
                        try {
                            $insertStmt->execute([
                                $userId,
                                $phaseName,
                                $gradeNum,
                                $subjectId,
                                $isPrimary ? 1 : 0,
                                $version
                            ]);
                        } catch (PDOException $e) {
                            // Skip duplicates or invalid combinations
                            error_log("Could not insert phase assignment: " . $e->getMessage());
                        }
                    }
                }
            }
            
            $isPrimary = false; // Only first phase is primary
        }
    }
    
    /**
     * Validate profile data before saving
     */
    private function validateProfileData($data) {
        $errors = [];
        
        // Validate primary phase
        if (empty($data['primary_phase'])) {
            $errors[] = 'Primary teaching phase is required';
        } elseif (!isset(self::PHASE_GRADE_RANGES[$data['primary_phase']])) {
            $errors[] = 'Invalid primary phase: ' . $data['primary_phase'];
        }
        
        // Validate secondary phases
        if (isset($data['secondary_phases']) && !empty($data['secondary_phases'])) {
            if (!is_array($data['secondary_phases'])) {
                $errors[] = 'Secondary phases must be an array';
            } else {
                foreach ($data['secondary_phases'] as $phase) {
                    if (!isset(self::PHASE_GRADE_RANGES[$phase])) {
                        $errors[] = 'Invalid secondary phase: ' . $phase;
                    }
                }
            }
        }
        
        // Validate teaching_phases structure if provided
        if (isset($data['teaching_phases'])) {
            $phases = is_string($data['teaching_phases']) 
                ? json_decode($data['teaching_phases'], true) 
                : $data['teaching_phases'];
                
            if (!is_array($phases)) {
                $errors[] = 'Teaching phases must be an array';
            } else {
                foreach ($phases as $phaseName => $phaseData) {
                    // Validate phase name
                    if (!isset(self::PHASE_GRADE_RANGES[$phaseName])) {
                        $errors[] = "Invalid phase name: $phaseName";
                        continue;
                    }
                    
                    // Validate grades are within phase range
                    if (isset($phaseData['grades'])) {
                        $validGrades = self::PHASE_GRADE_RANGES[$phaseName];
                        $grades = is_array($phaseData['grades']) ? $phaseData['grades'] : [$phaseData['grades']];
                        
                        foreach ($grades as $grade) {
                            $gradeNum = is_numeric($grade) ? (int)$grade : (int)preg_replace('/[^0-9]/', '', $grade);
                            if (!in_array($gradeNum, $validGrades)) {
                                $errors[] = "Grade $gradeNum is not valid for $phaseName";
                            }
                        }
                    }
                    
                    // Validate subjects exist
                    if (isset($phaseData['subjects']) && empty($phaseData['subjects'])) {
                        $errors[] = "At least one subject is required for $phaseName";
                    }
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Get all phases for a user (primary + secondary)
     */
    public function getUserPhases($userId) {
        $profile = $this->getProfile($userId);
        if (!$profile) {
            return [];
        }
        
        $phases = [$profile['primary_phase']];
        if (!empty($profile['secondary_phases'])) {
            $phases = array_merge($phases, $profile['secondary_phases']);
        }
        
        return array_unique($phases);
    }
    
    /**
     * Queue background match recalculation
     */
    private function queueMatchRecalculation($userId) {
        $scriptPath = __DIR__ . '/../scripts/calculate-matches.php';
        if (file_exists($scriptPath)) {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                @pclose(@popen("start /B php \"$scriptPath\" $userId > NUL 2>&1", "r"));
            } else {
                @exec("php \"$scriptPath\" $userId > /dev/null 2>&1 &");
            }
        }
    }
    
    /**
     * Get profile statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Status distribution
        $stmt = $this->pdo->query("
            SELECT profile_status, COUNT(*) as count 
            FROM user_teaching_profiles 
            GROUP BY profile_status
        ");
        $stats['by_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Primary phase distribution
        $stmt = $this->pdo->query("
            SELECT primary_phase, COUNT(*) as count 
            FROM user_teaching_profiles 
            GROUP BY primary_phase
        ");
        $stats['by_phase'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Multi-phase users
        $stmt = $this->pdo->query("
            SELECT COUNT(*) 
            FROM user_teaching_profiles 
            WHERE secondary_phases IS NOT NULL 
            AND secondary_phases != 'null' 
            AND secondary_phases != '[]'
        ");
        $stats['multi_phase_count'] = $stmt->fetchColumn();
        
        return $stats;
    }
}
