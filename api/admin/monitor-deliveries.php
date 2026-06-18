<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("
        SELECT to_email, subject, transport, status, created_at
        FROM email_delivery_log
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'deliveries' => $deliveries
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'deliveries' => []
    ]);
}
