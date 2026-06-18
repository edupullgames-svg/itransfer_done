<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/JwtAuth.php'; // Include JWT helper

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['email'], $data['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing email or password']);
    exit;
}

$auth = new Auth($pdo);
$result = $auth->login($data['email'], $data['password']);

if ($result['success']) {
    $jwtAuth = new JwtAuth();
    $token = $jwtAuth->generateToken($result['user']['id'], $result['user']['role']);
    $result['token'] = $token;
    
    if ($result['user']['onboarding_completed'] == 0) {
        $result['redirect'] = BASE_PATH . '/onboarding';
    } else {
        // All regular users go to /dashboard - the router handles plan-based views
        $result['redirect'] = BASE_PATH . '/dashboard';
    }
    
    http_response_code(200);
} else {
    http_response_code(401);
}

echo json_encode($result);
?>
