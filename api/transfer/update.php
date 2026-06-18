<?php
/**
 * Transfer Request Update API
 * Fixed SQL column names to match database schema
 * Enhanced to support urgency, transfer_type, reason, and destination updates
 * v2.8.0: Now triggers match recalculation after updates
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';
requireLogin();

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $request_id = $data['request_id'] ?? null;
    $notes = $data['notes'] ?? '';
    $reason = $data['reason'] ?? '';
    $grades = $data['grades'] ?? '';
    $subjects = $data['subjects'] ?? [];
    $destinations = $data['destinations'] ?? [];
    $destinationSchool = trim($data['destination_school'] ?? '');
    $urgency = $data['urgency'] ?? 'normal';
    $transfer_type = $data['transfer_type'] ?? 'either';
    
    // Validate urgency and transfer_type values
    $validUrgency = ['normal', 'urgent', 'flexible'];
    $validTransferType = ['mutual', 'one_way', 'either'];
    
    if (!in_array($urgency, $validUrgency)) {
        $urgency = 'normal';
    }
    if (!in_array($transfer_type, $validTransferType)) {
        $transfer_type = 'either';
    }
    
    if (!$request_id) {
        echo json_encode(['success' => false, 'message' => 'Request ID required']);
        exit;
    }
    
    $user = getCurrentUser();
    
    // Verify ownership and check if editing is allowed
    $stmt = $pdo->prepare("SELECT user_id, status FROM transfer_requests WHERE id = ?");
    $stmt->execute([$request_id]);
    $transfer = $stmt->fetch();
    
    if (!$transfer || $transfer['user_id'] != $user['id']) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    if (in_array($transfer['status'], ['matched', 'completed', 'cancelled'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot edit transfer requests with status: ' . $transfer['status']
        ]);
        exit;
    }
    
    $desiredRegionId = null;
    $desiredCircuitId = null;
    
    if (!empty($destinations) && isset($destinations[0])) {
        $desiredRegionId = $destinations[0]['region_id'] ?? null;
        $desiredCircuitId = $destinations[0]['circuit_id'] ?? null;
        
        // Convert empty strings to null
        if ($desiredRegionId === '' || $desiredRegionId === 'null') $desiredRegionId = null;
        if ($desiredCircuitId === '' || $desiredCircuitId === 'null') $desiredCircuitId = null;
    }
    
    $stmt = $pdo->prepare("
        UPDATE transfer_requests 
        SET 
            notes = ?, 
            reason = ?, 
            urgency = ?,
            transfer_type = ?,
            grades = ?, 
            subjects = ?,
            desired_region_id = ?,
            desired_circuit_id = ?,
            desired_school = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([
        $notes,
        $reason,
        $urgency,
        $transfer_type,
        $grades,
        is_array($subjects) ? json_encode($subjects) : $subjects,
        $desiredRegionId,
        $desiredCircuitId,
        $destinationSchool,
        $request_id
    ]);
    
    if ($desiredRegionId) {
        try {
            // Get region name
            $regionStmt = $pdo->prepare("SELECT name FROM regions WHERE id = ?");
            $regionStmt->execute([$desiredRegionId]);
            $region = $regionStmt->fetch();
            
            $circuitName = null;
            if ($desiredCircuitId) {
                $circuitStmt = $pdo->prepare("SELECT name FROM circuits WHERE id = ?");
                $circuitStmt->execute([$desiredCircuitId]);
                $circuit = $circuitStmt->fetch();
                $circuitName = $circuit['name'] ?? null;
            }
            
            // Update text columns for display
            $updateStmt = $pdo->prepare("
                UPDATE transfer_requests 
                SET desired_region = ?, desired_circuit = ?
                WHERE id = ?
            ");
            $updateStmt->execute([
                $region['name'] ?? null,
                $circuitName,
                $request_id
            ]);
        } catch (Exception $e) {
            error_log("Region/circuit name update error: " . $e->getMessage());
        }
    }
    
    // Update transfer_request_destinations table
    if ($desiredRegionId) {
        try {
            // Delete old destinations
            $stmt = $pdo->prepare("DELETE FROM transfer_request_destinations WHERE request_id = ?");
            $stmt->execute([$request_id]);
            
            // Insert new destination
            $stmt = $pdo->prepare("
                INSERT INTO transfer_request_destinations (request_id, region_id, circuit_id, school_id)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $request_id,
                $desiredRegionId,
                $desiredCircuitId,
                null
            ]);
        } catch (Exception $e) {
            error_log("transfer_request_destinations update error: " . $e->getMessage());
        }
    }
    
    try {
        $auditStmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at)
            VALUES (?, 'update_transfer', 'transfer_request', ?, ?, ?, NOW())
        ");
        $auditStmt->execute([
            $user['id'],
            $request_id,
            json_encode([
                'fields_updated' => ['notes', 'reason', 'urgency', 'transfer_type', 'grades', 'subjects', 'destination'],
                'urgency' => $urgency,
                'transfer_type' => $transfer_type
            ]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        error_log("Audit log error: " . $e->getMessage());
    }
    
    require_once __DIR__ . '/../../includes/Toast.php';
    Toast::show('Transfer request updated successfully', 'success');
    
    // v2.8.0: Recalculate matches after updating transfer request
    // Location changes can significantly affect match scores
    try {
        $matchingEngine = new UnifiedMatchingEngine($pdo);
        $matches = $matchingEngine->calculateMatchesForUser($user['id'], 100);
        error_log("transfer/update: Recalculated " . count($matches) . " matches for user {$user['id']} after updating request $request_id");
    } catch (Throwable $e) {
        // Non-critical - matches will be calculated by cron if this fails
        error_log("transfer/update: Match recalculation error (non-critical): " . $e->getMessage());
    }
    
    echo json_encode(['success' => true, 'message' => 'Request updated successfully']);
    
} catch (Exception $e) {
    error_log("Transfer update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
