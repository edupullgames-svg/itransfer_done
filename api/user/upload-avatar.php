<?php
/**
 * Upload Avatar API
 * Handles user avatar uploads with validation and real-time updates
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

header('Content-Type: application/json');

try {
    if (!Auth::check()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $user = Auth::user();
    $userId = $user['id'];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        exit;
    }

    $file = $_FILES['avatar'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes) && !in_array($file['type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed']);
        exit;
    }

    // Validate file size
    if ($file['size'] > $maxSize) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB']);
        exit;
    }

    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '/home/itransfe/public_html';
    $uploadDir = $docRoot . '/assets/uploads/avatars';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $oldAvatarStmt = $pdo->prepare("SELECT profile_picture, profile_picture_url FROM users WHERE id = ?");
    $oldAvatarStmt->execute([$userId]);
    $oldAvatar = $oldAvatarStmt->fetch(PDO::FETCH_ASSOC);

    // Generate unique filename
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (empty($extension)) {
        $extension = 'jpg'; // Default extension
    }
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . '/' . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save file']);
        exit;
    }

    if ($oldAvatar) {
        $oldFile = $oldAvatar['profile_picture'] ?? $oldAvatar['profile_picture_url'] ?? '';
        if ($oldFile && strpos($oldFile, 'avatar_') !== false) {
            $oldFilePath = $docRoot . '/' . ltrim($oldFile, '/');
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }
    }

    $avatarPath = '/assets/uploads/avatars/' . $filename;
    $stmt = $pdo->prepare("UPDATE users SET profile_picture = ?, profile_picture_url = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$avatarPath, $avatarPath, $userId]);

    try {
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, created_at) VALUES (?, 'profile_update', 'Updated profile picture', ?, ?, NOW())");
        $logStmt->execute([$userId, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
    } catch (Exception $e) {
        // Ignore logging errors
    }

    $userDataForAvatar = ['profile_picture' => $avatarPath, 'gender' => $user['gender'] ?? 'male'];
    $finalAvatarUrl = AvatarHelper::getAvatarUrl($userDataForAvatar);

    echo json_encode([
        'success' => true,
        'message' => 'Profile picture updated successfully',
        'avatar_url' => $finalAvatarUrl,
        'raw_path' => $avatarPath
    ]);

} catch (Exception $e) {
    error_log("Avatar upload error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server error occurred',
        'error' => $e->getMessage()
    ]);
}
