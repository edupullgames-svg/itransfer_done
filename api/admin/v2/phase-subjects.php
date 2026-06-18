<?php
/**
 * Phase Subjects API
 * Get available subjects for a specific phase
 * Method: GET
 */

require_once __DIR__ . '/../../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $admin = requireAdminAccess();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(false, 'Method not allowed', [], 405);
    }
    
    $phase = $_GET['phase'] ?? null;
    
    if (!$phase) {
        jsonResponse(false, 'Phase parameter is required', [], 400);
    }
    
    if (!class_exists('PhaseManagementService')) {
        error_log("[Phase Subjects API] PhaseManagementService class not found");
        jsonResponse(false, 'PhaseManagementService not available', [], 500);
    }
    
    $phaseService = new PhaseManagementService($pdo);
    
    try {
        $subjects = $phaseService->getSubjectsForPhase($phase);
        $grades = $phaseService->getGradesForPhase($phase);
    } catch (Exception $e) {
        error_log("[Phase Subjects API] Error getting phase data: " . $e->getMessage());
        // Return empty arrays instead of failing completely
        $subjects = [];
        $grades = [];
    }
    
    if (!is_array($subjects)) {
        $subjects = [];
    }
    if (!is_array($grades)) {
        $grades = [];
    }
    
    error_log("[Phase Subjects API] Returning data for phase '$phase': " . count($subjects) . " subjects, " . count($grades) . " grades");
    
    jsonResponse(true, 'Data fetched successfully', [
        'data' => [
            'subjects' => $subjects,
            'grades' => $grades
        ]
    ]);
    
} catch (Exception $e) {
    error_log("[Phase Subjects API] Fatal Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    jsonResponse(false, 'Failed to fetch phase data: ' . $e->getMessage(), [], 500);
}
