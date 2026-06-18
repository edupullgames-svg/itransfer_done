<?php
/**
 * API: Save Complete Onboarding Preferences
 * Updated to properly save all preferences including school_types, grades
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];

// Extract data
$current_school_id = $data['current_school_id'] ?? null;
$qualification = $data['qualification'] ?? null;
$years_experience = $data['years_experience'] ?? null;
$subjects = isset($data['subjects']) ? implode(',', $data['subjects']) : '';
$grades = isset($data['grades']) ? implode(',', $data['grades']) : '';
$preferred_regions = $data['preferred_regions'] ?? [];
$preferred_school_types = isset($data['school_types']) ? implode(',', $data['school_types']) : '';
$specific_schools = isset($data['specific_schools']) ? implode(',', $data['specific_schools']) : '';
$transfer_reason = $data['transfer_reason'] ?? '';

if (!$current_school_id || empty($preferred_regions)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Check if profile exists
    $stmt = $pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch();

    if ($profile) {
        $stmt = $pdo->prepare("
            UPDATE profiles SET 
                current_school_id = ?, 
                subjects_taught = ?, 
                grades_taught = ?,
                qualification = ?,
                experience_years = ?,
                preferred_school_types = ?,
                preferred_regions = ?,
                preferred_schools = ?
            WHERE user_id = ?
        ");
        $stmt->execute([
            $current_school_id, 
            $subjects, 
            $grades,
            $qualification,
            $years_experience,
            $preferred_school_types,
            implode(',', $preferred_regions),
            $specific_schools,
            $user_id
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO profiles (
                user_id, current_school_id, subjects_taught, grades_taught,
                qualification, experience_years, preferred_school_types, 
                preferred_regions, preferred_schools
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id, 
            $current_school_id, 
            $subjects, 
            $grades,
            $qualification,
            $years_experience,
            $preferred_school_types,
            implode(',', $preferred_regions),
            $specific_schools
        ]);
    }

    // Deactivate any existing active requests for this user to avoid duplicates during onboarding
    $stmt = $pdo->prepare("UPDATE transfer_requests SET status = 'cancelled' WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$user_id]);

    // Create Transfer Request if they have a reason
    if (!empty($transfer_reason)) {
        $stmt = $pdo->prepare("INSERT INTO transfer_requests (user_id, notes, status) VALUES (?, ?, 'active')");
        $stmt->execute([$user_id, $transfer_reason]);
        $request_id = $pdo->lastInsertId();

        // Save Destinations
        $stmt = $pdo->prepare("INSERT INTO transfer_request_destinations (request_id, region_id) VALUES (?, ?)");
        foreach ($preferred_regions as $region_id) {
            $stmt->execute([$request_id, $region_id]);
        }
    }

    // Mark onboarding as complete
    $stmt = $pdo->prepare("UPDATE users SET onboarding_completed = 1, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$user_id]);
    $_SESSION['onboarding_completed'] = 1;

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Profile setup complete!']);

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Onboarding save-preferences error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
