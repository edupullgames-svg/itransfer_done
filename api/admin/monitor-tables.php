<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

try {
    $required_tables = [
        'email_priority_queue',
        'email_delivery_log',
        'system_settings',
        'users',
        'transfer_requests',
        'notifications'
    ];
    
    $tables = [];
    foreach ($required_tables as $table) {
        try {
            $stmt = $pdo->query("SELECT 1 FROM $table LIMIT 1");
            $tables[$table] = true;
        } catch (Exception $e) {
            $tables[$table] = false;
        }
    }
    
    echo json_encode([
        'success' => true,
        'tables' => $tables
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
