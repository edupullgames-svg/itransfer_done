<?php
/**
 * Admin Create User API
 * Fixed with proper JSON handling
 */

ob_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function sendJson($data, $code = 200) {
    while (ob_get_level()) ob_end_clean();
    http_response_code($code);
    echo json_encode($data);
    exit;
}

try {
    ob_start();
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    ob_end_clean();

    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        sendJson(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['email']) || empty($data['password']) || empty($data['name'])) {
        sendJson(['success' => false, 'message' => 'Name, email and password are required'], 400);
    }

    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        sendJson(['success' => false, 'message' => 'Email already exists'], 400);
    }

    $name = trim($data['name']);
    $email = trim($data['email']);
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    $role = $data['role'] ?? 'teacher';
    $plan = $data['plan'] ?? 'free';
    $phone = $data['phone'] ?? '';
    
    // Insert user
    $sql = "INSERT INTO users (name, email, phone, password, role, status, approval_status, created_at) VALUES (?, ?, ?, ?, ?, 'active', 'approved', NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $email, $phone, $password, $role]);
    
    $userId = $pdo->lastInsertId();
    
    // Create subscription
    $subSql = "INSERT INTO subscriptions (user_id, plan, status, start_date, created_at) VALUES (?, ?, 'active', CURDATE(), NOW())";
    $pdo->prepare($subSql)->execute([$userId, $plan]);
    
    // Create profile
    try {
        $pdo->prepare("INSERT INTO profiles (user_id, created_at) VALUES (?, NOW())")->execute([$userId]);
    } catch (Exception $e) {
        // Profile table might have trigger
    }

    sendJson(['success' => true, 'message' => 'User created successfully', 'user_id' => $userId]);

} catch (PDOException $e) {
    error_log("Create user error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    sendJson(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
} catch (Exception $e) {
    error_log("Create user error: " . $e->getMessage());
    sendJson(['success' => false, 'message' => 'Server error'], 500);
}
