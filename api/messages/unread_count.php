<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/MessageService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    echo json_encode(['success' => false, 'count' => 0]);
    exit;
}

$messageService = new MessageService($pdo);
$count = $messageService->getUnreadCount(Auth::id());

echo json_encode(['success' => true, 'count' => $count]);
?>
