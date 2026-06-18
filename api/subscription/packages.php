<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/SubscriptionService.php';

$service = new SubscriptionService($pdo);
$packages = $service->getPackages();

echo json_encode(['success' => true, 'data' => $packages]);
?>
