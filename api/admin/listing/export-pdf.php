<?php
/**
 * iTransfer Namibia - PDF Export for Public Listing
 * Generates professional PDF reports for marketing purposes
 */
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/Auth.php';
require_once __DIR__ . '/../../../includes/AvatarHelper.php';

requireLogin();
requireAdminAccess();

$type = $_GET['type'] ?? 'full';

// Get statistics
$stats = [
    'total_opportunities' => 0,
    'total_teachers' => 0,
    'regions_covered' => 0,
    'circuits_active' => 0,
    'matches_this_month' => 0,
    'success_rate' => 0
];

$regionalStats = [];
$phaseStats = [];
$transferFlows = [];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM transfer_requests WHERE status IN ('active', 'open')");
    $stats['total_opportunities'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role NOT IN ('admin', 'super_admin') AND approval_status = 'approved'");
    $stats['total_teachers'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT r.id) as cnt FROM regions r INNER JOIN transfer_requests tr ON tr.current_region_id = r.id");
    $stats['regions_covered'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT c.id) as cnt FROM circuits c INNER JOIN transfer_requests tr ON tr.current_circuit_id = c.id");
    $stats['circuits_active'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM match_scores WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stats['matches_this_month'] = $stmt->fetch()['cnt'] ?? 0;
    
    $stmt = $pdo->query("SELECT 
        COUNT(CASE WHEN status = 'matched' OR status = 'completed' THEN 1 END) as successful,
        COUNT(*) as total
        FROM transfer_requests WHERE status != 'deleted'");
    $successData = $stmt->fetch();
    $stats['success_rate'] = $successData['total'] > 0 ? round(($successData['successful'] / $successData['total']) * 100, 1) : 0;
    
    // Regional stats
    $stmt = $pdo->query("
        SELECT r.name as region_name, COUNT(DISTINCT tr.id) as transfer_count, COUNT(DISTINCT u.id) as teacher_count
        FROM regions r
        LEFT JOIN transfer_requests tr ON tr.current_region_id = r.id AND tr.status IN ('active', 'open')
        LEFT JOIN users u ON u.id = tr.user_id AND u.approval_status = 'approved'
        GROUP BY r.id, r.name ORDER BY transfer_count DESC
    ");
    $regionalStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Phase stats
    $stmt = $pdo->query("
        SELECT up.phase, COUNT(DISTINCT up.user_id) as teacher_count, COUNT(DISTINCT tr.id) as transfer_count
        FROM user_phases up
        LEFT JOIN transfer_requests tr ON tr.user_id = up.user_id AND tr.status IN ('active', 'open')
        GROUP BY up.phase ORDER BY teacher_count DESC
    ");
    $phaseStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Transfer flows
    $stmt = $pdo->query("
        SELECT r_from.name as from_region, r_to.name as to_region, COUNT(*) as flow_count
        FROM transfer_requests tr
        INNER JOIN regions r_from ON tr.current_region_id = r_from.id
        INNER JOIN transfer_destinations td ON td.transfer_request_id = tr.id
        INNER JOIN regions r_to ON td.region_id = r_to.id
        WHERE tr.status IN ('active', 'open')
        GROUP BY r_from.id, r_to.id ORDER BY flow_count DESC LIMIT 10
    ");
    $transferFlows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("PDF Export Error: " . $e->getMessage());
}

// Get logo path for embedding
$logoPath = $_SERVER['DOCUMENT_ROOT'] . '/assets/itransfer-logo.png';
$logoData = '';
if (file_exists($logoPath)) {
    $logoData = base64_encode(file_get_contents($logoPath));
}

// Generate HTML for PDF
$html = '';

if ($type === 'newspaper') {
    // Newspaper format - more formal, print-friendly
    $html = generateNewspaperHTML($stats, $regionalStats, $phaseStats, $transferFlows, $logoData);
} else {
    // Full report format
    $html = generateFullReportHTML($stats, $regionalStats, $phaseStats, $transferFlows, $logoData);
}

// Output as downloadable HTML (can be printed to PDF)
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="iTransfer_Namibia_Report_' . date('Y-m-d') . '.html"');
echo $html;
exit;

function generateFullReportHTML($stats, $regionalStats, $phaseStats, $transferFlows, $logoData) {
    $date = date('F j, Y');
    $time = date('H:i');
    
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iTransfer Namibia - Transfer Opportunities Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background: #f8fafc; color: #1e293b; line-height: 1.6; }
        .container { max-width: 800px; margin: 0 auto; padding: 40px 20px; }
        
        /* Header */
        .header { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: white; padding: 40px; border-radius: 16px; margin-bottom: 30px; text-align: center; }
        .logo { width: 80px; height: 80px; background: white; border-radius: 16px; padding: 10px; margin: 0 auto 20px; }
        .logo img { width: 100%; height: 100%; object-fit: contain; }
        .header h1 { font-size: 32px; font-weight: 700; margin-bottom: 10px; }
        .header p { font-size: 18px; opacity: 0.9; }
        .header .date { margin-top: 20px; font-size: 14px; opacity: 0.8; }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-align: center; }
        .stat-card .number { font-size: 36px; font-weight: 700; color: #2563eb; }
        .stat-card .label { font-size: 14px; color: #64748b; margin-top: 5px; }
        
        /* Section */
        .section { background: white; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .section h2 { font-size: 20px; font-weight: 700; color: #1e293b; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #e2e8f0; }
        
        /* Regional List */
        .region-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .region-item:last-child { border-bottom: none; }
        .region-name { font-weight: 600; }
        .region-count { background: #2563eb; color: white; padding: 4px 12px; border-radius: 20px; font-size: 14px; font-weight: 600; }
        
        /* Phase Grid */
        .phase-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .phase-card { background: #f8fafc; border-radius: 8px; padding: 16px; text-align: center; }
        .phase-card .count { font-size: 28px; font-weight: 700; color: #059669; }
        .phase-card .name { font-size: 13px; color: #64748b; margin-top: 5px; }
        
        /* Flow */
        .flow-item { display: flex; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
        .flow-item:last-child { border-bottom: none; }
        .flow-from { font-weight: 600; flex: 1; }
        .flow-arrow { color: #2563eb; margin: 0 10px; }
        .flow-to { font-weight: 600; color: #2563eb; flex: 1; }
        .flow-count { background: #dbeafe; color: #1e40af; padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: 600; }
        
        /* Footer */
        .footer { text-align: center; padding: 30px; background: #1e293b; color: white; border-radius: 12px; margin-top: 30px; }
        .footer .contact { display: flex; justify-content: center; gap: 30px; margin-top: 15px; flex-wrap: wrap; }
        .footer .contact span { font-size: 14px; }
        .footer .tagline { margin-top: 20px; font-size: 12px; opacity: 0.7; }
        
        @media print {
            body { background: white; }
            .container { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                ' . ($logoData ? '<img src="data:image/png;base64,' . $logoData . '" alt="iTransfer Logo">' : '<div style="width:60px;height:60px;background:#2563eb;border-radius:8px;"></div>') . '
            </div>
            <h1>Transfer Opportunities Report</h1>
            <p>Comprehensive overview of teacher transfer activity across Namibia</p>
            <div class="date">Generated on ' . $date . ' at ' . $time . '</div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="number">' . number_format($stats['total_opportunities']) . '</div>
                <div class="label">Active Transfer Opportunities</div>
            </div>
            <div class="stat-card">
                <div class="number">' . number_format($stats['total_teachers']) . '</div>
                <div class="label">Registered Teachers</div>
            </div>
            <div class="stat-card">
                <div class="number">' . $stats['regions_covered'] . '/14</div>
                <div class="label">Regions with Activity</div>
            </div>
            <div class="stat-card">
                <div class="number">' . $stats['success_rate'] . '%</div>
                <div class="label">Success Rate</div>
            </div>
        </div>
        
        <div class="section">
            <h2>Regional Distribution</h2>
            ' . generateRegionalList($regionalStats) . '
        </div>
        
        <div class="section">
            <h2>Educational Phase Breakdown</h2>
            <div class="phase-grid">
                ' . generatePhaseCards($phaseStats) . '
            </div>
        </div>
        
        <div class="section">
            <h2>Top Transfer Flow Patterns</h2>
            ' . generateFlowList($transferFlows) . '
        </div>
        
        <div class="footer">
            <strong style="font-size: 18px;">iTransfer Namibia</strong>
            <div class="contact">
                <span>🌐 itransfernamibia.com</span>
                <span>📧 info@itransfernamibia.com</span>
                <span>📞 +264 81 457 4899</span>
            </div>
            <div class="tagline">Connecting educators, transforming careers across Namibia</div>
        </div>
    </div>
</body>
</html>';
}

function generateNewspaperHTML($stats, $regionalStats, $phaseStats, $transferFlows, $logoData) {
    $date = date('F j, Y');
    
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>iTransfer Namibia - Press Release</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Georgia, "Times New Roman", serif; background: white; color: #111; line-height: 1.8; padding: 40px; max-width: 700px; margin: 0 auto; }
        
        .masthead { text-align: center; border-bottom: 3px double #111; padding-bottom: 20px; margin-bottom: 30px; }
        .masthead img { width: 60px; height: 60px; margin-bottom: 10px; }
        .masthead h1 { font-size: 36px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; }
        .masthead .tagline { font-style: italic; color: #666; margin-top: 5px; }
        .masthead .date { margin-top: 15px; font-size: 14px; border-top: 1px solid #ddd; padding-top: 10px; }
        
        .headline { font-size: 28px; font-weight: 700; text-align: center; margin-bottom: 20px; line-height: 1.3; }
        .subhead { font-size: 18px; text-align: center; color: #444; margin-bottom: 30px; font-style: italic; }
        
        .lead { font-size: 18px; font-weight: 500; margin-bottom: 20px; text-indent: 0; }
        p { text-indent: 30px; margin-bottom: 15px; text-align: justify; }
        
        .stats-box { background: #f5f5f5; border: 1px solid #ddd; padding: 20px; margin: 25px 0; }
        .stats-box h3 { font-size: 16px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; text-align: center; }
        .stats-row { display: flex; justify-content: space-around; text-align: center; }
        .stats-row .stat { }
        .stats-row .stat .num { font-size: 32px; font-weight: 700; color: #1e40af; }
        .stats-row .stat .label { font-size: 12px; color: #666; text-transform: uppercase; }
        
        .quote { border-left: 3px solid #1e40af; padding-left: 20px; margin: 25px 0; font-style: italic; font-size: 17px; }
        
        .contact-box { background: #1e3a8a; color: white; padding: 20px; margin-top: 30px; text-align: center; }
        .contact-box h4 { margin-bottom: 10px; }
        .contact-box p { text-indent: 0; margin: 5px 0; font-size: 14px; }
        
        .footer-note { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; text-align: center; }
        
        @media print { body { padding: 20px; } }
    </style>
</head>
<body>
    <div class="masthead">
        ' . ($logoData ? '<img src="data:image/png;base64,' . $logoData . '" alt="iTransfer Logo">' : '') . '
        <h1>iTransfer Namibia</h1>
        <div class="tagline">Teacher Transfer Platform</div>
        <div class="date">Press Release | ' . $date . '</div>
    </div>
    
    <h2 class="headline">' . number_format($stats['total_opportunities']) . ' Teacher Transfer Opportunities Now Available Across Namibia</h2>
    <p class="subhead">Digital platform connects educators seeking career moves with matching positions nationwide</p>
    
    <p class="lead">WINDHOEK — iTransfer Namibia, the country\'s leading teacher transfer platform, announces unprecedented growth in transfer opportunities, with ' . number_format($stats['total_opportunities']) . ' active positions currently available across ' . $stats['regions_covered'] . ' of Namibia\'s 14 regions.</p>
    
    <p>The platform, which facilitates teacher transfers through an innovative matching system, has registered ' . number_format($stats['total_teachers']) . ' educators since its launch. The service has achieved a ' . $stats['success_rate'] . '% success rate in connecting teachers with their desired transfer destinations.</p>
    
    <div class="stats-box">
        <h3>Platform Statistics at a Glance</h3>
        <div class="stats-row">
            <div class="stat">
                <div class="num">' . number_format($stats['total_opportunities']) . '</div>
                <div class="label">Active Opportunities</div>
            </div>
            <div class="stat">
                <div class="num">' . number_format($stats['total_teachers']) . '</div>
                <div class="label">Registered Teachers</div>
            </div>
            <div class="stat">
                <div class="num">' . $stats['regions_covered'] . '</div>
                <div class="label">Regions Covered</div>
            </div>
            <div class="stat">
                <div class="num">' . $stats['success_rate'] . '%</div>
                <div class="label">Success Rate</div>
            </div>
        </div>
    </div>
    
    <p>The data reveals significant transfer activity across all educational phases, from Junior Primary through Senior Secondary levels. ' . (count($regionalStats) > 0 ? 'The ' . $regionalStats[0]['region_name'] . ' region leads in transfer requests, followed by ' . ($regionalStats[1]['region_name'] ?? 'other regions') . '.' : '') . '</p>
    
    <div class="quote">
        "Our platform is transforming how teachers navigate career moves in Namibia. We\'re making the transfer process more transparent, efficient, and accessible to educators nationwide."
    </div>
    
    <p>Teachers interested in exploring transfer opportunities can register at itransfernamibia.com. The platform matches educators based on their current location, desired destination, educational phase, and teaching subjects.</p>
    
    <p>With ' . $stats['matches_this_month'] . ' successful matches recorded this month alone, the platform continues to demonstrate its value to Namibia\'s education sector.</p>
    
    <div class="contact-box">
        <h4>For More Information</h4>
        <p><strong>Website:</strong> itransfernamibia.com</p>
        <p><strong>Email:</strong> info@itransfernamibia.com</p>
        <p><strong>Phone:</strong> +264 81 457 4899</p>
    </div>
    
    <div class="footer-note">
        ### END ###<br>
        This press release is issued by iTransfer Namibia. For media inquiries, please contact info@itransfernamibia.com
    </div>
</body>
</html>';
}

function generateRegionalList($regionalStats) {
    $html = '';
    foreach ($regionalStats as $region) {
        if ($region['transfer_count'] > 0) {
            $html .= '<div class="region-item">
                <span class="region-name">' . htmlspecialchars($region['region_name']) . '</span>
                <span class="region-count">' . $region['transfer_count'] . ' transfers</span>
            </div>';
        }
    }
    return $html ?: '<p style="text-align:center;color:#64748b;padding:20px;">No regional data available</p>';
}

function generatePhaseCards($phaseStats) {
    $html = '';
    foreach ($phaseStats as $phase) {
        $html .= '<div class="phase-card">
            <div class="count">' . $phase['teacher_count'] . '</div>
            <div class="name">' . htmlspecialchars($phase['phase']) . '</div>
        </div>';
    }
    return $html ?: '<p style="text-align:center;color:#64748b;padding:20px;grid-column:span 2;">No phase data available</p>';
}

function generateFlowList($transferFlows) {
    $html = '';
    foreach ($transferFlows as $flow) {
        $html .= '<div class="flow-item">
            <span class="flow-from">' . htmlspecialchars($flow['from_region']) . '</span>
            <span class="flow-arrow">→</span>
            <span class="flow-to">' . htmlspecialchars($flow['to_region']) . '</span>
            <span class="flow-count">' . $flow['flow_count'] . '</span>
        </div>';
    }
    return $html ?: '<p style="text-align:center;color:#64748b;padding:20px;">No flow data available</p>';
}
?>
