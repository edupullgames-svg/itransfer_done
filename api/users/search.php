<?php
/**
 * User Search API
 * Search for users by name or email for escrow offers
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = Auth::id();
$query = trim($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Query too short']);
    exit;
}

try {
    $searchTerm = "%{$query}%";
    
    $stmt = $pdo->prepare("
        SELECT id, name, email, profile_picture 
        FROM users 
        WHERE (name LIKE ? OR email LIKE ?)
          AND id != ?
          AND status = 'active'
        ORDER BY name ASC
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $userId]);
    $users = $stmt->fetchAll();
    
    // Sanitize profile pictures
    foreach ($users as &$user) {
        if (empty($user['profile_picture'])) {
            $user['profile_picture'] = BASE_PATH . '/assets/images/avatars/male.webp';
        }
    }
    
    echo json_encode(['success' => true, 'users' => $users]);
} catch (PDOException $e) {
    error_log("User search error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Search failed']);
}
