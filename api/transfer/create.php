<?php
/**
 * Transfer Request Create API
 * Enhanced with server-side validation for region/circuit/school relationships
 */

header('Content-Type: application/json; charset=utf-8');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

function respond($success, $message, $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

// Load dependencies
try {
    require_once __DIR__ . '/../../config.php';
    require_once __DIR__ . '/../../includes/Auth.php';
    require_once __DIR__ . '/../../includes/PlanHelper.php';
    require_once __DIR__ . '/../../includes/UnifiedMatchingEngine.php';
} catch (Throwable $e) {
    error_log("transfer/create: Failed to load config/auth: " . $e->getMessage());
    respond(false, 'Server configuration error', [], 500);
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed', [], 405);
}

// Check authentication
if (!isset($_SESSION['user_id'])) {
    respond(false, 'Please login to continue', [], 401);
}

$userId = $_SESSION['user_id'];
$user = Auth::user();

if (!$user) {
    respond(false, 'Please login to continue', [], 401);
}

$postPermission = PlanHelper::canCreateRequest($pdo, $userId);

if (!$postPermission['can_post']) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, created_at)
            VALUES (?, 'create_request_blocked', ?, ?, NOW())
        ");
        $stmt->execute([
            $userId, 
            json_encode(['reason' => $postPermission['reason'], 'action' => $postPermission['action']]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Throwable $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
    
    respond(false, $postPermission['reason'], [
        'action' => $postPermission['action'],
        'upgrade_url' => BASE_PATH . $postPermission['redirect'],
        'posts_made' => $postPermission['posts_made'] ?? 0
    ], 403);
}

// Parse input data
$data = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'application/json') !== false) {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            respond(false, 'Invalid JSON format', [], 400);
        }
    }
} else {
    $data = $_POST;
}

if (empty($data)) {
    $data = !empty($_POST) ? $_POST : [];
    
    if (empty($data)) {
        $rawInput = file_get_contents('php://input');
        if (!empty($rawInput)) {
            $jsonData = json_decode($rawInput, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($jsonData)) {
                $data = $jsonData;
            } else {
                parse_str($rawInput, $data);
            }
        }
    }
}

if (empty($data)) {
    respond(false, 'No data received. Please fill out the form and try again.', [], 400);
}

