<?php
/**
 * Image Server - Serves images directly via PHP (API Copy)
 * This bypasses any web server restrictions on the assets folder
 * Usage: /api/serve-image.php?path=/assets/images/slide-1.png
 */

// Security: Only allow image files from assets folder
$allowedExtensions = ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico'];
$allowedPaths = ['/assets/', '/uploads/'];

$requestedPath = $_GET['path'] ?? '';

// Validate path
if (empty($requestedPath)) {
    http_response_code(400);
    die('No path specified');
}

// Security check - prevent directory traversal
$requestedPath = str_replace(['..', "\0"], '', $requestedPath);

// Ensure path starts with allowed directories
$isAllowed = false;
foreach ($allowedPaths as $allowed) {
    if (strpos($requestedPath, $allowed) === 0) {
        $isAllowed = true;
        break;
    }
}

if (!$isAllowed) {
    http_response_code(403);
    die('Access denied');
}

// Get file extension
$extension = strtolower(pathinfo($requestedPath, PATHINFO_EXTENSION));

if (!in_array($extension, $allowedExtensions)) {
    http_response_code(403);
    die('File type not allowed');
}

// Build full path - go up one directory since we're in /api/
$docRoot = $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__);
$fullPath = $docRoot . $requestedPath;

// Check if file exists
if (!file_exists($fullPath)) {
    http_response_code(404);
    die('File not found: ' . htmlspecialchars($requestedPath));
}

// Check if file is readable
if (!is_readable($fullPath)) {
    http_response_code(403);
    die('File not readable - permission denied');
}

// Set appropriate content type
$mimeTypes = [
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'svg' => 'image/svg+xml',
    'gif' => 'image/gif',
    'ico' => 'image/x-icon',
];

$contentType = $mimeTypes[$extension] ?? 'application/octet-stream';

// Set headers
header('Content-Type: ' . $contentType);
header('Content-Length: ' . filesize($fullPath));
header('Cache-Control: public, max-age=31536000');
header('Access-Control-Allow-Origin: *');

// Output file
readfile($fullPath);
exit;
