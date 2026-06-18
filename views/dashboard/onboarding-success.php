<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

// Mark onboarding as complete in DB
$pdo = $GLOBALS['pdo']; // Assuming global PDO from config
$stmt = $pdo->prepare("UPDATE users SET onboarding_completed = 1 WHERE id = ?");
$stmt->execute([Auth::id()]);
$_SESSION['onboarding_completed'] = 1;

header('Location: ' . BASE_PATH . '/dashboard');
exit;
?>
