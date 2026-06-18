<?php
/**
 * API: Save Onboarding Step Progress
 * Complete rewrite to save all onboarding preferences including current position
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Ensure user is logged in
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$step = isset($_POST['step']) ? (int)$_POST['step'] : 1;

try {
    $pdo->beginTransaction();
    
    // Check if profile exists, create if not
    $stmt = $pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profileExists = $stmt->fetch();
    
    if (!$profileExists) {
        $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
        $stmt->execute([$userId]);
    }
    
    if (isset($_POST['current_region_id'])) {
        $regionId = (int)$_POST['current_region_id'];
        $stmt = $pdo->prepare("UPDATE profiles SET current_region_id = ? WHERE user_id = ?");
        $stmt->execute([$regionId, $userId]);
        $stmt = $pdo->prepare("UPDATE users SET current_region_id = ? WHERE id = ?");
        $stmt->execute([$regionId, $userId]);
    }
    
    if (isset($_POST['current_circuit_id'])) {
        $circuitId = (int)$_POST['current_circuit_id'];
        $stmt = $pdo->prepare("UPDATE profiles SET current_circuit_id = ? WHERE user_id = ?");
        $stmt->execute([$circuitId, $userId]);
        $stmt = $pdo->prepare("UPDATE users SET current_circuit_id = ? WHERE id = ?");
        $stmt->execute([$circuitId, $userId]);
    }
    
    if (isset($_POST['current_school_id'])) {
        $schoolId = (int)$_POST['current_school_id'];
        $stmt = $pdo->prepare("UPDATE profiles SET current_school_id = ? WHERE user_id = ?");
        $stmt->execute([$schoolId, $userId]);
        $stmt = $pdo->prepare("UPDATE users SET current_school_id = ? WHERE id = ?");
        $stmt->execute([$schoolId, $userId]);
    }
    
    if (!empty($_POST['employer_code'])) {
        $employerCode = trim($_POST['employer_code']);
        $stmt = $pdo->prepare("UPDATE profiles SET employer_code = ? WHERE user_id = ?");
        $stmt->execute([$employerCode, $userId]);
        $stmt = $pdo->prepare("UPDATE users SET employer_code = ? WHERE id = ?");
        $stmt->execute([$employerCode, $userId]);
    }
    
    if (!empty($_POST['qualification'])) {
        $qualification = trim($_POST['qualification']);
        $stmt = $pdo->prepare("UPDATE profiles SET qualification = ? WHERE user_id = ?");
        $stmt->execute([$qualification, $userId]);
    }
    
    // Step 3: Save subjects and grades
    if (isset($_POST['subjects']) && is_array($_POST['subjects'])) {
        $subjects = implode(',', array_map('trim', $_POST['subjects']));
        $stmt = $pdo->prepare("UPDATE profiles SET subjects_taught = ? WHERE user_id = ?");
        $stmt->execute([$subjects, $userId]);
    }
    
    if (isset($_POST['grades']) && is_array($_POST['grades'])) {
        $grades = implode(',', array_map('trim', $_POST['grades']));
        $stmt = $pdo->prepare("UPDATE profiles SET grades_taught = ? WHERE user_id = ?");
        $stmt->execute([$grades, $userId]);
    }
    
    // Step 4: Mark onboarding as completed
    if ($step == 4) {
        $stmt = $pdo->prepare("UPDATE users SET onboarding_completed = 1, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
        
        // Update Session
        $_SESSION['onboarding_completed'] = 1;
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'step' => $step,
        'message' => $step == 4 ? 'Onboarding completed successfully!' : 'Progress saved'
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Onboarding Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error occurred: ' . $e->getMessage()]);
}
