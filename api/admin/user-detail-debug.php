<?php
/**
 * DEBUG VERSION - User Detail API
 * This version outputs detailed error information
 */

// Prevent any output before headers
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the start
error_log("[DEBUG] user-detail-debug.php started at " . date('Y-m-d H:i:s'));

try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    
    error_log("[DEBUG] Files loaded successfully");
    
    // Force JSON header BEFORE any output
    if (!headers_sent($file, $line)) {
        header('Content-Type: application/json');
        error_log("[DEBUG] JSON header set successfully");
    } else {
        error_log("[DEBUG] Headers already sent in $file on line $line");
    }
    
    // Check authentication
    if (!Auth::check()) {
        error_log("[DEBUG] Auth check failed - no session");
        echo json_encode(['success' => false, 'message' => 'Not authenticated', 'debug' => 'Auth::check() returned false']);
        exit;
    }
    
    $currentUser = Auth::user();
    error_log("[DEBUG] Current user: " . json_encode(['id' => $currentUser['id'], 'role' => $currentUser['role']]));
    
    if (!in_array($currentUser['role'], ['admin', 'super_admin', 'sales_admin'])) {
        error_log("[DEBUG] Insufficient permissions - role: " . $currentUser['role']);
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized - admin access required', 'debug' => 'Role: ' . $currentUser['role']]);
        exit;
    }
    
    $userId = $_GET['id'] ?? null;
    error_log("[DEBUG] Requested user ID: " . $userId);
    
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }
    
    // Test database connection
    error_log("[DEBUG] Testing database connection...");
    $testStmt = $pdo->query("SELECT 1");
    error_log("[DEBUG] Database connection successful");
    
    // Query user data
    error_log("[DEBUG] Querying user data...");
    $stmt = $pdo->prepare("
        SELECT u.*, 
               p.bio, p.id_number, p.employer_code, p.qualification,
               p.subjects_taught, p.grades_taught, p.years_experience, p.teaching_phase,
               p.preferred_regions, p.current_school_id, p.current_circuit_id, p.current_region_id,
               s.name as current_school_name,
               c.name as current_circuit_name,
               r.name as current_region_name
        FROM users u
        LEFT JOIN profiles p ON u.id = p.user_id
        LEFT JOIN schools s ON COALESCE(p.current_school_id, u.current_school_id) = s.id
        LEFT JOIN circuits c ON COALESCE(p.current_circuit_id, u.current_circuit_id, s.circuit_id) = c.id
        LEFT JOIN regions r ON COALESCE(p.current_region_id, u.current_region_id, c.region_id) = r.id
        WHERE u.id = ?
    ");
    
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        error_log("[DEBUG] User not found: " . $userId);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    error_log("[DEBUG] User found: " . $user['name']);
    
    // Include profile
    $user['profile'] = [
        'bio' => $user['bio'] ?? '',
        'id_number' => $user['id_number'] ?? '',
        'employer_code' => $user['employer_code'] ?? '',
        'qualification' => $user['qualification'] ?? '',
        'subjects_taught' => $user['subjects_taught'] ?? '',
        'grades_taught' => $user['grades_taught'] ?? '',
        'years_experience' => $user['years_experience'] ?? 0,
        'teaching_phase' => $user['teaching_phase'] ?? '',
        'preferred_regions' => $user['preferred_regions'] ?? '',
        'current_school_name' => $user['current_school_name'] ?? '',
        'current_circuit_name' => $user['current_circuit_name'] ?? '',
        'current_region_name' => $user['current_region_name'] ?? ''
    ];
    
    // Include documents
    error_log("[DEBUG] Querying documents...");
    $docStmt = $pdo->prepare("
        SELECT id, document_type, document_url as file_path, document_url as file_url,
               document_name as original_name, 
               is_verified as verification_status, verified_at, verified_by, created_at
        FROM user_documents 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $docStmt->execute([$userId]);
    $user['documents'] = $docStmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("[DEBUG] Found " . count($user['documents']) . " documents");
    
    error_log("[DEBUG] Sending success response...");
    echo json_encode([
        'success' => true,
        'data' => $user,
        'debug' => [
            'timestamp' => date('Y-m-d H:i:s'),
            'documents_count' => count($user['documents']),
            'profile_loaded' => true
        ]
    ]);
    
    error_log("[DEBUG] Response sent successfully");
    
} catch (PDOException $e) {
    error_log("[DEBUG] PDO Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database error',
        'debug' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
} catch (Exception $e) {
    error_log("[DEBUG] General Exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server error',
        'debug' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}
?>
