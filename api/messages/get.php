<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/MessageService.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['conversation_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing conversation_id']);
    exit;
}

$messageService = new MessageService($pdo);
$messages = $messageService->getMessages($_GET['conversation_id'], Auth::id());

echo json_encode(['success' => true, 'messages' => $messages]);
?>
