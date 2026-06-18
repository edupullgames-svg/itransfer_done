<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Only Super Admin can create Account Managers
if (!Auth::check() || Auth::user()['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required = ['name', 'email', 'phone', 'password', 'employee_number', 'date_employed', 'date_of_birth', 'gender'];
foreach ($required as $field) {
    if (empty($data[$field])) {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

try {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }
    
    // Hash password
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Insert Account Manager
    $stmt = $pdo->prepare("
        INSERT INTO users (
            name, email, phone, password, role, user_type, gender,
            date_of_birth, employee_number, date_employed,
            status, approval_status, selected_package, subscription_plan,
            created_at
        ) VALUES (?, ?, ?, ?, 'account_manager', 'account_manager', ?, ?, ?, ?, 'active', 'approved', 'admin', 'admin', NOW())
    ");
    
    $stmt->execute([
        $data['name'],
        $data['email'],
        $data['phone'],
        $hashedPassword,
        $data['gender'],
        $data['date_of_birth'],
        $data['employee_number'],
        $data['date_employed']
    ]);
    
    $userId = $pdo->lastInsertId();
    
    // Create profile entry
    $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
    $stmt->execute([$userId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Account Manager created successfully',
        'user_id' => $userId
    ]);
    
} catch (PDOException $e) {
    error_log("Create Account Manager Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
