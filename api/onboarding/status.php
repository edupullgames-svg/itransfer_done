<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
$stmt->execute([$user_id]);
$preferences = $stmt->fetch();

echo json_encode([
    'success' => true,
    'onboarded' => $preferences ? true : false,
    'preferences' => $preferences
]);
?>
