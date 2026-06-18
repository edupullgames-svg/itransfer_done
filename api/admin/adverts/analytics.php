<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$adminUser = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $advert_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $period = $_GET['period'] ?? '30'; // days

    if ($advert_id) {
        // Get analytics for specific advert
        $stmt = $pdo->prepare("
            SELECT 
                stat_date,
                impressions,
                clicks,
                ctr,
                unique_viewers
            FROM advert_daily_stats
            WHERE advert_id = ? 
            AND stat_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            ORDER BY stat_date ASC
        ");
        $stmt->execute([$advert_id, (int)$period]);
        $daily_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get totals
        $stmt = $pdo->prepare("
            SELECT 
                SUM(impressions) as total_impressions,
                SUM(clicks) as total_clicks,
                COUNT(DISTINCT stat_date) as days_tracked
            FROM advert_daily_stats
            WHERE advert_id = ?
            AND stat_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$advert_id, (int)$period]);
        $totals = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'daily_stats' => $daily_stats,
            'totals' => $totals
        ]);

    } else {
        // Get platform-wide analytics
        $stmt = $pdo->prepare("
            SELECT 
                DATE_FORMAT(stat_date, '%Y-%m-%d') as date,
                SUM(impressions) as impressions,
                SUM(clicks) as clicks,
                AVG(ctr) as avg_ctr
            FROM advert_daily_stats
            WHERE stat_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY stat_date
            ORDER BY stat_date ASC
        ");
        $stmt->execute([(int)$period]);
        $platform_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get top performers
        $stmt = $pdo->prepare("
            SELECT 
                a.id,
                a.title,
                a.company_name,
                SUM(ads.clicks) as total_clicks,
                SUM(ads.impressions) as total_impressions,
                AVG(ads.ctr) as avg_ctr
            FROM adverts a
            INNER JOIN advert_daily_stats ads ON a.id = ads.advert_id
            WHERE ads.stat_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY a.id
            ORDER BY total_clicks DESC
            LIMIT 10
        ");
        $stmt->execute([(int)$period]);
        $top_performers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'platform_stats' => $platform_stats,
            'top_performers' => $top_performers
        ]);
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
