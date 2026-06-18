<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/ActivityLogger.php';

requireLogin();
$admin = requireAdminAccess();

$data = json_decode(file_get_contents('php://input'), true);
$userId = (int)($data['user_id'] ?? 0);

if ($userId === 0) {
    jsonResponse(false, 'Invalid user ID');
}

try {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND status = 'banned'");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(false, 'User not found or not banned');
    }

    $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
    $stmt->execute([$userId]);

    // Log activity
    $logger = new ActivityLogger($pdo);
    $logger->log($admin['id'], 'UNBAN_USER', "Unbanned user: {$user['name']}");

    jsonResponse(true, 'User unbanned successfully');

} catch (Exception $e) {
    error_log("Unban user error: " . $e->getMessage());
    jsonResponse(false, 'Error unbanning user');
}
?>
