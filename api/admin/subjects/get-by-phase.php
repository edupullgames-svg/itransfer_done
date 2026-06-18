<?php
/**
 * Admin API: Get Subjects by Teaching Phase
 * Returns subject list filtered by Namibian education phase
 * For admin user management filters
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

// Require admin access
requireLogin();
$adminUser = requireAdminAccess();

try {
    $phase = $_GET['phase'] ?? '';
    
    if (empty($phase)) {
        echo json_encode([
            'success' => true, 
            'subjects' => [],
            'message' => 'No phase specified'
        ]);
        exit;
    }
    
    // Convert from kebab-case or any format to "Title Case"
    $normalizedPhase = ucwords(str_replace(['-', '_'], ' ', strtolower($phase)));
    
    // Validate phase
    $validPhases = ['Junior Primary', 'Upper Primary', 'Junior Secondary', 'Senior Secondary'];
    if (!in_array($normalizedPhase, $validPhases)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid phase: ' . $phase,
            'subjects' => []
        ]);
        exit;
    }
    
    // Check if subject_catalog table exists
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'subject_catalog'");
    if (!$checkStmt->fetch()) {
        echo json_encode([
            'success' => false, 
            'message' => 'Subject catalog not configured',
            'subjects' => []
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            id,
            subject_name,
            subject_type,
            display_order
        FROM subject_catalog
        WHERE phase = ?
        AND is_active = 1
        ORDER BY 
            CASE subject_type
                WHEN 'Compulsory' THEN 1
                WHEN 'Core' THEN 2
                WHEN 'Language' THEN 3
                WHEN 'Elective' THEN 4
                WHEN 'Practical' THEN 5
                ELSE 6
            END,
            display_order,
            subject_name
    ");
    $stmt->execute([$normalizedPhase]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'phase' => $normalizedPhase,
        'subjects' => $subjects,
        'subjects_count' => count($subjects)
    ]);
    
} catch (Exception $e) {
    error_log("Admin get subjects by phase error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server error occurred',
        'subjects' => []
    ]);
}
