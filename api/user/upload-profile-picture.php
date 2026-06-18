<?php
/**
 * Profile Picture Upload API
 * FIXED: Proper response format, directory creation, and session update
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();

$fileInputNames = ['profile_picture', 'avatar', 'image', 'file'];
$file = null;

foreach ($fileInputNames as $fieldName) {
    if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES[$fieldName];
        break;
    }
}

if (!$file) {
    $errorMsg = 'No file uploaded';
    if (isset($_FILES['profile_picture']['error'])) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
        ];
        $errorCode = $_FILES['profile_picture']['error'];
        $errorMsg = $uploadErrors[$errorCode] ?? "Unknown error ($errorCode)";
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $errorMsg]);
    exit;
}

$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
$maxSize = 5 * 1024 * 1024; // 5MB

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, WebP, and GIF allowed.']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'File too large. Max 5MB.']);
    exit;
}

$uploadDirs = [
    __DIR__ . '/../../assets/uploads/avatars/',
    __DIR__ . '/../../public/uploads/profiles/',
    __DIR__ . '/../../uploads/avatars/'
];

$uploadDir = null;
$webPathPrefix = '';

foreach ($uploadDirs as $dir) {
    if (!file_exists($dir)) {
        if (@mkdir($dir, 0755, true)) {
            $uploadDir = $dir;
            break;
        }
    } elseif (is_writable($dir)) {
        $uploadDir = $dir;
        break;
    }
}

if (!$uploadDir) {
    // Last resort - create in assets/uploads/avatars
    $uploadDir = __DIR__ . '/../../assets/uploads/avatars/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
}

// Determine web path based on which directory was used
if (strpos($uploadDir, 'assets/uploads/avatars') !== false) {
    $webPathPrefix = BASE_PATH . '/assets/uploads/avatars/';
} elseif (strpos($uploadDir, 'public/uploads/profiles') !== false) {
    $webPathPrefix = BASE_PATH . '/public/uploads/profiles/';
} else {
    $webPathPrefix = BASE_PATH . '/uploads/avatars/';
}

$extensionMap = [
    'image/jpeg' => 'jpg',
    'image/jpg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif'
];
$extension = $extensionMap[$mimeType] ?? 'jpg';

$filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
$targetPath = $uploadDir . $filename;
$webPath = $webPathPrefix . $filename;

try {
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Delete old profile picture
        try {
            $stmt = $pdo->prepare("SELECT profile_picture_url, avatar_url FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $oldData = $stmt->fetch();
            
            if ($oldData) {
                foreach (['profile_picture_url', 'avatar_url'] as $field) {
                    $oldUrl = $oldData[$field] ?? '';
                    if ($oldUrl && (strpos($oldUrl, '/uploads/') !== false || strpos($oldUrl, '/avatars/') !== false)) {
                        $oldFilename = basename(parse_url($oldUrl, PHP_URL_PATH));
                        // Try to find and delete old file
                        foreach ($uploadDirs as $dir) {
                            $fullOldPath = $dir . $oldFilename;
                            if (file_exists($fullOldPath) && is_file($fullOldPath)) {
                                @unlink($fullOldPath);
                                break;
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // Ignore cleanup errors
            error_log("Cleanup error: " . $e->getMessage());
        }
        
        $stmt = $pdo->prepare("UPDATE users SET profile_picture_url = ?, avatar_url = ? WHERE id = ?");
        $stmt->execute([$webPath, $webPath, $userId]);
        
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['profile_picture_url'] = $webPath;
            $_SESSION['user']['avatar_url'] = $webPath;
        }
        $_SESSION['profile_picture_url'] = $webPath;
        
        echo json_encode([
            'success' => true, 
            'url' => $webPath,
            'avatar_url' => $webPath,
            'message' => 'Profile picture updated successfully'
        ]);
    } else {
        throw new Exception("Failed to move uploaded file");
    }
    
} catch (Exception $e) {
    error_log("Profile picture upload error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to process image: ' . $e->getMessage()]);
}
