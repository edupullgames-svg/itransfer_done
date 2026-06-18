<?php
session_start();
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/TransferService.php';
require_once __DIR__ . '/../../../includes/AdminActivityLogger.php';

header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$adminId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    $transferService = new TransferService($pdo);
    $logger = new AdminActivityLogger($pdo);
    
    if ($method === 'GET') {
        // GET /api/admin/v2/transfers.php?user_id=123
        $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
        
        if (!$userId) {
            throw new Exception('User ID is required');
        }
        
        // Get all transfer requests for user with destinations
        $stmt = $pdo->prepare("
            SELECT 
                tr.*,
                cr.name as current_region_name,
                dr.name as desired_region_name,
                COUNT(DISTINCT trd.id) as destination_count,
                (SELECT COUNT(*) FROM escrow_requests WHERE transfer_request_id = tr.id) as escrow_count
            FROM transfer_requests tr
            LEFT JOIN regions cr ON tr.current_region_id = cr.id
            LEFT JOIN regions dr ON tr.desired_region_id = dr.id
            LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
            WHERE tr.user_id = ?
            GROUP BY tr.id
            ORDER BY tr.created_at DESC
        ");
        $stmt->execute([$userId]);
        $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get destinations for each transfer
        foreach ($transfers as &$transfer) {
            $stmt = $pdo->prepare("
                SELECT 
                    trd.*,
                    r.name as region_name,
                    c.name as circuit_name,
                    s.name as school_name
                FROM transfer_request_destinations trd
                LEFT JOIN regions r ON trd.region_id = r.id
                LEFT JOIN circuits c ON trd.circuit_id = c.id
                LEFT JOIN schools s ON trd.school_id = s.id
                WHERE trd.request_id = ?
                ORDER BY trd.priority ASC
            ");
            $stmt->execute([$transfer['id']]);
            $transfer['destinations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Decode subjects and grades if JSON
            if ($transfer['subjects']) {
                $transfer['subjects'] = json_decode($transfer['subjects'], true);
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => $transfers
        ]);
        
    } elseif ($method === 'POST') {
        // Create new transfer (admin-initiated)
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['user_id'] ?? 0;
        
        if (!$userId) {
            throw new Exception('User ID is required');
        }
        
        // Get user's subscription plan
        $stmt = $pdo->prepare("SELECT plan FROM subscriptions WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$userId]);
        $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
        $planType = $subscription['plan'] ?? 'free';
        
        $requestId = $transferService->createRequest($userId, $input, $planType);
        
        // Log activity
        $logger->log($userId, $adminId, 'create', 'transfer_request', $requestId, 
            'Transfer request created by admin', 
            json_encode(['admin_created' => true])
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Transfer request created successfully',
            'request_id' => $requestId
        ]);
        
    } elseif ($method === 'PUT') {
        // Update transfer request
        $input = json_decode(file_get_contents('php://input'), true);
        $transferId = $input['transfer_id'] ?? 0;
        
        if (!$transferId) {
            throw new Exception('Transfer ID is required');
        }
        
        // Get the transfer to find user_id
        $stmt = $pdo->prepare("SELECT user_id FROM transfer_requests WHERE id = ?");
        $stmt->execute([$transferId]);
        $transfer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transfer) {
            throw new Exception('Transfer request not found');
        }
        
        // Update transfer request
        $updates = [];
        $params = [];
        
        if (isset($input['status'])) {
            $updates[] = "status = ?";
            $params[] = $input['status'];
        }
        
        if (isset($input['notes'])) {
            $updates[] = "notes = ?";
            $params[] = $input['notes'];
        }
        
        if (isset($input['subjects'])) {
            $updates[] = "subjects = ?";
            $params[] = is_array($input['subjects']) ? json_encode($input['subjects']) : $input['subjects'];
        }
        
        if (isset($input['grades'])) {
            $updates[] = "grades = ?";
            $params[] = $input['grades'];
        }
        
        if (empty($updates)) {
            throw new Exception('No fields to update');
        }
        
        $params[] = $transferId;
        $sql = "UPDATE transfer_requests SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Log activity
        $logger->log($transfer['user_id'], $adminId, 'update', 'transfer_request', $transferId,
            'Transfer request updated by admin',
            json_encode($input)
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Transfer request updated successfully'
        ]);
        
    } elseif ($method === 'DELETE') {
        // Soft delete (deactivate) transfer request
        $input = json_decode(file_get_contents('php://input'), true);
        $transferId = $input['transfer_id'] ?? 0;
        
        if (!$transferId) {
            throw new Exception('Transfer ID is required');
        }
        
        // Get the transfer to find user_id
        $stmt = $pdo->prepare("SELECT user_id FROM transfer_requests WHERE id = ?");
        $stmt->execute([$transferId]);
        $transfer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transfer) {
            throw new Exception('Transfer request not found');
        }
        
        // Soft delete
        $stmt = $pdo->prepare("UPDATE transfer_requests SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$transferId]);
        
        // Log activity
        $logger->log($transfer['user_id'], $adminId, 'delete', 'transfer_request', $transferId,
            'Transfer request deactivated by admin',
            json_encode(['reason' => $input['reason'] ?? 'Admin action'])
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Transfer request deactivated successfully'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