try {
    // Get user's plan for expiry calculation
    $userPlan = PlanHelper::getUserPlan($pdo, $userId);
    
    // Extract and sanitize input
    $currentRegionId = isset($data['current_region_id']) ? (int)$data['current_region_id'] : null;
    $currentCircuitId = isset($data['current_circuit_id']) && $data['current_circuit_id'] ? (int)$data['current_circuit_id'] : null;
    $currentSchoolId = isset($data['current_school_id']) && $data['current_school_id'] ? (int)$data['current_school_id'] : null;
    
    $desiredRegionId = isset($data['desired_region_id']) ? (int)$data['desired_region_id'] : null;
    $desiredCircuitId = isset($data['desired_circuit_id']) && $data['desired_circuit_id'] ? (int)$data['desired_circuit_id'] : null;
    $desiredSchoolId = isset($data['desired_school_id']) && $data['desired_school_id'] ? (int)$data['desired_school_id'] : null;
    
    $anySchool = isset($data['any_school']) && $data['any_school'] == '1';
    $preferredSchoolText = trim($data['preferred_school_text'] ?? '');
    
    // Required field validation
    if (!$currentRegionId) {
        respond(false, 'Please select your current region', [], 400);
    }
    if (!$currentSchoolId) {
        respond(false, 'Please select your current school', [], 400);
    }
    if (!$desiredRegionId) {
        respond(false, 'Please select a destination region', [], 400);
    }
    
    
    // Validate current school belongs to the selected circuit/region
    if ($currentSchoolId) {
        $stmt = $pdo->prepare("
            SELECT s.id, s.circuit_id, c.region_id 
            FROM schools s 
            JOIN circuits c ON s.circuit_id = c.id 
            WHERE s.id = ?
        ");
        $stmt->execute([$currentSchoolId]);
        $schoolData = $stmt->fetch();
        
        if (!$schoolData) {
            respond(false, 'Invalid current school selected', [], 400);
        }
        
        // Auto-set circuit ID from school if not provided
        if (!$currentCircuitId) {
            $currentCircuitId = $schoolData['circuit_id'];
        }
        
        // Verify circuit matches
        if ($currentCircuitId && $schoolData['circuit_id'] != $currentCircuitId) {
            respond(false, 'Selected school does not belong to the selected circuit', [], 400);
        }
        
        // Verify region matches
        if ($schoolData['region_id'] != $currentRegionId) {
            respond(false, 'Selected school does not belong to the selected region', [], 400);
        }
    }
    
    // Validate desired circuit belongs to desired region
    if ($desiredCircuitId) {
        $stmt = $pdo->prepare("SELECT id, region_id FROM circuits WHERE id = ?");
        $stmt->execute([$desiredCircuitId]);
        $circuitData = $stmt->fetch();
        
        if (!$circuitData) {
            respond(false, 'Invalid desired circuit selected', [], 400);
        }
        
        if ($circuitData['region_id'] != $desiredRegionId) {
            respond(false, 'Selected circuit does not belong to the selected region', [], 400);
        }
    }
    
    // Validate desired school belongs to desired circuit (if selected and not "any school")
    if ($desiredSchoolId && !$anySchool) {
        $stmt = $pdo->prepare("
            SELECT s.id, s.circuit_id, c.region_id 
            FROM schools s 
            JOIN circuits c ON s.circuit_id = c.id 
            WHERE s.id = ?
        ");
        $stmt->execute([$desiredSchoolId]);
        $schoolData = $stmt->fetch();
        
        if (!$schoolData) {
            respond(false, 'Invalid desired school selected', [], 400);
        }
        
        if ($desiredCircuitId && $schoolData['circuit_id'] != $desiredCircuitId) {
            respond(false, 'Selected desired school does not belong to the selected circuit', [], 400);
        }
        
        if ($schoolData['region_id'] != $desiredRegionId) {
            respond(false, 'Selected desired school does not belong to the selected region', [], 400);
        }
    }
    
    if ($anySchool) {
        $desiredSchoolId = null;
        $preferredSchoolText = 'Any school';
    }
    
    $currentRegion = '';
    $currentCircuit = '';
    $currentSchool = '';
    
    if ($currentRegionId) {
        $stmt = $pdo->prepare("SELECT name FROM regions WHERE id = ?");
        $stmt->execute([$currentRegionId]);
        $region = $stmt->fetch();
        $currentRegion = $region ? $region['name'] : '';
    }
    
    if ($currentCircuitId) {
        $stmt = $pdo->prepare("SELECT name FROM circuits WHERE id = ?");
        $stmt->execute([$currentCircuitId]);
        $circuit = $stmt->fetch();
        $currentCircuit = $circuit ? $circuit['name'] : '';
    }
    
    if ($currentSchoolId) {
        $stmt = $pdo->prepare("SELECT name FROM schools WHERE id = ?");
        $stmt->execute([$currentSchoolId]);
        $school = $stmt->fetch();
        $currentSchool = $school ? $school['name'] : '';
    }
    
    // Get DESIRED region/circuit names for storage
    $desiredRegion = '';
    $desiredCircuit = '';
    $desiredSchool = '';
    
    if ($desiredRegionId) {
        $stmt = $pdo->prepare("SELECT name FROM regions WHERE id = ?");
        $stmt->execute([$desiredRegionId]);
        $region = $stmt->fetch();
        $desiredRegion = $region ? $region['name'] : '';
    }
    
    if ($desiredCircuitId) {
        $stmt = $pdo->prepare("SELECT name FROM circuits WHERE id = ?");
        $stmt->execute([$desiredCircuitId]);
        $circuit = $stmt->fetch();
        $desiredCircuit = $circuit ? $circuit['name'] : '';
    }
    
    if ($desiredSchoolId) {
        $stmt = $pdo->prepare("SELECT name FROM schools WHERE id = ?");
        $stmt->execute([$desiredSchoolId]);
        $school = $stmt->fetch();
        $desiredSchool = $school ? $school['name'] : '';
    } elseif ($anySchool) {
        $desiredSchool = 'Any school';
    }
    
    // Other fields
    $notes = trim($data['notes'] ?? '');
    $grades = trim($data['grades'] ?? '');
    $subjects = $data['subjects'] ?? [];
    
    $urgency = $data['urgency'] ?? 'normal';
    $transferType = $data['transfer_type'] ?? 'either';
    $reason = trim($data['reason'] ?? '');
    
    // Validate urgency
    $validUrgency = ['normal', 'urgent', 'flexible'];
    if (!in_array($urgency, $validUrgency)) {
        $urgency = 'normal';
    }
    
    // Validate transfer_type
    $validTransferTypes = ['mutual', 'one_way', 'either'];
    if (!in_array($transferType, $validTransferTypes)) {
        $transferType = 'either';
    }
    
    // Calculate expiry based on plan
    $expiresAt = date('Y-m-d H:i:s', strtotime('+14 days'));
    if ($userPlan === 'standard') {
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    } elseif (in_array($userPlan, ['premium', 'ultimate'])) {
        $expiresAt = date('Y-m-d H:i:s', strtotime('+90 days'));
    }
    
    // Insert transfer request
    $stmt = $pdo->prepare("
        INSERT INTO transfer_requests (
            user_id, 
            current_school_id,
            current_region_id,
            current_circuit_id,
            current_school,
            current_circuit,
            current_region,
            desired_region_id,
            desired_circuit_id,
            desired_school,
            desired_circuit,
            desired_region,
            subjects, 
            grades, 
            notes,
            urgency,
            transfer_type,
            reason,
            status, 
            expires_at,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
    ");
    
    $subjectsStr = is_array($subjects) ? implode(', ', $subjects) : $subjects;
    
    $stmt->execute([
        $userId,
        $currentSchoolId ?: null,
        $currentRegionId ?: null,
        $currentCircuitId ?: null,
        $currentSchool,
        $currentCircuit,
        $currentRegion,
        $desiredRegionId ?: null,
        $desiredCircuitId ?: null,
        $desiredSchool ?: $preferredSchoolText,
        $desiredCircuit,
        $desiredRegion,
        $subjectsStr,
        $grades,
        $notes,
        $urgency,
        $transferType,
        $reason,
        $expiresAt
    ]);
    
    $requestId = $pdo->lastInsertId();
    
    // Insert destination record
    if ($desiredRegionId) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO transfer_request_destinations (request_id, region_id, circuit_id, school_id) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$requestId, $desiredRegionId, $desiredCircuitId, $desiredSchoolId]);
        } catch (Throwable $e) {
            error_log("transfer_request_destinations insert skipped: " . $e->getMessage());
        }
    }
    
    // Create notification
    try {
        $notificationMessage = 'Your transfer request has been created successfully and is now active.';
        if (PlanHelper::isFree($userPlan)) {
            $notificationMessage .= ' You have used your free transfer request. Upgrade to post more!';
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, created_at)
            VALUES (?, 'Transfer Request Created', ?, 'transfer', NOW())
        ");
        $stmt->execute([$userId, $notificationMessage]);
    } catch (Throwable $e) {
        error_log("Notification insert error: " . $e->getMessage());
    }
    
    // Log successful creation
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, created_at)
            VALUES (?, 'create_request_success', ?, ?, NOW())
        ");
        $stmt->execute([
            $userId, 
            json_encode(['request_id' => $requestId, 'plan' => $userPlan]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Throwable $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
    
    // v2.8.0: Trigger match calculation for this user immediately
    // This ensures new transfer requests get matched right away
    try {
        $matchingEngine = new UnifiedMatchingEngine($pdo);
        $matches = $matchingEngine->calculateMatchesForUser($userId, 100);
        error_log("transfer/create: Calculated " . count($matches) . " matches for user $userId after creating request $requestId");
    } catch (Throwable $e) {
        // Non-critical - matches will be calculated by cron if this fails
        error_log("transfer/create: Match calculation error (non-critical): " . $e->getMessage());
    }
    
    $responseMessage = 'Transfer request created successfully! View it in your dashboard.';
    $extraData = ['request_id' => $requestId];
    
    if (PlanHelper::isFree($userPlan)) {
        $responseMessage = 'Transfer request created! You have used your free post. Upgrade to post more requests.';
        $extraData['show_upgrade'] = true;
        $extraData['upgrade_url'] = BASE_PATH . '/dashboard/subscription';
        $extraData['redirect_to_subscription'] = true;
    }
    
    respond(true, $responseMessage, $extraData);
    
} catch (PDOException $e) {
    error_log('transfer/create DB error: ' . $e->getMessage() . ' | SQL State: ' . $e->getCode());
    respond(false, 'Database error: ' . $e->getMessage(), [], 500);
} catch (Throwable $e) {
    error_log('transfer/create error: ' . $e->getMessage());
    respond(false, 'An error occurred: ' . $e->getMessage(), [], 500);
}
