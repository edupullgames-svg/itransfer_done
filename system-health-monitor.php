<?php
/**
 * SYSTEM HEALTH MONITOR
 * Continuously monitors transfer feed API health
 * Auto-alerts when issues are detected
 */

require_once 'config.php';

$testResults = [];

// Test 1: Database connectivity
$testResults['database'] = testDatabase();

// Test 2: API endpoint response
$testResults['api'] = testAPI();

// Test 3: Data availability
$testResults['data'] = testDataAvailability();

// Calculate overall health score
$healthScore = calculateHealthScore($testResults);

// Functions
function testDatabase() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->query("SELECT 1");
        return [
            'status' => 'healthy',
            'message' => 'Database connected',
            'timestamp' => time()
        ];
    } catch (PDOException $e) {
        return [
            'status' => 'critical',
            'message' => $e->getMessage(),
            'timestamp' => time()
        ];
    }
}

function testAPI() {
    $url = 'http://' . $_SERVER['HTTP_HOST'] . '/api/transfer/feed.php?limit=1';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return [
            'status' => 'critical',
            'message' => 'API unreachable: ' . $error,
            'timestamp' => time()
        ];
    }
    
    if ($httpCode !== 200) {
        return [
            'status' => 'warning',
            'message' => 'API returned HTTP ' . $httpCode,
            'timestamp' => time()
        ];
    }
    
    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'status' => 'critical',
            'message' => 'API returned invalid JSON',
            'timestamp' => time()
        ];
    }
    
    return [
        'status' => 'healthy',
        'message' => 'API responding correctly',
        'timestamp' => time()
    ];
}

function testDataAvailability() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM transfer_requests WHERE status = 'active'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $count = $result['count'];
        
        if ($count == 0) {
            return [
                'status' => 'warning',
                'message' => 'No active transfers available',
                'count' => 0,
                'timestamp' => time()
            ];
        }
        
        return [
            'status' => 'healthy',
            'message' => $count . ' active transfers available',
            'count' => $count,
            'timestamp' => time()
        ];
    } catch (PDOException $e) {
        return [
            'status' => 'critical',
            'message' => $e->getMessage(),
            'timestamp' => time()
        ];
    }
}

function calculateHealthScore($results) {
    $total = count($results);
    $healthy = 0;
    
    foreach ($results as $result) {
        if ($result['status'] === 'healthy') {
            $healthy++;
        }
    }
    
    return round(($healthy / $total) * 100);
}

// Output HTML or JSON based on request
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json');
    echo json_encode([
        'health_score' => $healthScore,
        'tests' => $testResults,
        'timestamp' => date('c')
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>System Health Monitor</title>
    <meta http-equiv="refresh" content="30">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #1a202c;
            margin-bottom: 10px;
        }
        .health-score {
            font-size: 72px;
            font-weight: bold;
            text-align: center;
            margin: 30px 0;
        }
        .health-score.healthy { color: #48bb78; }
        .health-score.warning { color: #ed8936; }
        .health-score.critical { color: #f56565; }
        .test-item {
            background: #f7fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
            border-left: 4px solid #cbd5e0;
        }
        .test-item.healthy { border-left-color: #48bb78; }
        .test-item.warning { border-left-color: #ed8936; }
        .test-item.critical { border-left-color: #f56565; }
        .test-item h3 {
            margin: 0 0 10px 0;
            color: #2d3748;
        }
        .test-item p {
            margin: 5px 0;
            color: #4a5568;
        }
        .timestamp {
            text-align: center;
            color: #a0aec0;
            margin-top: 30px;
        }
        .refresh-info {
            background: #edf2f7;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
            color: #4a5568;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏥 System Health Monitor</h1>
        <p>Transfer Feed System Status</p>
        
        <div class="health-score <?php 
            if ($healthScore >= 80) echo 'healthy';
            elseif ($healthScore >= 50) echo 'warning';
            else echo 'critical';
        ?>">
            <?php echo $healthScore; ?>%
        </div>
        
        <?php foreach ($testResults as $testName => $result): ?>
        <div class="test-item <?php echo $result['status']; ?>">
            <h3><?php echo ucfirst($testName); ?> Test</h3>
            <p><strong>Status:</strong> <?php echo strtoupper($result['status']); ?></p>
            <p><strong>Message:</strong> <?php echo htmlspecialchars($result['message']); ?></p>
            <?php if (isset($result['count'])): ?>
            <p><strong>Count:</strong> <?php echo $result['count']; ?></p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        
        <div class="refresh-info">
            🔄 Auto-refreshing every 30 seconds
        </div>
        
        <p class="timestamp">
            Last checked: <?php echo date('Y-m-d H:i:s'); ?>
        </p>
    </div>
</body>
</html>
