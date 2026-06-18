<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

// Make internal request to new endpoint
$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n" .
                   "Cookie: " . $_SERVER['HTTP_COOKIE'] . "\r\n",
        'content' => $rawInput
    ]
]);

$response = file_get_contents(
    BASE_URL . '/api/admin/user-update.php',
    false,
    $context
);

// Forward response
echo $response;
?>
