<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// This is a "Nuclear Option" API endpoint designed to bypass all complex filtering
// and return exactly what is in the database, for debugging purposes.

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Basic Admin Check
if (!Auth::check()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // 1. Simple fetch of all non-admin users
    // We select specifically the columns we know exist, no wildcards, no joins
    $sql = "SELECT id, name, email, role, status, approval_status, created_at FROM users WHERE role != 'super_admin' AND email != 'admin@itransfernamibia.com' ORDER BY id DESC LIMIT 50";
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Get total count
    $countStmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total = $countStmt->fetchColumn();

    // 3. Return raw data
    echo json_encode([
        'success' => true,
        'data' => $users,
        'total_records_in_db' => $total,
        'message' => 'Fetched from users_debug.php (Nuclear Option)',
        'db_connected' => true,
        'db_name' => DB_NAME
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database Error: ' . $e->getMessage(),
        'db_connected' => false
    ]);
}
?>
