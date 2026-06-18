<?php
/**
 * Get Teaching Profile API
 * Returns complete teaching profile including all phases
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'sales_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

try {
    $userId = $_GET['user_id'] ?? null;
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.name,
            u.email,
            u.phone
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("
        SELECT 
            upa.phase,
            upa.grade_level,
            upa.is_primary_assignment,
            s.id as subject_id,
            s.name as subject_name
        FROM user_phase_assignments upa
        JOIN subjects s ON upa.subject_id = s.id
        WHERE upa.user_id = ?
        ORDER BY upa.is_primary_assignment DESC, upa.phase, upa.grade_level, s.name
    ");
    $stmt->execute([$userId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $phaseData = [];
    $phases = [];
    
    foreach ($assignments as $assignment) {
        $phase = $assignment['phase'];
        
        if (!isset($phaseData[$phase])) {
            $phaseData[$phase] = [
                'phase' => $phase,
                'is_primary' => (bool)$assignment['is_primary_assignment'],
                'grades' => [],
                'subjects' => []
            ];
            $phases[] = $phase;
        }
        
        // Add grade if not already in array
        if (!in_array($assignment['grade_level'], $phaseData[$phase]['grades'])) {
            $phaseData[$phase]['grades'][] = $assignment['grade_level'];
        }
        
        // Add subject if not already in array
        $subjectExists = false;
        foreach ($phaseData[$phase]['subjects'] as $subject) {
            if ($subject['id'] == $assignment['subject_id']) {
                $subjectExists = true;
                break;
            }
        }
        
        if (!$subjectExists) {
            $phaseData[$phase]['subjects'][] = [
                'id' => $assignment['subject_id'],
                'name' => $assignment['subject_name']
            ];
        }
    }
    
    // Sort grades within each phase
    foreach ($phaseData as &$data) {
        sort($data['grades']);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'profile' => $profile ?: false,
            'phases' => $phases,
            'phase_details' => array_values($phaseData)
        ]
    ]);
    
} catch (Exception $e) {
    error_log("[v0] Get Teaching Profile Error for user $userId: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
