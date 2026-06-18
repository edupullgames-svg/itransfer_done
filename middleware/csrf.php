<?php
/**
 * CSRF Middleware - Apply to all POST requests
 * Usage: require_once __DIR__ . '/../middleware/csrf.php';
 */

require_once __DIR__ . '/../includes/CSRF.php';

// Only check CSRF on POST, PUT, PATCH, DELETE requests
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$safeMethods = ['GET', 'HEAD', 'OPTIONS'];

if (!in_array($method, $safeMethods)) {
    // Check if JSON request
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        CSRF::verifyJson();
    } else {
        CSRF::verifyPost();
    }
}
?>
