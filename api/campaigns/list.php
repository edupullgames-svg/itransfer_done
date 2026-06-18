<?php
/**
 * User Campaigns List API
 * Fixed to properly filter by user_id and include all campaign data
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

requireLogin();
$user = Auth::user();

try {
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            i.status as invoice_status,
            i.amount as invoice_amount,
            i.invoice_number
        FROM adverts a 
        LEFT JOIN invoices i ON a.id = i.advert_id 
        WHERE a.user_id = ? OR a.created_by = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$user['id'], $user['id']]);
    $campaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($campaigns as &$campaign) {
        // Fix image URL if needed
        if (!empty($campaign['image_url'])) {
            if (strpos($campaign['image_url'], 'http') !== 0 && strpos($campaign['image_url'], BASE_PATH) !== 0) {
                // Ensure absolute path
                if (strpos($campaign['image_url'], '/') !== 0) {
                    $campaign['image_url'] = '/' . $campaign['image_url'];
                }
                $campaign['image_url'] = BASE_PATH . $campaign['image_url'];
            }
        }
        
        // Calculate days remaining
        if (!empty($campaign['end_date'])) {
            $endDate = new DateTime($campaign['end_date']);
            $today = new DateTime();
            $diff = $today->diff($endDate);
            $campaign['days_remaining'] = $diff->invert ? 0 : $diff->days;
        }
        
        // Add CTR calculation
        $impressions = (int)($campaign['impressions'] ?? 0);
        $clicks = (int)($campaign['clicks'] ?? 0);
        $campaign['ctr'] = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0;
    }
    
    echo json_encode([
        'success' => true, 
        'campaigns' => $campaigns,
        'total' => count($campaigns)
    ]);
    
} catch (Exception $e) {
    error_log("Campaigns list error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
