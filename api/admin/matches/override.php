<?php
/**
 * Admin Match Override API
 * Allows super admins to force create or modify matches
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check authentication
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only super admins can override
$currentUser = Auth::user();
if ($currentUser['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only super administrators can use override']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userA = $input['user_a'] ?? null;
    $userB = $input['user_b'] ?? null;
    $overrideScore = $input['override_score'] ?? null;
    
    if (!$userA || !$userB) {
        echo json_encode(['success' => false, 'message' => 'Both User A and User B are required']);
        exit;
    }
    
    // Find user A by ID or email
    $stmtA = $pdo->prepare("SELECT id FROM users WHERE id = ? OR email = ? LIMIT 1");
    $stmtA->execute([$userA, $userA]);
    $userAData = $stmtA->fetch(PDO::FETCH_ASSOC);
    
    if (!$userAData) {
        echo json_encode(['success' => false, 'message' => 'User A not found']);
        exit;
    }
    
    // Find user B by ID or email
    $stmtB = $pdo->prepare("SELECT id FROM users WHERE id = ? OR email = ? LIMIT 1");
    $stmtB->execute([$userB, $userB]);
    $userBData = $stmtB->fetch(PDO::FETCH_ASSOC);
    
    if (!$userBData) {
        echo json_encode(['success' => false, 'message' => 'User B not found']);
        exit;
    }
    
    $userAId = $userAData['id'];
    $userBId = $userBData['id'];
    
    // Ensure user_a_id < user_b_id for consistency
    if ($userAId > $userBId) {
        $temp = $userAId;
        $userAId = $userBId;
        $userBId = $temp;
    }
    
    // Check if match already exists
    $checkStmt = $pdo->prepare("SELECT id FROM match_scores WHERE user_a_id = ? AND user_b_id = ?");
    $checkStmt->execute([$userAId, $userBId]);
    $existingMatch = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    $score = $overrideScore ? (int)$overrideScore : 100;
    
    // Get active transfer request IDs for both users (required for match_scores)
    $stmtReqA = $pdo->prepare("SELECT id FROM transfer_requests WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
    $stmtReqA->execute([$userAId]);
    $reqAData = $stmtReqA->fetch(PDO::FETCH_ASSOC);
    
    $stmtReqB = $pdo->prepare("SELECT id FROM transfer_requests WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
    $stmtReqB->execute([$userBId]);
    $reqBData = $stmtReqB->fetch(PDO::FETCH_ASSOC);
    
    $requestAId = $reqAData['id'] ?? null;
    $requestBId = $reqBData['id'] ?? null;
    
    if ($existingMatch) {
        // Update existing match
        // FIX: Use correct column names (location_score, phase_score, etc.)
        $updateStmt = $pdo->prepare("
            UPDATE match_scores 
            SET total_score = ?,
                location_score = ?,
                phase_score = ?,
                subject_score = ?,
                grade_score = ?,
                is_mutual_match = 1,
                match_quality = 'admin_override',
                last_calculated = NOW()
            WHERE id = ?
        ");
        // Location gets 50 (max), phase 20 (max), subject 15 (max), grade 15 (max) for admin overrides
        $locationScore = min(50, $score * 0.5);
        $phaseScore = min(20, $score * 0.2);
        $subjectScore = min(15, $score * 0.15);
        $gradeScore = min(15, $score * 0.15);
        
        $updateStmt->execute([
            $score,
            $locationScore,
            $phaseScore,
            $subjectScore,
            $gradeScore,
            $existingMatch['id']
        ]);
        
        $matchId = $existingMatch['id'];
        $action = 'updated';
    } else {
        // Create new match
        // FIX: Use correct column names (location_score, phase_score, etc.)
        $locationScore = min(50, $score * 0.5);
        $phaseScore = min(20, $score * 0.2);
        $subjectScore = min(15, $score * 0.15);
        $gradeScore = min(15, $score * 0.15);
        
        $insertStmt = $pdo->prepare("
            INSERT INTO match_scores (
                user_a_id, user_b_id, request_a_id, request_b_id,
                location_score, phase_score, subject_score, grade_score, total_score,
                is_mutual_match, match_quality, last_calculated, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'admin_override', NOW(), NOW())
        ");
        $insertStmt->execute([
            $userAId, $userBId, $requestAId, $requestBId,
            $locationScore, $phaseScore, $subjectScore, $gradeScore, $score
        ]);
        
        $matchId = $pdo->lastInsertId();
        $action = 'created';
    }
    
    // Log the override action
    error_log("[ADMIN_OVERRIDE] Super Admin {$currentUser['id']} ({$currentUser['email']}) {$action} match #{$matchId} between users {$userAId} and {$userBId} with score {$score}");
    
    echo json_encode([
        'success' => true,
        'message' => "Match {$action} successfully via admin override",
        'match_id' => $matchId,
        'action' => $action,
        'score' => $score
    ]);
    
} catch (PDOException $e) {
    error_log("Admin override DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error during override',
        'error' => $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Admin override error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error during override',
        'error' => $e->getMessage()
    ]);
}
