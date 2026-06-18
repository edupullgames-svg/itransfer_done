<?php
/**
 * Sales Portal Index - Redirects to dashboard or login
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Check if sales admin is logged in
if (!Auth::check()) {
    header('Location: ' . BASE_PATH . '/sales/login');
    exit;
}

$user = Auth::user();
if ($user['role'] !== 'sales_admin') {
    // Not a sales admin, redirect to regular login
    header('Location: ' . BASE_PATH . '/login');
    exit;
}

// Redirect to dashboard
header('Location: ' . BASE_PATH . '/sales/dashboard');
exit;
