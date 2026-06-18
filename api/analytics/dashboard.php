<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/Analytics.php';

header('Content-Type: application/json');

// Check admin authentication
if (!Auth::check() || Auth::user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

try {
    $analytics = new Analytics($pdo);
    
    $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $endDate = $_GET['end_date'] ?? date('Y-m-d');
    
    $stats = $analytics->getDashboardStats($startDate, $endDate);
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
    
} catch (Exception $e) {
    error_log("Analytics dashboard error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load analytics']);
}
