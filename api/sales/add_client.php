<?php
/**
 * Add Client API for Sales Admin
 * Creates a new advertising client record
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

// Verify sales admin access
if (!Auth::check() || !in_array(Auth::user()['role'], ['sales_admin', 'admin', 'super_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$companyName = trim($_POST['company_name'] ?? '');
$contactEmail = trim($_POST['contact_email'] ?? '');
$contactPhone = trim($_POST['contact_phone'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if (empty($companyName) || empty($contactEmail)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Company name and email are required']);
    exit;
}

try {
    // Check if clients table exists, if not create it
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS advertising_clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_name VARCHAR(255) NOT NULL,
            contact_email VARCHAR(255) NOT NULL,
            contact_phone VARCHAR(50),
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_email (contact_email)
        )
    ");
    
    // Check if client already exists
    $stmt = $pdo->prepare("SELECT id FROM advertising_clients WHERE contact_email = ?");
    $stmt->execute([$contactEmail]);
    if ($stmt->fetch()) {
        // Redirect back with error
        header('Location: ' . BASE_PATH . '/sales/clients?error=' . urlencode('Client with this email already exists'));
        exit;
    }
    
    // Insert new client
    $stmt = $pdo->prepare("
        INSERT INTO advertising_clients (company_name, contact_email, contact_phone, notes, created_by)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $companyName,
        $contactEmail,
        $contactPhone ?: null,
        $notes ?: null,
        Auth::user()['id']
    ]);
    
    // Redirect back with success
    header('Location: ' . BASE_PATH . '/sales/clients?success=' . urlencode('Client added successfully'));
    exit;
    
} catch (PDOException $e) {
    error_log("Add client error: " . $e->getMessage());
    header('Location: ' . BASE_PATH . '/sales/clients?error=' . urlencode('Database error: ' . $e->getMessage()));
    exit;
}
