<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Only Super Admin can update Account Managers
if (!Auth::check() || Auth::user()['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required = ['id', 'name', 'email', 'phone', 'employee_number', 'date_employed', 'date_of_birth', 'gender', 'status'];
foreach ($required as $field) {
    if (!isset($data[$field]) || $data[$field] === '') {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

try {
    // Check if user exists and is Account Manager
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'account_manager'");
    $stmt->execute([$data['id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Account Manager not found']);
        exit;
    }
    
    // Check if email is taken by another user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$data['email'], $data['id']]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Update user table
    if (!empty($data['password'])) {
        // Update with new password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            UPDATE users 
            SET name = ?, email = ?, phone = ?, password = ?, gender = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'],
            $hashedPassword,
            $data['gender'],
            $data['status'],
            $data['id']
        ]);
    } else {
        // Update without changing password
        $stmt = $pdo->prepare("
            UPDATE users 
            SET name = ?, email = ?, phone = ?, gender = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['gender'],
            $data['status'],
            $data['id']
        ]);
    }
    
    // Update or insert account_manager_permissions table
    $stmt = $pdo->prepare("
        INSERT INTO account_manager_permissions (user_id, employee_number, date_employed, date_of_birth, updated_at)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE 
            employee_number = VALUES(employee_number),
            date_employed = VALUES(date_employed),
            date_of_birth = VALUES(date_of_birth),
            updated_at = NOW()
    ");
    $stmt->execute([
        $data['id'],
        $data['employee_number'],
        $data['date_employed'],
        $data['date_of_birth']
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Account Manager updated successfully'
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Update Account Manager Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
