<?php
/**
 * User Bank Details Update API
 * Created missing endpoint for saving user bank details
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$userId = Auth::id();

try {
    // Get form data
    $bankName = trim($_POST['bank_name'] ?? '');
    $accountHolder = trim($_POST['account_holder'] ?? '');
    $accountNumber = trim($_POST['account_number'] ?? '');
    $branchCode = trim($_POST['branch_code'] ?? '');
    $accountType = trim($_POST['account_type'] ?? 'savings');
    
    // Validate required fields
    if (empty($bankName) || empty($accountNumber) || empty($accountHolder)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Bank name, account holder, and account number are required'
        ]);
        exit;
    }
    
    // Check if user already has bank details
    $stmt = $pdo->prepare("SELECT id FROM user_bank_details WHERE user_id = ?");
    $stmt->execute([$userId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update existing record
        $stmt = $pdo->prepare("
            UPDATE user_bank_details 
            SET bank_name = ?, 
                account_holder = ?, 
                account_number = ?, 
                branch_code = ?, 
                account_type = ?,
                updated_at = NOW()
            WHERE user_id = ?
        ");
        $stmt->execute([
            $bankName,
            $accountHolder,
            $accountNumber,
            $branchCode,
            $accountType,
            $userId
        ]);
    } else {
        // Insert new record
        $stmt = $pdo->prepare("
            INSERT INTO user_bank_details 
            (user_id, bank_name, account_holder, account_number, branch_code, account_type, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([
            $userId,
            $bankName,
            $accountHolder,
            $accountNumber,
            $branchCode,
            $accountType
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Bank details saved successfully'
    ]);
    
} catch (PDOException $e) {
    error_log("Bank details update error: " . $e->getMessage());
    
    // If table doesn't exist, create it
    if (strpos($e->getMessage(), "doesn't exist") !== false) {
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS user_bank_details (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    bank_name VARCHAR(100) NOT NULL,
                    account_holder VARCHAR(255) NOT NULL,
                    account_number VARCHAR(50) NOT NULL,
                    branch_code VARCHAR(20),
                    account_type ENUM('savings', 'cheque', 'current') DEFAULT 'savings',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            
            // Retry the insert
            $stmt = $pdo->prepare("
                INSERT INTO user_bank_details 
                (user_id, bank_name, account_holder, account_number, branch_code, account_type, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([
                $userId,
                $bankName ?? '',
                $accountHolder ?? '',
                $accountNumber ?? '',
                $branchCode ?? '',
                $accountType ?? 'savings'
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Bank details saved successfully'
            ]);
        } catch (Exception $e2) {
            echo json_encode([
                'success' => false,
                'message' => 'Database error: ' . $e2->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Database error. Please try again.'
        ]);
    }
} catch (Exception $e) {
    error_log("Bank details error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
}
