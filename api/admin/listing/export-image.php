<?php
/**
 * iTransfer Namibia - Image Export for Social Media
 * Generates shareable images with statistics
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/AvatarHelper.php';

requireLogin();
requireAdminAccess();

$type = $_GET['type'] ?? 'social';

// Get statistics
$stats = [];
try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests WHERE status IN ('active', 'open')");
    $stats['total_opportunities'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role NOT IN ('admin', 'super_admin') AND approval_status = 'approved'");
    $stats['total_teachers'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT r.id) as cnt FROM regions r INNER JOIN transfer_requests tr ON tr.current_region_id = r.id");
    $stats['regions_covered'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT 
        COUNT(CASE WHEN status = 'matched' OR status = 'completed' THEN 1 END) as successful,
        COUNT(*) as total FROM transfer_requests WHERE status != 'deleted'");
    $successData = $stmt->fetch();
    $stats['success_rate'] = $successData['total'] > 0 ? round(($successData['successful'] / $successData['total']) * 100, 1) : 0;
} catch (Exception $e) {
    error_log("Image Export Error: " . $e->getMessage());
}

// Get logo
$logoPath = $_SERVER['DOCUMENT_ROOT'] . '/assets/itransfer-logo.png';
$logoData = '';
if (file_exists($logoPath)) {
    $logoData = base64_encode(file_get_contents($logoPath));
}

// Generate HTML optimized for screenshot/image export
$html = generateSocialImageHTML($stats, $logoData);

header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="iTransfer_Social_' . date('Y-m-d') . '.html"');
echo $html;
exit;

function generateSocialImageHTML($stats, $logoData) {
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>iTransfer Namibia - Social Media</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "Inter", sans-serif; }
        
        .card {
            width: 1200px;
            height: 630px;
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
        }
        
        .bg-shape-1 {
            position: absolute;
            top: -150px;
            right: -150px;
            width: 400px;
            height: 400px;
            background: rgba(251, 146, 60, 0.2);
            border-radius: 50%;
            filter: blur(60px);
        }
        
        .bg-shape-2 {
            position: absolute;
            bottom: -100px;
            left: -100px;
            width: 300px;
            height: 300px;
            background: rgba(96, 165, 250, 0.2);
            border-radius: 50%;
            filter: blur(60px);
        }
        
        .content { position: relative; z-index: 10; }
        
        .header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 16px;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logo img { width: 100%; height: 100%; object-fit: contain; }
        
        .title-group h1 {
            font-size: 48px;
            font-weight: 800;
            color: white;
            line-height: 1.1;
        }
        
        .title-group p {
            font-size: 22px;
            color: rgba(255,255,255,0.8);
            margin-top: 5px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .stat-box {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
        }
        
        .stat-box .number {
            font-size: 52px;
            font-weight: 800;
            color: white;
            line-height: 1;
        }
        
        .stat-box .label {
            font-size: 16px;
            color: rgba(255,255,255,0.8);
            margin-top: 10px;
            font-weight: 500;
        }
        
        .footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .contact {
            display: flex;
            gap: 40px;
        }
        
        .contact span {
            color: rgba(255,255,255,0.9);
            font-size: 16px;
            font-weight: 500;
        }
        
        .cta {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
            padding: 16px 32px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="bg-shape-1"></div>
        <div class="bg-shape-2"></div>
        
        <div class="content">
            <div class="header">
                <div class="logo">
                    ' . ($logoData ? '<img src="data:image/png;base64,' . $logoData . '" alt="Logo">' : '') . '
                </div>
                <div class="title-group">
                    <h1>Transfer Opportunities Across Namibia</h1>
                    <p>Join thousands of educators finding their perfect match</p>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="number">' . number_format($stats['total_opportunities']) . '</div>
                    <div class="label">Active Opportunities</div>
                </div>
                <div class="stat-box">
                    <div class="number">' . number_format($stats['total_teachers']) . '+</div>
                    <div class="label">Teachers Registered</div>
                </div>
                <div class="stat-box">
                    <div class="number">' . $stats['regions_covered'] . '/14</div>
                    <div class="label">Regions Covered</div>
                </div>
                <div class="stat-box">
                    <div class="number">' . $stats['success_rate'] . '%</div>
                    <div class="label">Success Rate</div>
                </div>
            </div>
            
            <div class="footer">
                <div class="contact">
                    <span>🌐 itransfernamibia.com</span>
                    <span>📧 info@itransfernamibia.com</span>
                    <span>📞 +264 81 457 4899</span>
                </div>
                <div class="cta">Register Today →</div>
            </div>
        </div>
    </div>
</body>
</html>';
}
?>
