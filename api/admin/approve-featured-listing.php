<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/EmailService.php';

if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$featuredId = $data['featured_id'] ?? null;
$action = $data['action'] ?? null; // 'approve' or 'reject'
$notes = $data['notes'] ?? '';

if (!$featuredId || !in_array($action, ['approve', 'reject'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$adminId = Auth::id();

try {
    // Get featured listing details
    $stmt = $pdo->prepare("
        SELECT fl.*, u.name, u.email, tr.id as request_id
        FROM featured_listings fl
        JOIN users u ON fl.user_id = u.id
        JOIN transfer_requests tr ON fl.request_id = tr.id
        WHERE fl.id = ?
    ");
    $stmt->execute([$featuredId]);
    $featured = $stmt->fetch();
    
    if (!$featured) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Featured listing not found']);
        exit;
    }
    
    if ($action === 'approve') {
        // Approve featured listing
        $stmt = $pdo->prepare("
            UPDATE featured_listings 
            SET status = 'active', approved_by = ?, approved_at = NOW(), notes = ?
            WHERE id = ?
        ");
        $stmt->execute([$adminId, $notes, $featuredId]);
        
        // Update transfer request to be featured
        $stmt = $pdo->prepare("
            UPDATE transfer_requests 
            SET is_featured = 1, featured_until = ?
            WHERE id = ?
        ");
        $stmt->execute([$featured['end_date'], $featured['request_id']]);
        
        // Send approval email
        $emailService = new EmailService($pdo);
        $emailService->sendEmail(
            $featured['email'],
            'Featured Listing Approved!',
            'featured_listing_approved',
            [
                'user_name' => $featured['name'],
                'start_date' => date('F d, Y', strtotime($featured['start_date'])),
                'end_date' => date('F d, Y', strtotime($featured['end_date'])),
                'amount' => 'N$ ' . number_format($featured['amount_paid'], 2)
            ]
        );
        
        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, is_read) 
            VALUES (?, ?, ?, 'success', 0)
        ");
        $stmt->execute([
            $featured['user_id'],
            'Featured Listing Approved',
            'Your transfer request is now featured and will appear at the top of all listings for 7 days!'
        ]);
        
        $message = 'Featured listing approved successfully';
        
    } else {
        // Reject featured listing
        $stmt = $pdo->prepare("
            UPDATE featured_listings 
            SET status = 'rejected', approved_by = ?, approved_at = NOW(), notes = ?
            WHERE id = ?
        ");
        $stmt->execute([$adminId, $notes, $featuredId]);
        
        // Send rejection email
        $emailService = new EmailService($pdo);
        $emailService->sendEmail(
            $featured['email'],
            'Featured Listing Request Update',
            'featured_listing_rejected',
            [
                'user_name' => $featured['name'],
                'reason' => $notes ?: 'Payment verification failed. Please resubmit with correct payment proof.',
                'amount' => 'N$ ' . number_format($featured['amount_paid'], 2)
            ]
        );
        
        // Create notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, is_read) 
            VALUES (?, ?, ?, 'error', 0)
        ");
        $stmt->execute([
            $featured['user_id'],
            'Featured Listing Not Approved',
            'Your featured listing request was not approved. Reason: ' . ($notes ?: 'Payment verification failed')
        ]);
        
        $message = 'Featured listing rejected';
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);

} catch (PDOException $e) {
    error_log("[v0] Featured listing approval error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to process request']);
}
?>
