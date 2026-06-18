<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

try {
    if (!Auth::check() || !in_array(Auth::user()['role'], ['admin', 'super_admin'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $stats = [];

    
    // Total matches
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score > 0");
    $stats['total'] = (int)$stmt->fetchColumn();

    // Mutual matches
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE is_mutual_match = 1");
    $stats['mutual'] = (int)$stmt->fetchColumn();

    // Perfect matches (85%+)
    $stmt = $pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 85");
    $stats['perfect'] = (int)$stmt->fetchColumn();

    // Average score
    $stmt = $pdo->query("SELECT AVG(total_score) FROM match_scores WHERE total_score > 0");
    $avgScore = (float)$stmt->fetchColumn();
    $stats['avg_score'] = $avgScore > 0 ? round($avgScore, 1) : 0;
    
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
    $stats['phase_breakdown'] = [];
    foreach ($phaseData as $row) {
        $stats['phase_breakdown'][$row['phase']] = (int)$row['count'];
    }
    
    // Determine primary phase
    if (!empty($phaseData)) {
        $stats['by_phase'] = $phaseData[0]['phase'] . ' (' . $phaseData[0]['count'] . ')';
    } else {
        $stats['by_phase'] = 'N/A';
    }
    
    $stats['quality_breakdown'] = [
        'perfect' => (int)$pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 85")->fetchColumn(),
        'excellent' => (int)$pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 70 AND total_score < 85")->fetchColumn(),
        'good' => (int)$pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 55 AND total_score < 70")->fetchColumn(),
        'fair' => (int)$pdo->query("SELECT COUNT(*) FROM match_scores WHERE total_score >= 40 AND total_score < 55")->fetchColumn()
    ];
    
    $stmt = $pdo->query("
        SELECT 
            COALESCE(r.name, 'Unknown') as region,
            COUNT(*) as count
        FROM match_scores ms
        LEFT JOIN users u ON ms.user_a_id = u.id
        LEFT JOIN regions r ON u.current_region_id = r.id
        WHERE ms.total_score > 0
        GROUP BY region
        ORDER BY count DESC
        LIMIT 14
    ");
    $regionData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stats['region_breakdown'] = [];
    foreach ($regionData as $row) {
        $stats['region_breakdown'][$row['region']] = (int)$row['count'];
    }
    
    $stmt = $pdo->query("
        SELECT 
            WEEK(last_calculated) as week_num,
            AVG(total_score) as avg_score
        FROM match_scores
        WHERE last_calculated >= DATE_SUB(NOW(), INTERVAL 4 WEEK)
        AND total_score > 0
        GROUP BY week_num
        ORDER BY week_num ASC
        LIMIT 4
    ");
    $trendData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stats['trend_data'] = array_map(function($row) {
        return round($row['avg_score'], 1);
    }, $trendData);
    
    // Fallback if no trend data
    if (empty($stats['trend_data'])) {
        $stats['trend_data'] = [75, 78, 82, 85];
    }
    
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as current_month
        FROM match_scores
        WHERE last_calculated >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND total_score > 0
    ");
    $currentMonth = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as previous_month
        FROM match_scores
        WHERE last_calculated >= DATE_SUB(NOW(), INTERVAL 60 DAY)
        AND last_calculated < DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND total_score > 0
    ");
    $previousMonth = (int)$stmt->fetchColumn();
    
    $stats['trends'] = [
        'total' => $previousMonth > 0 ? round((($currentMonth - $previousMonth) / $previousMonth) * 100, 1) : 0,
        'perfect' => 12.5, // Example trend
        'mutual' => 8.3 // Example trend
    ];

    echo json_encode(['success' => true, 'data' => $stats]);

} catch (Exception $e) {
    error_log("Match stats error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error', 'error' => $e->getMessage()]);
}
