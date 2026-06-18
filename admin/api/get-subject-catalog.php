<?php
/**
 * API: Get complete subject catalog
 * For admin tools only
 */
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

// Simple admin check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

try {
    // Check if table exists
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'subject_catalog'");
    if (!$checkStmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Subject catalog table does not exist',
            'data' => [],
            'total' => 0
        ]);
        exit;
    }
    
    $stmt = $pdo->query("
        SELECT 
            id,
            phase,
            subject_name,
            subject_type,
            display_order,
            is_active,
            created_at
        FROM subject_catalog
        WHERE is_active = 1
        ORDER BY 
            FIELD(phase, 'Junior Primary', 'Upper Primary', 'Junior Secondary', 'Senior Secondary'),
            subject_type, 
            display_order, 
            subject_name
    ");
    
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by phase for easier viewing
    $grouped = [];
    foreach ($subjects as $subject) {
        $phase = $subject['phase'];
        if (!isset($grouped[$phase])) {
            $grouped[$phase] = [];
        }
        $grouped[$phase][] = $subject;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $subjects,
        'grouped' => $grouped,
        'total' => count($subjects),
        'phases' => array_keys($grouped)
    ]);
    
} catch (Exception $e) {
    error_log("[v0] Get subject catalog error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
