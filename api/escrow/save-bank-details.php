<?php
/**
 * Save User Bank Details API
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EscrowService.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$userId = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['account_name']) || empty($data['bank_name']) || empty($data['account_number'])) {
    echo json_encode(['success' => false, 'message' => 'Account name, bank name, and account number are required']);
    exit;
}

$escrowService = new EscrowService($pdo);
$result = $escrowService->saveUserBankDetails($userId, $data);

echo json_encode($result);
