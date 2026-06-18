<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

try {
    
    // Get total teachers
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
    $totalTeachers = $stmt->fetchColumn();
    
    // Get total HODs
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hod'");
    $totalHODs = $stmt->fetchColumn();
    
    // Get total principals
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'principal'");
    $totalPrincipals = $stmt->fetchColumn();

    // Get total schools
    $stmt = $pdo->query("SELECT COUNT(*) FROM schools");
    $totalSchools = $stmt->fetchColumn();

    // Get total regions covered (always 14 for Namibia)
    $stmt = $pdo->query("SELECT COUNT(*) FROM regions");
    $regionsCovered = $stmt->fetchColumn();

    // Get total circuits
    $stmt = $pdo->query("SELECT COUNT(*) FROM circuits");
    $totalCircuits = $stmt->fetchColumn();

    // Get total transfer requests posted
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests");
    $totalRequests = $stmt->fetchColumn();
    
    // Get successful transfers (status = 'successful' or 'completed')
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status IN ('successful', 'completed')");
    $successfulTransfers = $stmt->fetchColumn();
    
    // Get active featured listings
    $stmt = $pdo->query("SELECT COUNT(*) FROM featured_listings WHERE status = 'active' AND end_date >= CURDATE()");
    $activeFeatured = $stmt->fetchColumn();
    
    // Get active requests (not expired, cancelled, or completed)
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'");
    $activeRequests = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => [
            // For home page
            'teachers' => $totalTeachers + $totalHODs + $totalPrincipals,
            'schools' => $totalSchools, // Added schools count
            'regions' => $regionsCovered,
            'circuits' => $totalCircuits,
            'requests' => $totalRequests,
            
            // For about page
            'total_teachers' => $totalTeachers,
            'total_hods' => $totalHODs,
            'total_principals' => $totalPrincipals,
            'total_schools' => $totalSchools, // Added schools count
            'regions_covered' => $regionsCovered,
            'total_requests' => $totalRequests,
            'successful_transfers' => $successfulTransfers,
            'active_featured' => $activeFeatured,
            'active_requests' => $activeRequests
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
