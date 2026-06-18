<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/EmailService.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin', 'account_manager'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $userAId = (int)($input['user_a_id'] ?? 0);
    $userBId = (int)($input['user_b_id'] ?? 0);

    if (!$userAId || !$userBId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing user IDs']);
        exit;
    }

    error_log("=== MATCH NOTIFICATION START ===");
    error_log("User A ID: {$userAId}, User B ID: {$userBId}");

    // Subjects and grades are stored directly in transfer_requests table as comma-separated or JSON
    $stmt = $pdo->prepare("
        SELECT 
            ms.*,
            -- User A details
            ua.id as user_a_id,
            ua.name as user_a_name,
            ua.email as user_a_email,
            ua.phone as user_a_phone,
            ua.gender as user_a_gender,
            ua.role as user_a_role,
            ua.profile_picture_url as user_a_photo,
            pa.teaching_phases as user_a_teaching_phases,
            pa.primary_teaching_phase as user_a_primary_phase,
            tra.subjects as user_a_subjects,
            tra.grades as user_a_grades,
            tra.current_region,
            tra.current_circuit,
            tra.current_school,
            tra.desired_region,
            tra.desired_circuit,
            tra.desired_school,
            -- User B details
            ub.id as user_b_id,
            ub.name as user_b_name,
            ub.email as user_b_email,
            ub.phone as user_b_phone,
            ub.gender as user_b_gender,
            ub.role as user_b_role,
            ub.profile_picture_url as user_b_photo,
            pb.teaching_phases as user_b_teaching_phases,
            pb.primary_teaching_phase as user_b_primary_phase,
            trb.subjects as user_b_subjects,
            trb.grades as user_b_grades,
            trb.current_region as user_b_current_region,
            trb.current_circuit as user_b_current_circuit,
            trb.current_school as user_b_current_school,
            trb.desired_region as user_b_desired_region,
            trb.desired_circuit as user_b_desired_circuit,
            trb.desired_school as user_b_desired_school
        FROM match_scores ms
        LEFT JOIN users ua ON ms.user_a_id = ua.id
        LEFT JOIN profiles pa ON ua.id = pa.user_id
        LEFT JOIN transfer_requests tra ON ua.id = tra.user_id AND tra.status IN ('active', 'open', 'pending')
        LEFT JOIN users ub ON ms.user_b_id = ub.id
        LEFT JOIN profiles pb ON ub.id = pb.user_id
        LEFT JOIN transfer_requests trb ON ub.id = trb.user_id AND trb.status IN ('active', 'open', 'pending')
        WHERE ms.user_a_id = ? AND ms.user_b_id = ?
        LIMIT 1
    ");
    $stmt->execute([$userAId, $userBId]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$match) {
        error_log("Match not found for User A: {$userAId}, User B: {$userBId}");
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Match not found']);
        exit;
    }

    error_log("Match found. User A: {$match['user_a_name']} ({$match['user_a_email']}), User B: {$match['user_b_name']} ({$match['user_b_email']})");

    $processSubjectsGrades = function($data) {
        if (empty($data)) return 'Not specified';
        $decoded = @json_decode($data, true);
        if (is_array($decoded)) {
            return implode(', ', array_slice($decoded, 0, 5));
        }
        return $data;
    };

    $userASubjects = $processSubjectsGrades($match['user_a_subjects'] ?? '');
    $userAGrades = $processSubjectsGrades($match['user_a_grades'] ?? '');
    $userBSubjects = $processSubjectsGrades($match['user_b_subjects'] ?? '');
    $userBGrades = $processSubjectsGrades($match['user_b_grades'] ?? '');

    $emailService = new EmailService($pdo);
    $baseUrl = defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com';
    
    $emailDataA = [
        'recipient_name' => $match['user_a_name'],
        'match_user_id' => $match['user_b_id'], // For profile link
        'match_name' => $match['user_b_name'],
        'match_email' => $match['user_b_email'],
        'match_phone' => $match['user_b_phone'] ?? 'Not provided',
        'match_photo' => $match['user_b_photo'],
        'match_gender' => $match['user_b_gender'],
        'match_role' => $match['user_b_role'] ?? 'teacher',
        'match_teaching_phase' => $match['user_b_primary_phase'] ?? '',
        'match_current_region' => $match['user_b_current_region'] ?? 'Not specified',
        'match_current_circuit' => $match['user_b_current_circuit'] ?? 'Not specified',
        'match_current_school' => $match['user_b_current_school'] ?? 'Not specified',
        'match_desired_region' => $match['user_b_desired_region'] ?? 'Not specified',
        'match_desired_circuit' => $match['user_b_desired_circuit'] ?? 'Not specified',
        'match_desired_school' => $match['user_b_desired_school'] ?? 'Not specified',
        'match_subjects' => $userBSubjects,
        'match_grades' => $userBGrades,
        'match_score' => round($match['total_score']),
        'region_score' => round($match['region_score']),
        'circuit_score' => round($match['circuit_score']),
        'subjects_score' => round($match['subjects_score']),
        'grades_score' => round($match['grades_score']),
        'view_url' => $baseUrl . '/views/dashboard/matches.php'
    ];
    
    error_log("Sending email to User A: {$match['user_a_email']}");
    $resultA = $emailService->send(
        $match['user_a_email'],
        "Excellent Match Found - {$match['user_b_name']} ({$match['total_score']}% Compatibility)",
        'admin_match_notification',
        $emailDataA
    );
    error_log("User A email result: " . json_encode($resultA));
    
    $emailDataB = [
        'recipient_name' => $match['user_b_name'],
        'match_user_id' => $match['user_a_id'], // For profile link
        'match_name' => $match['user_a_name'],
        'match_email' => $match['user_a_email'],
        'match_phone' => $match['user_a_phone'] ?? 'Not provided',
        'match_photo' => $match['user_a_photo'],
        'match_gender' => $match['user_a_gender'],
        'match_role' => $match['user_a_role'] ?? 'teacher',
        'match_teaching_phase' => $match['user_a_primary_phase'] ?? '',
        'match_current_region' => $match['current_region'] ?? 'Not specified',
        'match_current_circuit' => $match['current_circuit'] ?? 'Not specified',
        'match_current_school' => $match['current_school'] ?? 'Not specified',
        'match_desired_region' => $match['desired_region'] ?? 'Not specified',
        'match_desired_circuit' => $match['desired_circuit'] ?? 'Not specified',
        'match_desired_school' => $match['desired_school'] ?? 'Not specified',
        'match_subjects' => $userASubjects,
        'match_grades' => $userAGrades,
        'match_score' => round($match['total_score']),
        'region_score' => round($match['region_score']),
        'circuit_score' => round($match['circuit_score']),
        'subjects_score' => round($match['subjects_score']),
        'grades_score' => round($match['grades_score']),
        'view_url' => $baseUrl . '/views/dashboard/matches.php'
    ];
    
    error_log("Sending email to User B: {$match['user_b_email']}");
    $resultB = $emailService->send(
        $match['user_b_email'],
        "Excellent Match Found - {$match['user_a_name']} ({$match['total_score']}% Compatibility)",
        'admin_match_notification',
        $emailDataB
    );
    error_log("User B email result: " . json_encode($resultB));

    $stmt = $pdo->prepare("
        UPDATE match_scores 
        SET notified_at = NOW() 
        WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
    ");
    $stmt->execute([$userAId, $userBId, $userBId, $userAId]);

    $bothSent = (is_array($resultA) && $resultA['success']) && (is_array($resultB) && $resultB['success']);
    $oneSent = (is_array($resultA) && $resultA['success']) || (is_array($resultB) && $resultB['success']);
    
    if ($bothSent) {
        $message = "Both users received emails successfully via " . $resultA['method'];
        error_log("=== SUCCESS: {$message} ===");
        echo json_encode([
            'success' => true, 
            'message' => $message,
            'details' => [
                'user_a' => $resultA,
                'user_b' => $resultB
            ]
        ]);
    } elseif ($oneSent) {
        $message = "Only one user received email. Check logs for details.";
        error_log("=== PARTIAL: {$message} ===");
        echo json_encode([
            'success' => false, 
            'message' => $message,
            'details' => [
                'user_a' => $resultA,
                'user_b' => $resultB
            ]
        ]);
    } else {
        // Neither email was actually sent - they were queued or failed
        $methodA = is_array($resultA) ? $resultA['method'] : 'unknown';
        $methodB = is_array($resultB) ? $resultB['method'] : 'unknown';
        $message = "Emails could not be delivered. Status: User A ({$methodA}), User B ({$methodB}). Check server logs for SMTP errors.";
        error_log("=== FAILURE: {$message} ===");
        error_log("SMTP Configuration Issue - emails were queued but not sent");
        echo json_encode([
            'success' => false, 
            'message' => $message,
            'details' => [
                'user_a' => $resultA,
                'user_b' => $resultB,
                'smtp_error' => isset($resultA['smtp_error']) ? $resultA['smtp_error'] : 'Check email_queue table'
            ]
        ]);
    }

} catch (Exception $e) {
    error_log("=== NOTIFY MATCH ERROR ===");
    error_log("Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
