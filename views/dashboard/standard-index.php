<?php
/**
 * Standard User Dashboard - Unified Layout
 * Redirects to main index.php which handles all plans
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

// Redirect to unified dashboard
header('Location: ' . BASE_PATH . '/dashboard');
exit;
