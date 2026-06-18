<?php
/**
 * Unified Onboarding Save API
 * FIXED: Updates both profile_picture_url AND avatar_url, syncs session properly
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PhaseSyncService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$step = isset($_POST['step']) ? (int)$_POST['step'] : 0;

try {
    $pdo->beginTransaction();
    
    // Ensure profile exists
    $stmt = $pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        // Create profile with FK checks disabled
        $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
        $stmt = $pdo->prepare("INSERT INTO profiles (user_id, created_at) VALUES (?, NOW())");
        $stmt->execute([$userId]);
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    }
    
    // Step 2: Current Position
    if ($step == 2) {
        if (!empty($_POST['current_region_id'])) {
            $regionId = (int)$_POST['current_region_id'];
            $pdo->prepare("UPDATE profiles SET current_region_id = ? WHERE user_id = ?")->execute([$regionId, $userId]);
            $pdo->prepare("UPDATE users SET current_region_id = ? WHERE id = ?")->execute([$regionId, $userId]);
        }
        
        if (!empty($_POST['current_circuit_id'])) {
            $circuitId = (int)$_POST['current_circuit_id'];
            $pdo->prepare("UPDATE profiles SET current_circuit_id = ? WHERE user_id = ?")->execute([$circuitId, $userId]);
            $pdo->prepare("UPDATE users SET current_circuit_id = ? WHERE id = ?")->execute([$circuitId, $userId]);
        }
        
        if (!empty($_POST['current_school_id'])) {
            $schoolId = (int)$_POST['current_school_id'];
            $pdo->prepare("UPDATE profiles SET current_school_id = ? WHERE user_id = ?")->execute([$schoolId, $userId]);
            $pdo->prepare("UPDATE users SET current_school_id = ? WHERE id = ?")->execute([$schoolId, $userId]);
        }
        
        
        if (!empty($_POST['qualification'])) {
            $qualification = trim($_POST['qualification']);
            $pdo->prepare("UPDATE profiles SET qualification = ? WHERE user_id = ?")->execute([$qualification, $userId]);
        }
        
        if (!empty($_POST['teaching_phase'])) {
            $teachingPhase = trim($_POST['teaching_phase']);
            $pdo->prepare("UPDATE profiles SET teaching_phase = ? WHERE user_id = ?")->execute([$teachingPhase, $userId]);
        }
        
        if (isset($_POST['years_experience'])) {
            $yearsExperience = (int)$_POST['years_experience'];
            $pdo->prepare("UPDATE profiles SET years_experience = ? WHERE user_id = ?")->execute([$yearsExperience, $userId]);
        }
    }
    
    // Step 3: Teaching Phase, Subjects, Grades
    if ($step == 3) {
        // Save primary teaching phase
        if (!empty($_POST['primary_teaching_phase'])) {
            $primaryPhase = trim($_POST['primary_teaching_phase']);
            $pdo->prepare("UPDATE profiles SET primary_teaching_phase = ?, teaching_phase = ? WHERE user_id = ?")
                ->execute([$primaryPhase, $primaryPhase, $userId]);
        }
        
        // Save teaching phases JSON
        if (!empty($_POST['teaching_phases'])) {
            $teachingPhasesJson = $_POST['teaching_phases']; // Already JSON string from frontend
            $pdo->prepare("UPDATE profiles SET teaching_phases = ? WHERE user_id = ?")
                ->execute([$teachingPhasesJson, $userId]);
            
            // Also extract and save subjects_taught and grades_taught for backwards compatibility
            $phasesData = json_decode($teachingPhasesJson, true);
            $allSubjects = [];
            $allGrades = [];
            
            foreach ($phasesData as $phase => $data) {
                if (isset($data['subjects'])) {
                    $allSubjects = array_merge($allSubjects, $data['subjects']);
                }
                if (isset($data['grades'])) {
                    $allGrades = array_merge($allGrades, $data['grades']);
                }
            }
            
            $allSubjects = array_unique($allSubjects);
            $allGrades = array_unique($allGrades);
            
            $pdo->prepare("UPDATE profiles SET subjects_taught = ?, grades_taught = ? WHERE user_id = ?")
                ->execute([implode(',', $allSubjects), implode(',', $allGrades), $userId]);

            // CRITICAL: rebuild the normalized matching tables (user_phase_assignments,
            // user_subjects, user_grades) from the authoritative teaching_phases JSON.
            // This is what was missing before - the JSON was saved but the matchable
            // records were never generated, so 324 educators had no phase assignments
            // and matched on incomplete/legacy data. We run inside the existing
            // transaction (manageTransaction = false) so it commits atomically below.
            try {
                $phaseSync = new PhaseSyncService($pdo);
                $phaseSync->syncFromJson($userId, $teachingPhasesJson, $primaryPhase ?? null, false);
            } catch (Exception $syncError) {
                // Surface the failure so the whole step rolls back rather than leaving
                // the profile JSON and the normalized tables out of sync.
                error_log("Onboarding phase sync failed for user {$userId}: " . $syncError->getMessage());
                throw $syncError;
            }
        }
        
        // Legacy single-phase support (keep for backwards compatibility)
        if (!empty($_POST['subjects_taught'])) {
            $subjects = trim($_POST['subjects_taught']);
            $pdo->prepare("UPDATE profiles SET subjects_taught = ? WHERE user_id = ?")->execute([$subjects, $userId]);
        }
        
        if (!empty($_POST['grades_taught'])) {
            $grades = trim($_POST['grades_taught']);
            $pdo->prepare("UPDATE profiles SET grades_taught = ? WHERE user_id = ?")->execute([$grades, $userId]);
        }
    }
    
    // Step 4: Desired Regions + Complete Onboarding
    if ($step == 4) {
        if (!empty($_POST['desired_regions'])) {
            $regions = trim($_POST['desired_regions']);
            $pdo->prepare("UPDATE profiles SET preferred_regions = ? WHERE user_id = ?")->execute([$regions, $userId]);
        }
        
        if (!empty($_POST['complete_onboarding'])) {
            $pdo->prepare("UPDATE users SET onboarding_completed = 1, updated_at = NOW() WHERE id = ?")->execute([$userId]);
            $_SESSION['onboarding_completed'] = 1;
            
            // Sync to session user object if exists
            if (isset($_SESSION['user'])) {
                $_SESSION['user']['onboarding_completed'] = 1;
            }
        }
    }
    
    // Step 5: Profile Picture & Bio (kept for backward compatibility if needed)
    if ($step == 5) {
        $avatarUrl = null;
        
        $fileInputNames = ['profile_picture', 'avatar', 'image'];
        $uploadedFile = null;
        
        foreach ($fileInputNames as $fieldName) {
            if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
                $uploadedFile = $_FILES[$fieldName];
                break;
            }
        }
        
        if ($uploadedFile) {
            $uploadDir = __DIR__ . '/../../assets/uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileInfo = pathinfo($uploadedFile['name']);
            $extension = strtolower($fileInfo['extension'] ?? 'jpg');
            
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $fileName = 'avatar_' . $userId . '_' . time() . '.' . $extension;
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($uploadedFile['tmp_name'], $targetPath)) {
                    $avatarUrl = BASE_PATH . '/assets/uploads/avatars/' . $fileName;
                    
                    $pdo->prepare("UPDATE users SET profile_picture_url = ?, avatar_url = ? WHERE id = ?")
                        ->execute([$avatarUrl, $avatarUrl, $userId]);
                    
                    $_SESSION['profile_picture_url'] = $avatarUrl;
                    if (isset($_SESSION['user'])) {
                        $_SESSION['user']['profile_picture_url'] = $avatarUrl;
                        $_SESSION['user']['avatar_url'] = $avatarUrl;
                    }
                }
            }
        }
        
        if (!empty($_POST['bio'])) {
            $bio = trim($_POST['bio']);
            $pdo->prepare("UPDATE profiles SET bio = ? WHERE user_id = ?")->execute([$bio, $userId]);
        }
        
        if (!empty($_POST['complete_onboarding'])) {
            $pdo->prepare("UPDATE users SET onboarding_completed = 1, updated_at = NOW() WHERE id = ?")->execute([$userId]);
            $_SESSION['onboarding_completed'] = 1;
            if (isset($_SESSION['user'])) {
                $_SESSION['user']['onboarding_completed'] = 1;
            }
        }
    }
    
    $pdo->commit();
    
    $stmt = $pdo->prepare("SELECT selected_package, subscription_plan FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userData = $stmt->fetch();
    $userPlan = $userData['subscription_plan'] ?? $userData['selected_package'] ?? 'free';
    
    $hasApprovedPayment = false;
    if (in_array($userPlan, ['standard', 'premium'])) {
        $stmt = $pdo->prepare("SELECT id FROM payments WHERE user_id = ? AND status = 'approved' AND plan_type IN ('standard', 'premium') LIMIT 1");
        $stmt->execute([$userId]);
        $hasApprovedPayment = (bool)$stmt->fetch();
    }
    
    $isCompletingOnboarding = !empty($_POST['complete_onboarding']) && ($step == 4 || $step == 5);
    
    $response = [
        'success' => true,
        'step' => $step,
        'message' => $isCompletingOnboarding ? 'Onboarding completed!' : 'Progress saved',
        'user_plan' => $userPlan,
        'requires_payment' => in_array($userPlan, ['standard', 'premium']) && !$hasApprovedPayment,
        'redirect_url' => (in_array($userPlan, ['standard', 'premium']) && !$hasApprovedPayment) 
            ? BASE_PATH . '/subscription/checkout?plan=' . $userPlan 
            : BASE_PATH . '/dashboard'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Onboarding save error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
