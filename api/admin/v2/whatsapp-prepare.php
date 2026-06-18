<?php
/**
 * WhatsApp Prepare Message API v3.3
 * Generates WhatsApp web links (wa.me) with personalized messages
 * Method: POST
 * 
 * Updated: Fixed emoji encoding for WhatsApp compatibility
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../../../config.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log("[WhatsApp Prepare] CRITICAL - PDO connection not available after config load");
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Database connection error. Please contact support.',
        'error_code' => 'DB_CONNECTION_FAILED'
    ]);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    if (!function_exists('requireAdminAccess')) {
        error_log("[WhatsApp Prepare] CRITICAL - requireAdminAccess() function not found");
        throw new Exception('System configuration error: Missing authentication function');
    }
    
    // Verify admin access
    $admin = requireAdminAccess();
    
    if (!$admin || !isset($admin['id'])) {
        error_log("[WhatsApp Prepare] Admin validation failed");
        jsonResponse(false, 'Unauthorized access', ['error_code' => 'UNAUTHORIZED'], 401);
    }
    
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed', ['error_code' => 'METHOD_NOT_ALLOWED'], 405);
    }
    
    // Parse and validate request body
    $rawInput = file_get_contents('php://input');
    
    if (empty($rawInput)) {
        error_log("[WhatsApp Prepare] Empty request body");
        jsonResponse(false, 'Request body is empty', ['error_code' => 'EMPTY_BODY'], 400);
    }
    
    $data = json_decode($rawInput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("[WhatsApp Prepare] JSON decode error - " . json_last_error_msg());
        jsonResponse(false, 'Invalid JSON: ' . json_last_error_msg(), ['error_code' => 'INVALID_JSON'], 400);
    }
    
    // Extract and validate parameters
    $userId = isset($data['user_id']) ? filter_var($data['user_id'], FILTER_VALIDATE_INT) : null;
    $template = $data['template'] ?? $data['template_id'] ?? null;
    $extraData = is_array($data['extra_data'] ?? null) ? $data['extra_data'] : [];
    
    if (!$userId || $userId <= 0) {
        jsonResponse(false, 'Valid User ID required', ['error_code' => 'INVALID_USER_ID'], 400);
    }
    
    if (empty($template)) {
        jsonResponse(false, 'Template required', ['error_code' => 'MISSING_TEMPLATE'], 400);
    }
    
    // Fetch user data
    try {
        $stmt = $pdo->prepare("
            SELECT 
                u.id,
                u.name, 
                u.phone, 
                u.email, 
                COALESCE(s.plan, 'free') as plan,
                u.status
            FROM users u 
            LEFT JOIN subscriptions s ON u.id = s.user_id AND s.status = 'active'
            WHERE u.id = ?
            LIMIT 1
        ");
        
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("[WhatsApp Prepare] Database error fetching user - " . $e->getMessage());
        jsonResponse(false, 'Database error while fetching user', ['error_code' => 'DB_USER_FETCH_ERROR'], 500);
    }
    
    if (!$user) {
        jsonResponse(false, 'User not found', ['error_code' => 'USER_NOT_FOUND'], 404);
    }
    
    if (empty($user['phone'])) {
        jsonResponse(false, 'User has no phone number', ['error_code' => 'NO_PHONE'], 400);
    }
    
    // Clean phone number (remove non-digits)
    $cleanPhone = preg_replace('/\D/', '', $user['phone']);
    if (empty($cleanPhone)) {
        jsonResponse(false, 'Invalid phone number format', ['error_code' => 'INVALID_PHONE'], 400);
    }
    
    $stats = [
        'active_teachers' => 0,
        'premium_educators' => 0,
        'active_requests' => 0,
        'regions_count' => 14
    ];
    
    try {
        // Count active teachers
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active'");
        $stats['active_teachers'] = (int)$stmt->fetchColumn();
        
        // Count premium educators
        $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM subscriptions WHERE status = 'active' AND plan != 'free'");
        $stats['premium_educators'] = (int)$stmt->fetchColumn();
        
        // Count active transfer requests
        $stmt = $pdo->query("SELECT COUNT(*) FROM transfer_requests WHERE status = 'active'");
        $stats['active_requests'] = (int)$stmt->fetchColumn();
        
        // Count regions
        $stmt = $pdo->query("SELECT COUNT(*) FROM regions");
        $regionsCount = (int)$stmt->fetchColumn();
        if ($regionsCount > 0) {
            $stats['regions_count'] = $regionsCount;
        }
        
        error_log("[WhatsApp Prepare] Stats fetched: " . json_encode($stats));
        
    } catch (PDOException $e) {
        error_log("[WhatsApp Prepare] Stats query error (using defaults): " . $e->getMessage());
    }
    
    // Generate time-based greeting
    $hour = (int)date('H');
    if ($hour < 12) {
        $greeting = 'Good morning';
    } elseif ($hour < 17) {
        $greeting = 'Good afternoon';
    } else {
        $greeting = 'Good evening';
    }
    
    // Get base URL for links in messages
    $baseUrl = defined('BASE_URL') ? BASE_URL : (defined('SITE_URL') ? SITE_URL : 'https://www.itransfernamibia.com');
    
    // WhatsApp wa.me links have issues with some emoji unicode characters
    // Using simple ASCII symbols and text that render consistently across all devices
    $messages = [
        'reminder_create_transfer' => "{$greeting} {$user['name']}!\n\nWe noticed you've set up your profile on *iTransfer Namibia* but haven't created a transfer request yet.\n\n[Why create a request?]\nYour transfer request helps us match you with teachers who want to swap positions. Without it, other educators can't find you!\n\n[Platform Activity]\n* {$stats['active_teachers']} teachers currently searching\n* {$stats['active_requests']} active transfer opportunities\n* Coverage across all {$stats['regions_count']} regions\n\n[It only takes 2 minutes:]\n1. Select your current school\n2. Choose your desired location\n3. Submit and start matching!\n\n>> Create your request now:\n{$baseUrl}/dashboard\n\nQuestions? Just reply to this message - we're here to help!\n\n_Team iTransfer Namibia_\n_Connecting Educators Nationwide_",
        
        'reminder_upgrade_plan' => "Hi {$user['name']}!\n\nYou're doing great on iTransfer, but we noticed you're still on the *" . ucfirst($user['plan']) . " Plan*.\n\n[Here's what Premium members get:]\n\n+ *Unlimited Requests* - Create as many transfer requests as you need\n+ *Priority Matching* - Appear first in search results\n+ *Direct Messaging* - Contact matches instantly\n+ *Advanced Filters* - Search by region, circuit & phase\n+ *Escrow Protection* - Secure swap coordination\n\n[Did you know?]\nPremium members find matches *3x faster* than free users!\n\nJoin {$stats['premium_educators']} educators already using Premium features.\n\n>> Upgrade now and find your perfect match:\n{$baseUrl}/dashboard/subscription\n\nNot sure? Reply to this message and we'll explain how Premium can help your specific situation.\n\n_iTransfer Namibia Team_\n_Your Career, Your Choice_",
        
        'profile_incomplete' => "Hi {$user['name']}!\n\nYour iTransfer profile is *almost complete!* A few more details will help other teachers discover you.\n\n[Please add:]\n* Teaching phases & subjects\n* Current school location\n* Years of experience\n* Profile photo\n\n[Pro tip:] Complete profiles receive *5x more visibility* in search results!\n\n>> Update your profile now:\n{$baseUrl}/dashboard/profile\n\nTakes just 2 minutes to boost your chances!\n\nNeed help? Reply here!\n\n_Team iTransfer_",
        
        'new_match_found' => "*Great news, {$user['name']}!*\n\nWe found a potential transfer match based on your preferences!\n\n[Match Highlights:]\n* Compatible teaching phase & subjects\n* Located in your desired region\n* Actively seeking a swap\n* Profile verified\n\n>> View your match now:\n{$baseUrl}/dashboard/matches\n\n[Act quickly!] {$stats['active_teachers']} teachers are currently active on the platform.\n\n_iTransfer Namibia_\n_Finding Your Perfect Match_",
        
        'welcome_new_user' => "*Welcome to iTransfer Namibia, {$user['name']}!*\n\nYou've joined Namibia's leading teacher transfer platform. We're excited to help you find your ideal teaching position!\n\n[Quick Start Guide:]\n1. Complete your teaching profile\n2. Create your first transfer request\n3. Browse {$stats['active_requests']} live opportunities\n\n>> Your Dashboard:\n{$baseUrl}/dashboard\n\n[Need guidance?]\nOur team is here to help! Reply to this message anytime with questions.\n\nLet's find your perfect match!\n\n_Team iTransfer Namibia_\n_Connecting " . number_format($stats['active_teachers']) . " Namibian Educators_",
        
        'document_reminder' => "Hi {$user['name']}!\n\nWe noticed your profile is missing some documents needed for transfer verification:\n\n[Missing Documents:]\n" . ($extraData['missing_docs'] ?? '* Document verification needed') . "\n\n>> Upload now:\n{$baseUrl}/dashboard/documents\n\nComplete documentation helps build trust with potential matches and speeds up the transfer process.\n\nNeed help? Reply to this message!\n\n_iTransfer Namibia Team_",
        
        'custom_message' => "Hi {$user['name']}!\n\nThis is a personal message from the iTransfer Namibia support team:\n\n" . ($extraData['custom_message'] ?? '_Your message will appear here_') . "\n\nIf you have any questions, feel free to reply to this WhatsApp message directly.\n\nBest regards,\n{$admin['name']}\n_iTransfer Namibia Team_"
    ];
    
    // Select template or fallback to custom
    if (!isset($messages[$template])) {
        error_log("[WhatsApp Prepare] Template '$template' not found, using custom_message");
        $template = 'custom_message';
    }
    
    $message = $messages[$template];
    
    error_log("[WhatsApp Prepare] Successfully prepared message for user $userId using template '$template'");
    
    $message = mb_convert_encoding($message, 'UTF-8', 'UTF-8');
    
    jsonResponse(true, 'Message prepared successfully', [
        'message' => $message,
        'phone' => $cleanPhone,
        'whatsapp_link' => "https://wa.me/{$cleanPhone}?text=" . rawurlencode($message),
        'user_name' => $user['name'],
        'user_email' => $user['email'],
        'template_used' => $template,
        'stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("[WhatsApp Prepare] Fatal Error: " . $e->getMessage());
    error_log("[WhatsApp Prepare] Stack Trace: " . $e->getTraceAsString());
    error_log("[WhatsApp Prepare] File: " . $e->getFile() . " | Line: " . $e->getLine());
    
    if (function_exists('jsonResponse')) {
        jsonResponse(false, 'Failed to prepare message: ' . $e->getMessage(), [
            'error_code' => 'SYSTEM_ERROR',
            'error_type' => get_class($e),
            'timestamp' => date('Y-m-d H:i:s')
        ], 500);
    } else {
        // Fallback if jsonResponse not available
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'System error: ' . $e->getMessage(),
            'error_code' => 'CRITICAL_ERROR'
        ]);
        exit;
    }
}
