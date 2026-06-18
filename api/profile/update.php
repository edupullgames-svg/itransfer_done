<?php
/**
 * Profile Update API - CREATED TO FIX MISSING ENDPOINT
 * This endpoint was referenced in views/dashboard/profile.php but didn't exist
 * Causing ALL profile edits to fail with 404 errors
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = $_POST;
$userId = Auth::id();
$section = $data['section'] ?? 'personal';

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profileExists = $stmt->fetch();
    
    if (!$profileExists) {
        $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
        $stmt->execute([$userId]);
    }

    switch ($section) {
        case 'personal':
            // Update users table
            $userFields = [];
            $userParams = [];
            
            if (isset($data['name'])) {
                $userFields[] = 'name = ?';
                $userParams[] = $data['name'];
            }
            if (isset($data['phone'])) {
                $userFields[] = 'phone = ?';
                $userParams[] = $data['phone'];
            }
            if (isset($data['gender'])) {
                $userFields[] = 'gender = ?';
                $userParams[] = $data['gender'];
            }
            
            if (!empty($userFields)) {
                $userParams[] = $userId;
                $stmt = $pdo->prepare("UPDATE users SET " . implode(', ', $userFields) . " WHERE id = ?");
                $stmt->execute($userParams);
            }

            // Update profiles table
            $profileFields = [];
            $profileParams = [];
            
            if (isset($data['id_number'])) {
                $profileFields[] = 'id_number = ?';
                $profileParams[] = $data['id_number'];
            }
            if (isset($data['bio'])) {
                $profileFields[] = 'bio = ?';
                $profileParams[] = $data['bio'];
            }
            
            if (!empty($profileFields)) {
                $profileParams[] = $userId;
                $stmt = $pdo->prepare("UPDATE profiles SET " . implode(', ', $profileFields) . " WHERE user_id = ?");
                $stmt->execute($profileParams);
            }
            break;
            
        case 'work':
            // Update users table
            if (isset($data['role'])) {
                $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$data['role'], $userId]);
            }
            
            // Update profiles table
            $profileFields = [];
            $profileParams = [];
            
            if (isset($data['qualification'])) {
                $profileFields[] = 'qualification = ?';
                $profileParams[] = $data['qualification'];
            }
            if (isset($data['years_experience'])) {
                $profileFields[] = 'experience_years = ?';
                $profileParams[] = (int)$data['years_experience'];
            }
            if (isset($data['employment_status'])) {
                $profileFields[] = 'employment_status = ?';
                $profileParams[] = $data['employment_status'];
            }
            
            if (!empty($profileFields)) {
                $profileParams[] = $userId;
                $stmt = $pdo->prepare("UPDATE profiles SET " . implode(', ', $profileFields) . " WHERE user_id = ?");
                $stmt->execute($profileParams);
            }
            break;
            
        case 'location':
            // Update users table
            $userFields = [];
            $userParams = [];
            
            if (isset($data['current_region_id'])) {
                $userFields[] = 'current_region_id = ?';
                $userParams[] = $data['current_region_id'] ?: null;
            }
            if (isset($data['current_circuit_id'])) {
                $userFields[] = 'current_circuit_id = ?';
                $userParams[] = $data['current_circuit_id'] ?: null;
            }
            if (isset($data['current_school_id'])) {
                $userFields[] = 'current_school_id = ?';
                $userParams[] = $data['current_school_id'] ?: null;
            }
            
            if (!empty($userFields)) {
                $userParams[] = $userId;
                $stmt = $pdo->prepare("UPDATE users SET " . implode(', ', $userFields) . " WHERE id = ?");
                $stmt->execute($userParams);
            }
            
            // Also update profiles table for consistency
            if (isset($data['current_school_id'])) {
                $stmt = $pdo->prepare("UPDATE profiles SET current_school_id = ? WHERE user_id = ?");
                $stmt->execute([$data['current_school_id'] ?: null, $userId]);
            }
            break;
            
        case 'subjects':
            // Update profiles table
            $profileFields = [];
            $profileParams = [];
            
            if (isset($data['subjects_taught'])) {
                $profileFields[] = 'subjects_taught = ?';
                $profileParams[] = $data['subjects_taught'];
            }
            if (isset($data['grades_taught'])) {
                $profileFields[] = 'grades_taught = ?';
                $profileParams[] = $data['grades_taught'];
            }
            
            if (!empty($profileFields)) {
                $profileParams[] = $userId;
                $stmt = $pdo->prepare("UPDATE profiles SET " . implode(', ', $profileFields) . " WHERE user_id = ?");
                $stmt->execute($profileParams);
            }
            break;
    }

    $pdo->commit();
    
    if (isset($data['name'])) {
        $_SESSION['user_name'] = $data['name'];
    }
    
    $response = [
        'success' => true, 
        'message' => 'Profile updated successfully'
    ];
    
    if (isset($data['gender'])) {
        $user = Auth::user();
        $user['gender'] = $data['gender'];
        $response['avatar_url'] = AvatarHelper::getAvatarUrl($user);
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Profile Update Error (api/profile/update.php): " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Update failed: ' . $e->getMessage()
    ]);
}
