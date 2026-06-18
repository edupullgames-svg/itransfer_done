<?php
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

@ob_end_clean();
ob_start();

header('Content-Type: application/json; charset=utf-8');

try {
    if (!Auth::check() || !Auth::isAdmin()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $pdo = $GLOBALS['pdo'];
    
    if (!$pdo) {
        throw new Exception('Database connection not available');
    }

    // Get users with their match counts for easier testing
    $stmt = $pdo->query("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.role,
            u.approval_status,
            u.primary_teaching_phase,
            COUNT(DISTINCT CASE 
                WHEN ms.user_a_id = u.id THEN ms.user_b_id 
                WHEN ms.user_b_id = u.id THEN ms.user_a_id 
            END) as raw_match_count
        FROM users u
        LEFT JOIN match_scores ms ON (u.id = ms.user_a_id OR u.id = ms.user_b_id) AND ms.total_score >= 40
        WHERE u.role IN ('Teacher', 'HOD', 'Principal')
        GROUP BY u.id, u.name, u.email, u.role, u.approval_status, u.primary_teaching_phase
        HAVING raw_match_count > 0 OR u.approval_status = 'approved'
        ORDER BY raw_match_count DESC, u.name ASC
        LIMIT 100
    ");
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'users' => $users]);

} catch (Exception $e) {
    @ob_end_clean();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}

ob_end_flush();
