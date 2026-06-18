<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/SchoolService.php';

$service = new SchoolService($pdo);
echo json_encode(['success' => true, 'data' => $service->getAllCircuits()]);
?>
