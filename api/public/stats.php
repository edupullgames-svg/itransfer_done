<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';

try {
    // Count teachers (users with role 'teacher', 'hod', or 'principal')
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('teacher', 'hod', 'principal') AND status = 'active'");
    $teachers = $stmt->fetchColumn();

    // Count schools
    $stmt = $pdo->query("SELECT COUNT(*) FROM schools");
    $schools = $stmt->fetchColumn();

    // Count regions (distinct regions from schools or users)
    // Since we have a regions table, let's count that
    $stmt = $pdo->query("SELECT COUNT(*) FROM regions");
    $regions = $stmt->fetchColumn();

    // Count circuits
    $stmt = $pdo->query("SELECT COUNT(*) FROM circuits");
    $circuits = $stmt->fetchColumn();

    // Count active transfer requests
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'");
    $requests = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => [
            'teachers' => $teachers,
            'schools' => $schools,
            'regions' => $regions,
            'circuits' => $circuits,
            'requests' => $requests
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error fetching stats']);
}
?>
