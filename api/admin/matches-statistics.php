<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Auth check
try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $stats = [];

    // Total matches with score > 0
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score > 0");
    $stats['total_matches'] = (int)$stmt->fetchColumn();

    // Perfect matches (90%+) - v2.7.0: Updated threshold
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 90");
    $stats['perfect_matches'] = (int)$stmt->fetchColumn();

    // Mutual matches
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE is_mutual_match = 1 AND total_score > 0");
    $stats['mutual_matches'] = (int)$stmt->fetchColumn();

    // Active matches (calculated in last 7 days)
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score > 0 AND last_calculated >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['active_matches'] = (int)$stmt->fetchColumn();

    // Regions covered (distinct regions in matches)
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT COALESCE(u.current_region_id, 0)) 
        FROM match_scores ms
        LEFT JOIN users u ON ms.user_a_id = u.id OR ms.user_b_id = u.id
        WHERE ms.total_score > 0 AND u.current_region_id IS NOT NULL
    ");
    $stats['regions_covered'] = (int)$stmt->fetchColumn();
    
    // If regions_covered is 0, try a simpler count
    if ($stats['regions_covered'] === 0) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM regions WHERE id > 0");
        $stats['regions_covered'] = min(14, (int)$stmt->fetchColumn());
    }

    // Calculate match trend (percentage change from last month)
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM match_scores 
        WHERE total_score > 0 
        AND last_calculated >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $currentMonth = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM match_scores 
        WHERE total_score > 0 
        AND last_calculated >= DATE_SUB(NOW(), INTERVAL 60 DAY)
        AND last_calculated < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $previousMonth = (int)$stmt->fetchColumn();
    
    $stats['match_trend'] = $previousMonth > 0 
        ? round((($currentMonth - $previousMonth) / $previousMonth) * 100, 1) 
        : 12; // Default trend if no previous data

    // Phase counts for the phase tabs
    $stmt = $pdo->query("
        SELECT 
            COALESCE(p.primary_teaching_phase, 'Unknown') as phase,
            COUNT(*) as count
        FROM match_scores ms
        LEFT JOIN profiles p ON ms.user_a_id = p.user_id
        WHERE ms.total_score > 0
        GROUP BY phase
        ORDER BY count DESC
    ");
    $phaseData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stats['phase_counts'] = [
        'junior_primary' => 0,
        'upper_primary' => 0,
        'junior_secondary' => 0,
        'senior_secondary' => 0
    ];
    
    foreach ($phaseData as $row) {
        $phase = strtolower($row['phase']);
        if (strpos($phase, 'junior') !== false && strpos($phase, 'primary') !== false) {
            $stats['phase_counts']['junior_primary'] += (int)$row['count'];
        } elseif (strpos($phase, 'upper') !== false && strpos($phase, 'primary') !== false) {
            $stats['phase_counts']['upper_primary'] += (int)$row['count'];
        } elseif (strpos($phase, 'junior') !== false && strpos($phase, 'secondary') !== false) {
            $stats['phase_counts']['junior_secondary'] += (int)$row['count'];
        } elseif (strpos($phase, 'senior') !== false && strpos($phase, 'secondary') !== false) {
            $stats['phase_counts']['senior_secondary'] += (int)$row['count'];
        }
    }

    // Sparkline data (last 7 data points for trends)
    $stmt = $pdo->query("
        SELECT 
            DATE(last_calculated) as date,
            COUNT(*) as count
        FROM match_scores
        WHERE total_score > 0 
        AND last_calculated >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(last_calculated)
        ORDER BY date ASC
        LIMIT 7
    ");
    $dailyData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stats['sparkline_data'] = array_map(function($row) {
        return (int)$row['count'];
    }, $dailyData);
    
    // Pad sparkline data to always have 7 points
    while (count($stats['sparkline_data']) < 7) {
        array_unshift($stats['sparkline_data'], 0);
    }

    // Timestamp for real-time display
    $stats['timestamp'] = date('Y-m-d H:i:s');
    $stats['server_time'] = time();

    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);

} catch (Exception $e) {
    error_log("Match statistics API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server error', 
        'error' => $e->getMessage()
    ]);
}
?>
