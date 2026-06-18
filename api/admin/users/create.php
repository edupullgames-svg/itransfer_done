<?php
/**
 * Create User API
 * Full user creation with validation
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUser = Auth::user();
if (!in_array($currentUser['role'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden - Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = [];
if (!empty($_POST)) {
    $data = $_POST;
} else {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
}

// Validation
$required = ['name', 'email', 'password', 'role'];
foreach ($required as $field) {
    if (empty($data[$field])) {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

// Validate email format
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Check if email already exists
try {
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->execute([$data['email']]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        exit;
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

// Only super_admin can create admin or super_admin users
$restrictedRoles = ['admin', 'super_admin'];
if (in_array($data['role'], $restrictedRoles) && $currentUser['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Only super admin can create admin users']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Hash password
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    $approvalStatus = !empty($data['approval_status']) ? $data['approval_status'] : 'approved';
    
    $gender = !empty($data['gender']) ? $data['gender'] : 'male';
    
    $subscriptionPlan = !empty($data['subscription_plan']) ? $data['subscription_plan'] : 'free';
    
    // Insert user
    $stmt = $pdo->prepare("
        INSERT INTO users (
            name, email, password, phone, role, gender,
            approval_status, status, user_type,
            selected_package, subscription_plan, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?, NOW(), NOW())
    ");
    
    $stmt->execute([
        $data['name'],
        $data['email'],
        $hashedPassword,
        $data['phone'] ?? null,
        $data['role'],
        $gender,
        $approvalStatus,
        $data['role'],
        $subscriptionPlan,
        $subscriptionPlan
    ]);
    
    $userId = $pdo->lastInsertId();
    
    try {
        $profileStmt = $pdo->prepare("INSERT INTO profiles (user_id, created_at) VALUES (?, NOW())");
        $profileStmt->execute([$userId]);
    } catch (PDOException $e) {
        // Profiles table may not exist, continue
        error_log("Profile creation skipped: " . $e->getMessage());
    }
    
    // Create subscription if plan is not free
    if ($subscriptionPlan !== 'free') {
        $amount = ($subscriptionPlan === 'premium') ? 200 : 100;
        $duration = '+1 month';
        $expiresAt = date('Y-m-d H:i:s', strtotime($duration));
        
        try {
            $subStmt = $pdo->prepare("
                INSERT INTO subscriptions (user_id, plan, status, amount_paid, start_date, expires_at, created_at) 
                VALUES (?, ?, 'active', ?, NOW(), ?, NOW())
            ");
            $subStmt->execute([$userId, $subscriptionPlan, $amount, $expiresAt]);
        } catch (PDOException $e) {
            error_log("Subscription creation error: " . $e->getMessage());
        }
    }
    
    // Log action
    try {
        $logStmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at)
            VALUES (?, 'create_user', 'user', ?, ?, ?, NOW())
        ");
        $logStmt->execute([
            $currentUser['id'],
            $userId,
            json_encode(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'plan' => $subscriptionPlan]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (PDOException $e) {
        // Audit logs table may not exist, continue
        error_log("Audit log skipped: " . $e->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'User created successfully',
        'user_id' => $userId
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Create user error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create user: ' . $e->getMessage()]);
}
