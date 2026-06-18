<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/ErrorLogger.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$errorLogger = new ErrorLogger($pdo);

// Get error logs and statistics
$errors = $errorLogger->getRecentErrors(100);
$stats = $errorLogger->getErrorStats();

echo json_encode([
    'success' => true,
    'errors' => $errors,
    'stats' => $stats
]);
?>
