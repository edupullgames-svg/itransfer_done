<?php
/**
 * GET /api/users/profile?id=USER_ID - Fetch public profile for preview modal
 * PATCH /api/users/profile - Update user profile including avatar
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Handle GET request for profile preview modal
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $profileId = $_GET['id'] ?? null;
    
    if (!$profileId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        exit;
    }
    
    try {
        // Fetch user profile with resolved names
        $stmt = $pdo->prepare("
            SELECT 
                u.id, u.name, u.role, u.created_at, u.profile_visibility,
                u.profile_picture_url, u.avatar_url, u.gender,
                p.bio, p.employment_status, p.subjects_taught, p.grades_taught,
                p.qualification, p.experience_years, p.academic_background,
                s.name as school_name,
                r.name as region_name,
                c.name as circuit_name
            FROM users u
            LEFT JOIN profiles p ON u.id = p.user_id
            LEFT JOIN schools s ON p.current_school_id = s.id
            LEFT JOIN circuits c ON s.circuit_id = c.id
            LEFT JOIN regions r ON c.region_id = r.id
            WHERE u.id = ?
        ");
        $stmt->execute([$profileId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        // Check visibility - only block if private and viewer is not the owner
        $viewerId = Auth::check() ? Auth::id() : null;
        if ($user['profile_visibility'] === 'private' && $viewerId !== (int)$profileId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'This profile is private']);
            exit;
        }
        
        // Count active transfer requests
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM transfer_requests WHERE user_id = ? AND status IN ('active', 'open', 'pending')");
        $stmt->execute([$profileId]);
        $requestCount = $stmt->fetchColumn();
        
        // Calculate profile strength
        $strengthFields = ['bio', 'subjects_taught', 'qualification', 'school_name'];
        $filledFields = 0;
        foreach ($strengthFields as $field) {
            if (!empty($user[$field])) $filledFields++;
        }
        $profileStrength = round(($filledFields / count($strengthFields)) * 100) . '%';
        
        // Format member since date
        $memberSince = date('M Y', strtotime($user['created_at']));
        
        // Fetch public documents (only if is_public = 1 or viewer is owner)
        $documents = [];
        try {
            $docQuery = "
                SELECT 
                    id, document_type, original_filename, file_path, mime_type, 
                    is_verified, created_at, is_public
                FROM documents 
                WHERE user_id = ?
            ";
            
            // If not the owner, only show public documents
            if ($viewerId !== (int)$profileId) {
                $docQuery .= " AND is_public = 1";
            }
            
            $docQuery .= " ORDER BY created_at DESC LIMIT 10";
            
            $stmt = $pdo->prepare($docQuery);
            $stmt->execute([$profileId]);
            $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($docs as $doc) {
                $documents[] = [
                    'id' => $doc['id'],
                    'name' => $doc['original_filename'] ?: ucwords(str_replace('_', ' ', $doc['document_type'])),
                    'type' => ucwords(str_replace('_', ' ', $doc['document_type'])),
                    'date' => date('M d, Y', strtotime($doc['created_at'])),
                    'is_verified' => (bool)$doc['is_verified'],
                    'view_url' => BASE_PATH . '/api/documents/view.php?id=' . $doc['id'],
                    'download_url' => BASE_PATH . '/api/documents/download.php?id=' . $doc['id']
                ];
            }
        } catch (PDOException $e) {
            // Documents table might not exist or have different structure
            error_log('Documents fetch error: ' . $e->getMessage());
        }
        
        // Also check user_documents table as fallback
        if (empty($documents)) {
            try {
                $stmt = $pdo->prepare("
                    SELECT id, document_type, document_url, original_filename, created_at, verification_status
                    FROM user_documents 
                    WHERE user_id = ?
                    ORDER BY created_at DESC LIMIT 10
                ");
                $stmt->execute([$profileId]);
                $userDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($userDocs as $doc) {
                    $documents[] = [
                        'id' => $doc['id'],
                        'name' => $doc['original_filename'] ?: ucwords(str_replace('_', ' ', $doc['document_type'])),
                        'type' => ucwords(str_replace('_', ' ', $doc['document_type'])),
                        'date' => date('M d, Y', strtotime($doc['created_at'])),
                        'is_verified' => $doc['verification_status'] === 'verified',
                        'view_url' => $doc['document_url'],
                        'download_url' => $doc['document_url']
                    ];
                }
            } catch (PDOException $e) {
                error_log('User documents fetch error: ' . $e->getMessage());
            }
        }
        
        // Build response (don't expose sensitive data)
        echo json_encode([
            'success' => true,
            'data' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'role' => $user['role'],
                'bio' => $user['bio'],
                'school_name' => $user['school_name'],
                'region_name' => $user['region_name'],
                'circuit_name' => $user['circuit_name'],
                'subjects_taught' => $user['subjects_taught'],
                'grades_taught' => $user['grades_taught'],
                'qualification' => $user['qualification'],
                'experience_years' => $user['experience_years'],
                'employment_status' => $user['employment_status'],
                'avatar_url' => $user['avatar_url'] ?: $user['profile_picture_url'],
                'request_count' => (int)$requestCount,
                'member_since' => $memberSince,
                'profile_strength' => $profileStrength,
                'documents' => $documents
            ]
        ]);
        
    } catch (PDOException $e) {
        error_log('Profile fetch error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    
    exit;
}

// Handle PATCH and POST requests for updating user profile
if ($_SERVER['REQUEST_METHOD'] === 'PATCH' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!Auth::check()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $userId = Auth::id();
    $contentType = $_SERVER["CONTENT_TYPE"] ?? '';
    $data = [];
    $avatarUrl = null;

    // Handle multipart/form-data for image uploads
    if (strpos($contentType, 'multipart/form-data') !== false) {
        $data = $_POST;
        
        // Process avatar upload if present
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['avatar'];
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowedTypes)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and WEBP allowed.']);
                exit;
            }

            if ($file['size'] > $maxSize) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'File too large. Max 5MB.']);
                exit;
            }

            $uploadDir = __DIR__ . '/../../public/uploads/profiles/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $extensionMap = [
                'image/jpeg' => 'jpg',
                'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];
            $extension = $extensionMap[$mimeType] ?? 'jpg';
            $filename = 'user_' . $userId . '_' . time() . '.' . $extension;
            $targetPath = $uploadDir . $filename;
            $avatarUrl = BASE_PATH . '/public/uploads/profiles/' . $filename;

            // Process and resize image
            try {
                if ($mimeType === 'image/png') {
                    $sourceImage = @imagecreatefrompng($file['tmp_name']);
                } elseif ($mimeType === 'image/webp') {
                    $sourceImage = @imagecreatefromwebp($file['tmp_name']);
                } else {
                    $sourceImage = @imagecreatefromjpeg($file['tmp_name']);
                }
                
                if ($sourceImage === false) {
                    throw new Exception('Failed to load image');
                }
                
                $originalWidth = imagesx($sourceImage);
                $originalHeight = imagesy($sourceImage);
                $maxDimension = 400;
                
                if ($originalWidth > $originalHeight) {
                    $newWidth = $maxDimension;
                    $newHeight = (int)(($originalHeight / $originalWidth) * $maxDimension);
                } else {
                    $newHeight = $maxDimension;
                    $newWidth = (int)(($originalWidth / $originalHeight) * $maxDimension);
                }
                
                $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
                
                if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
                    imagealphablending($resizedImage, false);
                    imagesavealpha($resizedImage, true);
                    $transparent = imagecolorallocatealpha($resizedImage, 255, 255, 255, 127);
                    imagefilledrectangle($resizedImage, 0, 0, $newWidth, $newHeight, $transparent);
                }
                
                imagecopyresampled($resizedImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
                
                if ($mimeType === 'image/png') {
                    imagepng($resizedImage, $targetPath, 9);
                } elseif ($mimeType === 'image/webp') {
                    imagewebp($resizedImage, $targetPath, 90);
                } else {
                    imagejpeg($resizedImage, $targetPath, 90);
                }
                
                imagedestroy($sourceImage);
                imagedestroy($resizedImage);
                
                // Delete old avatar
                $stmt = $pdo->prepare("SELECT profile_picture_url, avatar_url FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $oldData = $stmt->fetch(PDO::FETCH_ASSOC);
                
                foreach (['profile_picture_url', 'avatar_url'] as $field) {
                    if (!empty($oldData[$field]) && strpos($oldData[$field], '/public/uploads/profiles/') !== false) {
                        $oldPath = __DIR__ . '/../../' . str_replace(BASE_PATH . '/', '', parse_url($oldData[$field], PHP_URL_PATH));
                        if (file_exists($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                }
                
            } catch (Exception $e) {
                error_log("Avatar upload error: " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to process image']);
                exit;
            }
        }
    } else {
        // Handle JSON payload
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['avatar_url'])) {
            $avatarUrl = $data['avatar_url'];
        }
    }

    try {
        $pdo->beginTransaction();

        // Update users table
        $updateFields = [];
        $params = [];

        if ($avatarUrl) {
            $updateFields[] = "profile_picture_url = ?";
            $updateFields[] = "avatar_url = ?";
            $params[] = $avatarUrl;
            $params[] = $avatarUrl;
        }

        if (isset($data['name']) && $data['name'] !== '') {
            $updateFields[] = "name = ?";
            $params[] = $data['name'];
        }

        if (isset($data['phone'])) {
            $updateFields[] = "phone = ?";
            $params[] = $data['phone'];
        }
        
        if (isset($data['gender'])) {
            $updateFields[] = "gender = ?";
            $params[] = $data['gender'];
        }

        if (!empty($updateFields)) {
            $updateFields[] = "updated_at = NOW()";
            $params[] = $userId;
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        }

        // Check if profile exists, create if not
        $stmt = $pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
        $stmt->execute([$userId]);
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
            $stmt->execute([$userId]);
        }

        $profileFields = [];
        $profileParams = [];

        if (isset($data['bio'])) {
            $profileFields[] = "bio = ?";
            $profileParams[] = $data['bio'];
        }

        if (isset($data['id_number'])) {
            $profileFields[] = "id_number = ?";
            $profileParams[] = $data['id_number'];
        }
        
        if (isset($data['employment_status'])) {
            $profileFields[] = "employment_status = ?";
            $profileParams[] = $data['employment_status'];
        }
        
        if (isset($data['academic_background'])) {
            $profileFields[] = "academic_background = ?";
            $profileParams[] = $data['academic_background'];
        }
        
        if (isset($data['profile_visibility'])) {
            $profileFields[] = "profile_visibility = ?";
            $profileParams[] = $data['profile_visibility'];
        }
        
        if (isset($data['qualification'])) {
            $profileFields[] = "qualification = ?";
            $profileParams[] = $data['qualification'];
        }
        
        if (isset($data['experience_years'])) {
            $profileFields[] = "experience_years = ?";
            $profileParams[] = $data['experience_years'] !== '' ? (int)$data['experience_years'] : null;
        }
        
        if (isset($data['subjects_taught'])) {
            $profileFields[] = "subjects_taught = ?";
            $profileParams[] = $data['subjects_taught'];
        }
        
        if (isset($data['grades_taught'])) {
            $profileFields[] = "grades_taught = ?";
            $profileParams[] = $data['grades_taught'];
        }

        if (!empty($profileFields)) {
            $profileParams[] = $userId;
            $sql = "UPDATE profiles SET " . implode(', ', $profileFields) . " WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($profileParams);
        }

        $pdo->commit();

        // Fetch updated user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $updatedUser = $stmt->fetch(PDO::FETCH_ASSOC);

        // Update session
        if ($updatedUser) {
            $_SESSION['user'] = $updatedUser;
            $_SESSION['user_id'] = $updatedUser['id'];
            $_SESSION['user_name'] = $updatedUser['name'];
        }

        // Add cache buster to avatar URL
        if ($avatarUrl) {
            $updatedUser['profile_picture_url'] = $avatarUrl . '?t=' . time();
            $updatedUser['avatar_url'] = $avatarUrl . '?t=' . time();
        }

        echo json_encode([
            'success' => true, 
            'message' => 'Profile updated successfully',
            'user' => $updatedUser
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Profile update error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }

} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
