<?php
// Simplified dashboard with better error handling
// Use this as a replacement if dashboard.php keeps failing

ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    require_once __DIR__ . '/../config.php';
} catch (Exception $e) {
    die("ERROR loading config.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/../includes/Auth.php';
} catch (Exception $e) {
    die("ERROR loading Auth.php: " . $e->getMessage());
}

try {
    requireLogin();
    $adminUser = requireAdminAccess();
} catch (Exception $e) {
    die("ERROR with authentication: " . $e->getMessage());
}

// Check if account manager needs redirect
$isAccountManager = Auth::isAccountManager();
if ($isAccountManager) {
    header('Location: ' . BASE_PATH . '/admin/account-manager.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - iTransfer Namibia</title>
    <style>
        body { 
            font-family: system-ui, -apple-system, sans-serif; 
            max-width: 1200px; 
            margin: 50px auto; 
            padding: 20px; 
            background: #f5f5f5;
        }
        .success {
            background: #4CAF50;
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        h1 { color: #333; }
        .info { background: white; padding: 20px; border-radius: 8px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="success">
        <h1>✓ Admin Dashboard Access Successful!</h1>
        <p>Welcome, <?= htmlspecialchars($adminUser['username'] ?? 'Admin') ?></p>
    </div>
    
    <div class="info">
        <h2>Debug Information</h2>
        <p><strong>User ID:</strong> <?= htmlspecialchars($adminUser['id'] ?? 'N/A') ?></p>
        <p><strong>Role:</strong> <?= htmlspecialchars($adminUser['role'] ?? 'N/A') ?></p>
        <p><strong>Is Account Manager:</strong> <?= $isAccountManager ? 'Yes' : 'No' ?></p>
        <p><strong>BASE_PATH:</strong> <?= BASE_PATH ?></p>
    </div>

    <div class="info">
        <h2>Navigation</h2>
        <p><a href="<?= BASE_PATH ?>/admin/user-detail.php">→ Go to User Management</a></p>
        <p><a href="<?= BASE_PATH ?>/admin/users.php">→ Go to Users List</a></p>
        <p><a href="<?= BASE_PATH ?>/admin/">→ Back to Admin Login</a></p>
    </div>
</body>
</html>
