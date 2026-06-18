<?php
/**
 * User Detail Management v2.1
 * Enterprise-Grade 360° User Management System
 * Light Theme | Clean Architecture | API-Driven
 * 
 * Added Match Calculator section and fixed WhatsApp encoding
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/AdminLayout.php';

// Require admin access
requireLogin();
$adminUser = requireAdminAccess();

// Validate user ID
$userId = $_GET['id'] ?? null;
if (!$userId || !is_numeric($userId)) {
    header('Location: ' . BASE_PATH . '/admin/users.php');
    exit;
}

$userId = intval($userId);

$layout = new AdminLayout($pdo, $adminUser);
$layout->setPageTitle('User Details')
       ->setPageDescription('Comprehensive view of user profile and activity')
       ->setSidebarActive('users')
       ->addBreadcrumb('Users', BASE_PATH . '/admin/users.php')
       ->addBreadcrumb('User Details');

// Render header and navigation
$layout->renderHeader();
$layout->renderNavigation();
$layout->renderBreadcrumbs();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - iTransfer Namibia</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Alpine.js for reactive state management -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- SweetAlert2 for modals -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Toastify for notifications -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    
    <style>
        [x-cloak] { display: none !important; }
        
        .stat-card {
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
        }
        
        .tab-button {
            transition: all 0.2s ease;
        }
        
        .tab-button.active {
            border-bottom: 3px solid #2563eb;
            color: #2563eb;
            font-weight: 600;
        }
        
        /* Added impressive animated phase styling with visual differentiation */
        .phase-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-left-width: 4px;
        }
        
        .phase-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.2);
        }
        
        .phase-card.junior-primary {
            border-left-color: #f97316;
            background: linear-gradient(135deg, #fff7ed 0%, #ffffff 100%);
        }
        
        .phase-card.junior-primary .phase-icon {
            background: linear-gradient(135deg, #f97316 0%, #fb923c 100%);
            color: white;
        }
        
        .phase-card.upper-primary {
            border-left-color: #10b981;
            background: linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%);
        }
        
        .phase-card.upper-primary .phase-icon {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            color: white;
        }
        
        .phase-card.junior-secondary {
            border-left-color: #8b5cf6;
            background: linear-gradient(135deg, #f5f3ff 0%, #ffffff 100%);
        }
        
        .phase-card.junior-secondary .phase-icon {
            background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
            color: white;
        }
        
        .phase-card.senior-secondary {
            border-left-color: #3b82f6;
            background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
        }
        
        .phase-card.senior-secondary .phase-icon {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
        }
        
        .phase-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            animation: iconPulse 2s ease-in-out infinite;
        }
        
        @keyframes iconPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .phase-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            animation: badgeSlide 0.3s ease-out;
        }
        
        @keyframes badgeSlide {
            from {
                opacity: 0;
                transform: translateX(-10px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .phase-card.junior-primary .phase-badge {
            background-color: #fed7aa;
            color: #9a3412;
        }
        
        .phase-card.upper-primary .phase-badge {
            background-color: #a7f3d0;
            color: #065f46;
        }
        
        .phase-card.junior-secondary .phase-badge {
            background-color: #ddd6fe;
            color: #5b21b6;
        }
        
        .phase-card.senior-secondary .phase-badge {
            background-color: #bfdbfe;
            color: #1e40af;
        }
        
        .subject-chip {
            display: inline-block;
            padding: 4px 10px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            font-size: 12px;
            margin: 2px;
            transition: all 0.2s;
        }
        
        .subject-chip:hover {
            border-color: #3b82f6;
            background: #eff6ff;
            transform: scale(1.05);
        }
        
        .grade-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        
        .grade-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: white;
            border: 2px solid #e5e7eb;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.2s;
        }
        
        .grade-badge:hover {
            border-color: #3b82f6;
            background: #eff6ff;
            transform: scale(1.1);
        }
        
        /* Match card styles */
        .match-card {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .match-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        
        .match-card.excellent {
            border-color: #10b981;
            background: linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%);
        }
        
        .match-card.good {
            border-color: #3b82f6;
            background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
        }
        
        .match-card.fair {
            border-color: #f59e0b;
            background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
        }
        
        .match-card.potential {
            border-color: #6b7280;
            background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%);
        }
        
        .score-ring {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
        }
        
        .score-ring.excellent { background: linear-gradient(135deg, #10b981, #34d399); color: white; }
        .score-ring.good { background: linear-gradient(135deg, #3b82f6, #60a5fa); color: white; }
        .score-ring.fair { background: linear-gradient(135deg, #f59e0b, #fbbf24); color: white; }
        .score-ring.potential { background: linear-gradient(135deg, #6b7280, #9ca3af); color: white; }
        
        .phase-modal-popup .swal2-popup {
            animation: modalZoomIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        @keyframes modalZoomIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .phase-config-modal .swal2-content {
            max-height: 400px; /* Adjust as needed */
            overflow-y: auto;
        }
        
        .phase-config-modal input[type="checkbox"]:checked {
            animation: checkBounce 0.3s ease;
        }
        
        @keyframes checkBounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }
        
        /* Admin notes modal styling */
        .admin-notes-modal textarea {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
        }
        
        .admin-notes-modal textarea::placeholder {
            color: #9ca3af;
            font-size: 13px;
        }
        
        /* Enhanced scrollbar for modals */
        .swal2-popup ::-webkit-scrollbar {
            width: 8px;
        }
        
        .swal2-popup ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }
        
        .swal2-popup ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        
        .swal2-popup ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Custom styles for SweetAlert inputs */
        .swal-input {
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            width: 100%;
        }
        .swal-input:focus {
            outline: none;
            ring: 2px;
            ring-color: #3b82f6;
            border-color: #3b82f6;
        }
        .swal-input[type="textarea"] {
            resize: none;
        }
        .swal2-modal .swal2-textarea { /* Specific override for SweetAlert's textarea */
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            width: 100%;
            resize: none;
        }
        /* Custom styles for Phase modal */
        .phase-modal-popup .swal2-actions {
            display: flex;
            justify-content: center; /* Center the buttons */
        }
        .phase-config-modal .swal2-content {
            max-height: 400px; /* Adjust as needed */
            overflow-y: auto;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" x-data="userDetailApp(<?= $userId ?>)" x-init="init()" x-cloak>
    
    <!-- Top Navigation Bar -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center gap-4">
                    <a href="<?= BASE_PATH ?>/admin/users.php" class="flex items-center gap-2 text-gray-600 hover:text-gray-900 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        <span class="font-medium">Back to Users</span>
                    </a>
                    <div class="h-6 w-px bg-gray-300"></div>
                    <h1 class="text-xl font-bold text-gray-900">User Profile Management</h1>
                </div>
                
                <div class="flex items-center gap-3">
                    <!-- Added Match Calculator button -->
                    <button @click="openMatchCalculator()" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        Find Matches
                    </button>
                    <button @click="printProfile()" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        Print
                    </button>
                    <button @click="exportProfile()" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        Export
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Loading State -->
        <div x-show="loading" x-cloak class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="loading-shimmer h-24 rounded-xl"></div>
                <div class="loading-shimmer h-24 rounded-xl"></div>
                <div class="loading-shimmer h-24 rounded-xl"></div>
                <div class="loading-shimmer h-24 rounded-xl"></div>
            </div>
            <div class="loading-shimmer h-96 rounded-xl"></div>
        </div>

        <!-- Metrics Cards -->
        <div x-show="!loading" x-cloak class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <!-- Transfer Requests Card -->
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600">Transfer Requests</p>
                        <p class="text-2xl font-bold text-gray-900 mt-2" x-text="user?.metrics?.total_transfers || 0"></p>
                        <p class="text-xs text-gray-500 mt-1">
                            <span x-text="user?.metrics?.active_transfers || 0"></span> active
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Escrow Offers Card -->
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600">Escrow Offers</p>
                        <p class="text-2xl font-bold text-gray-900 mt-2" x-text="user?.metrics?.total_escrows || 0"></p>
                        <p class="text-xs text-gray-500 mt-1">
                            <span x-text="user?.metrics?.pending_escrows || 0"></span> pending
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Documents Card -->
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600">Documents</p>
                        <p class="text-2xl font-bold text-gray-900 mt-2" x-text="user?.metrics?.total_documents || 0"></p>
                        <p class="text-xs text-gray-500 mt-1">
                            <span x-text="user?.metrics?.verified_documents || 0"></span> verified
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Activity Score Card -->
            <div class="stat-card bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600">Activity Score</p>
                        <p class="text-2xl font-bold text-gray-900 mt-2">
                            <span x-text="calculateActivityScore()"></span>%
                        </p>
                        <p class="text-xs text-gray-500 mt-1">User engagement</p>
                    </div>
                    <div class="w-12 h-12 bg-amber-100 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div x-show="!loading" x-cloak class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            
            <!-- Left Sidebar -->
            <div class="lg:col-span-1 space-y-6">
                
                <!-- User Avatar & Info Card -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="text-center">
                        <div class="relative inline-block">
                            <img :src="getUserAvatar()" :alt="user?.name" class="w-24 h-24 rounded-full object-cover border-4 border-gray-100">
                            <span :class="{
                                'absolute bottom-0 right-0 w-6 h-6 rounded-full border-4 border-white': true,
                                'bg-emerald-500': user?.status === 'active',
                                'bg-red-500': user?.status === 'banned',
                                'bg-amber-500': user?.status === 'pending'
                            }"></span>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900 mt-4" x-text="user?.name"></h2>
                        <p class="text-sm text-gray-600 mt-1" x-text="user?.email"></p>
                        
                        <!-- Enhanced role badge immediately below avatar with enterprise styling -->
                        <div x-show="user?.role" class="mt-3">
                            <div :class="{
                                'inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-sm shadow-2xl border backdrop-blur-sm transform transition-all duration-300 hover:scale-105': true,
                                'bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 shadow-blue-900/50 border-blue-400/20': user?.role === 'teacher',
                                'bg-gradient-to-br from-purple-600 via-purple-700 to-indigo-900 shadow-purple-900/50 border-purple-400/20': user?.role === 'hod',
                                'bg-gradient-to-br from-amber-500 via-amber-600 to-yellow-700 shadow-amber-800/50 border-amber-400/30': user?.role === 'principal',
                                'bg-gradient-to-br from-teal-600 via-teal-700 to-cyan-800 shadow-teal-900/50 border-teal-400/20': user?.role === 'secretary',
                                'bg-gradient-to-br from-red-600 via-red-700 to-rose-800 shadow-red-900/50 border-red-400/20': user?.role === 'admin' || user?.role === 'super_admin'
                            }">
                                <!-- Teacher Icon -->
                                <svg x-show="user?.role === 'teacher'" class="w-5 h-5 text-yellow-300" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2L1 7l11 5 9-4.09V17h2V7L12 2zM4 17v4.18c0 1.64 3.58 2.82 8 2.82s8-1.18 8-2.82V17l-8 3.64L4 17z"/>
                                </svg>
                                <!-- HOD Icon -->
                                <svg x-show="user?.role === 'hod'" class="w-5 h-5 text-purple-200" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M20 6h-4V4c0-1.11-.89-2-2-2h-4c-1.11 0-2 .89-2 2v2H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-6 0h-4V4h4v2z"/>
                                </svg>
                                <!-- Principal Icon -->
                                <svg x-show="user?.role === 'principal'" class="w-5 h-5 text-yellow-100" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/>
                                </svg>
                                <!-- Secretary Icon -->
                                <svg x-show="user?.role === 'secretary'" class="w-5 h-5 text-teal-200" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/>
                                </svg>
                                <!-- Admin Icon -->
                                <svg x-show="user?.role === 'admin' || user?.role === 'super_admin'" class="w-5 h-5 text-red-200" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/>
                                </svg>
                                <span class="text-white tracking-wide uppercase" x-text="user?.role === 'super_admin' ? 'Admin' : user?.role?.replace('_', ' ')"></span>
                            </div>
                        </div>
                        
                        <!-- Enhanced status and plan badges with rich enterprise gradient design -->
                        <div class="flex flex-wrap justify-center gap-2 mt-4">
                            <!-- Status Badge -->
                            <div :class="{
                                'inline-flex items-center gap-2 px-4 py-2 rounded-xl font-semibold text-sm shadow-lg transition-all duration-300 transform hover:scale-105 hover:shadow-xl': true,
                                'bg-gradient-to-r from-emerald-500 to-emerald-600 shadow-emerald-500/30': user?.status === 'active',
                                'bg-gradient-to-r from-red-500 to-red-600 shadow-red-500/30': user?.status === 'banned',
                                'bg-gradient-to-r from-amber-500 to-amber-600 shadow-amber-500/30': user?.status === 'pending'
                            }">
                                <div :class="{
                                    'w-2 h-2 rounded-full': true,
                                    'bg-white animate-pulse': user?.status === 'active',
                                    'bg-white': user?.status !== 'active'
                                }"></div>
                                <span class="text-white tracking-wide" x-text="user?.status?.toUpperCase()"></span>
                            </div>
                            
                            <!-- Verified Badge -->
                            <div x-show="user?.is_verified" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl font-semibold text-sm bg-gradient-to-r from-blue-500 to-blue-600 text-white shadow-lg shadow-blue-500/30 transition-all duration-300 transform hover:scale-105 hover:shadow-xl">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                                </svg>
                                <span class="tracking-wide">VERIFIED</span>
                            </div>
                            
                            <!-- Plan Badge -->
                            <div :class="{
                                'inline-flex items-center gap-2 px-4 py-2 rounded-xl font-semibold text-sm shadow-lg transition-all duration-300 transform hover:scale-105 hover:shadow-xl border backdrop-blur-sm': true,
                                'bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-purple-500/40 border-purple-400/30': user?.subscription?.plan === 'premium',
                                'bg-gradient-to-r from-amber-500 via-yellow-500 to-amber-600 text-white shadow-amber-500/50 border-yellow-400/40': user?.subscription?.plan === 'ultimate',
                                'bg-gradient-to-r from-gray-400 to-gray-500 text-white shadow-gray-400/30 border-gray-300/20': user?.subscription?.plan === 'free' || !user?.subscription?.plan
                            }">
                                <!-- Premium Icon -->
                                <svg x-show="user?.subscription?.plan === 'premium'" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                </svg>
                                <!-- Ultimate Icon -->
                                <svg x-show="user?.subscription?.plan === 'ultimate'" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/>
                                </svg>
                                <!-- Free Icon -->
                                <svg x-show="user?.subscription?.plan === 'free' || !user?.subscription?.plan" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                </svg>
                                <span class="tracking-wide" x-text="(user?.subscription?.plan || 'free').toUpperCase()"></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="mt-6 space-y-2">
                        <button @click="resetPassword()" class="w-full px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                            Reset Password
                        </button>
                        <button @click="changeStatus()" class="w-full px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                            Change Status
                        </button>
                        <button @click="deleteUser()" class="w-full px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition">
                            Delete User
                        </button>
                    </div>
                </div>

                <!-- WhatsApp Quick Actions -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"></path>
                        </svg>
                        <h3 class="font-semibold text-gray-900">WhatsApp Messages</h3>
                    </div>
                    
                    <div class="space-y-2">
                        <button @click="sendWhatsApp('reminder_create_transfer')" class="w-full px-4 py-2 text-sm font-medium text-left text-gray-700 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            Remind: Create Transfer
                        </button>
                        <button @click="sendWhatsApp('reminder_upgrade_plan')" class="w-full px-4 py-2 text-sm font-medium text-left text-gray-700 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            Remind: Upgrade Plan
                        </button>
                        <button @click="sendWhatsApp('custom_message')" class="w-full px-4 py-2 text-sm font-medium text-left text-gray-700 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            Custom Message
                        </button>
                    </div>
                </div>

            </div>

            <!-- Main Content Area -->
            <div class="lg:col-span-3">
                
                <!-- Tabs Navigation -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
                    <div class="border-b border-gray-200 px-6">
                        <nav class="flex gap-8 overflow-x-auto" aria-label="Tabs">
                            <button 
                                @click="activeTab = 'profile'" 
                                :class="{'tab-button py-4 px-1 text-sm font-medium border-b-3 whitespace-nowrap': true, 'active': activeTab === 'profile', 'text-gray-500 hover:text-gray-700': activeTab !== 'profile'}">
                                Profile
                            </button>
                            <button 
                                @click="activeTab = 'phases'" 
                                :class="{'tab-button py-4 px-1 text-sm font-medium border-b-3 whitespace-nowrap': true, 'active': activeTab === 'phases', 'text-gray-500 hover:text-gray-700': activeTab !== 'phases'}">
                                Phases & Subjects
                            </button>
                            <button 
                                @click="activeTab = 'transfers'" 
                                :class="{'tab-button py-4 px-1 text-sm font-medium border-b-3 whitespace-nowrap': true, 'active': activeTab === 'transfers', 'text-gray-500 hover:text-gray-700': activeTab !== 'transfers'}">
                                Transfer Requests
                            </button>
                            <button 
                                @click="activeTab = 'documents'" 
                                :class="{'tab-button py-4 px-1 text-sm font-medium border-b-3 whitespace-nowrap': true, 'active': activeTab === 'documents', 'text-gray-500 hover:text-gray-700': activeTab !== 'documents'}">
                                Documents
                            </button>
                            <button 
                                @click="activeTab = 'subscription'" 
                                :class="{'tab-button py-4 px-1 text-sm font-medium border-b-3 whitespace-nowrap': true, 'active': activeTab === 'subscription', 'text-gray-500 hover:text-gray-700': activeTab !== 'subscription'}">
                                Subscription
                            </button>
                            <button 
                                @click="activeTab = 'activity'" 
                                :class="{'tab-button py-4 px-1 text-sm font-medium border-b-3 whitespace-nowrap': true, 'active': activeTab === 'activity', 'text-gray-500 hover:text-gray-700': activeTab !== 'activity'}">
                                Activity Log
                            </button>
                            <!-- Added Admin Tools tab for notes, todos, reminders -->
                            <button 
                                @click="activeTab = 'admin-tools'" 
                                :class="{'tab-button py-4 px-1 text-sm font-medium border-b-3 whitespace-nowrap': true, 'active': activeTab === 'admin-tools', 'text-gray-500 hover:text-gray-700': activeTab !== 'admin-tools'}">
                                Admin Tools
                            </button>
                        </nav>
                    </div>
                    
                    <!-- Tab Content -->
                    <div class="p-6">
                        
                        <!-- Profile Tab -->
                        <div x-show="activeTab === 'profile'" x-cloak>
                            <div class="space-y-6">
                                
                                <!-- Personal Information -->
                                <div class="bg-gray-50 rounded-lg p-6">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-900">Personal Information</h3>
                                        <button @click="editProfile()" class="text-sm font-medium text-blue-600 hover:text-blue-700">
                                            Edit
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Full Name</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.name"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Email Address</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.email"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Phone Number</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.phone || 'Not provided'"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Gender</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.gender || 'Not specified'"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">ID Number</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.id_number || 'Not provided'"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Employer Code</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.employer_code || 'Not provided'"></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Current Location -->
                                <div class="bg-gray-50 rounded-lg p-6">
                                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Current Location</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Region</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.profile?.current_region_name || 'Not set'"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Circuit</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.profile?.current_circuit_name || 'Not set'"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">School</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="user?.profile?.current_school_name || 'Not set'"></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bio & Notes -->
                                <div class="bg-gray-50 rounded-lg p-6">
                                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Bio & Notes</h3>
                                    <p class="text-sm text-gray-700" x-text="user?.bio || 'No bio provided'"></p>
                                    <div x-show="user?.admin_notes" class="mt-4 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                                        <label class="text-xs font-semibold text-amber-800">Admin Notes</label>
                                        <p class="text-sm text-amber-900 mt-1" x-text="user?.admin_notes"></p>
                                    </div>
                                    <button @click="editNotes()" class="mt-4 text-sm font-medium text-blue-600 hover:text-blue-700">
                                        Edit Admin Notes
                                    </button>
                                </div>

                                <!-- Registration Info -->
                                <div class="bg-gray-50 rounded-lg p-6">
                                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Registration Information</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Member Since</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="formatDate(user?.created_at)"></p>
                                        </div>
                                        <div>
                                            <label class="text-xs font-medium text-gray-500">Last Login</label>
                                            <p class="text-sm text-gray-900 mt-1" x-text="formatDate(user?.last_login) || 'Never'"></p>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Phases & Subjects Tab -->
                        <div x-show="activeTab === 'phases'" x-cloak>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <h3 class="text-lg font-semibold text-gray-900">Teaching Phases & Subjects</h3>
                                    <button @click="openPhaseModal(null, 'Junior Primary')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                        Add Junior Primary
                                    </button>
                                    <button @click="openPhaseModal(null, 'Upper Primary')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                        Add Upper Primary
                                    </button>
                                    <button @click="openPhaseModal(null, 'Junior Secondary')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-purple-600 rounded-lg hover:bg-purple-700 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                        Add Junior Secondary
                                    </button>
                                    <button @click="openPhaseModal(null, 'Senior Secondary')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                        Add Senior Secondary
                                    </button>
                                </div>

                                <template x-if="!user?.phases || user.phases.length === 0">
                                    <div class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
                                        <div class="text-6xl mb-4">📚</div>
                                        <p class="text-gray-600 mb-4">No teaching phases configured</p>
                                        <button @click="openPhaseModal(null, 'Junior Primary')" 
                                                class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all transform hover:scale-105 font-medium shadow-lg">
                                            Add First Phase
                                        </button>
                                    </div>
                                </template>

                                <template x-if="user?.phases && user.phases.length > 0">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Fixed key to use phase_key instead of non-existent id -->
                                        <template x-for="phase in user.phases" :key="phase.phase_key">
                                            <!-- Enhanced phase cards with visual differentiation by education level -->
                                            <div :class="'phase-card border rounded-lg p-5 ' + phase.phase_name.toLowerCase().replace(/ /g, '-')"
                                                class="phase-card">
                                                <div class="flex items-start justify-between mb-4">
                                                    <div class="flex items-center space-x-3">
                                                        <div class="phase-icon" :style="`background: ${getPhaseIconBackground(phase.phase_name)}; color: white;`" x-html="getPhaseIcon(phase.phase_name)"></div>
                                                        <div>
                                                            <h3 class="font-bold text-lg text-gray-900" x-text="phase.phase_name"></h3>
                                                            <div class="flex items-center space-x-2 mt-1">
                                                                <span class="phase-badge" x-text="'Grades ' + (phase.grades || []).join(', ')"></span>
                                                                <span x-show="phase.is_primary" class="inline-flex items-center px-2 py-1 bg-yellow-100 text-yellow-800 text-xs font-medium rounded-full">
                                                                    ⭐ Primary
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="flex space-x-2">
                                                        <button @click="editPhase(phase)" 
                                                                class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                            </svg>
                                                        </button>
                                                        <!-- Fixed to pass phase_key instead of non-existent id -->
                                                        <button @click="deletePhase(phase.phase_key)"
                                                            class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <!-- Grades Display -->
                                                <div class="mb-4">
                                                    <p class="text-xs font-semibold text-gray-600 mb-2 uppercase tracking-wide">Teaching Grades</p>
                                                    <div class="grade-list">
                                                        <template x-for="grade in (phase.grades || [])" :key="grade">
                                                            <div class="grade-badge" x-text="grade"></div>
                                                        </template>
                                                    </div>
                                                </div>
                                                
                                                <!-- Subjects Display -->
                                                <div>
                                                    <p class="text-xs font-semibold text-gray-600 mb-2 uppercase tracking-wide">
                                                        Subjects (<span x-text="(phase.subjects || []).length"></span>)
                                                    </p>
                                                    <div class="flex flex-wrap gap-1">
                                                        <template x-if="phase.subjects && phase.subjects.length > 0">
                                                            <template x-for="subject in phase.subjects" :key="subject.id || subject.subject_id">
                                                                <span class="subject-chip" x-text="subject.name || subject.subject_name"></span>
                                                            </template>
                                                        </template>
                                                        <template x-if="!phase.subjects || phase.subjects.length === 0">
                                                            <span class="text-sm text-gray-400 italic">No subjects assigned</span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Transfer Requests Tab -->
                        <div x-show="activeTab === 'transfers'" x-cloak>
                            <div class="space-y-6">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-lg font-semibold text-gray-900">Transfer Requests</h3>
                                    <button @click="createTransfer()" class="btn-primary">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                        Create Transfer
                                    </button>
                                </div>
                                
                                <template x-if="!user?.transfers || user.transfers.length === 0">
                                    <div class="text-center py-12 bg-gray-50 rounded-lg">
                                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <p class="text-gray-600 mb-4">No transfer requests yet</p>
                                        <button @click="createTransfer()" class="text-sm font-medium text-blue-600 hover:text-blue-700">
                                            Create First Transfer Request
                                        </button>
                                    </div>
                                </template>
                                
                                <div class="space-y-4">
                                    <template x-for="transfer in (user?.transfers || [])" :key="transfer.id">
                                        <div class="bg-white border border-gray-200 rounded-lg p-6 hover:shadow-md transition">
                                            <div class="flex items-start justify-between mb-4">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-3 mb-2">
                                                        <h4 class="font-semibold text-gray-900">
                                                            Transfer Request #<span x-text="transfer.id"></span>
                                                        </h4>
                                                        <span :class="{
                                                            'badge': true,
                                                            'bg-green-100 text-green-700': transfer.status === 'active',
                                                            'bg-gray-100 text-gray-700': transfer.status === 'inactive',
                                                            'bg-amber-100 text-amber-700': transfer.status === 'expired',
                                                            'bg-blue-100 text-blue-700': transfer.status === 'matched',
                                                            'bg-purple-100 text-purple-700': transfer.status === 'completed',
                                                            'bg-red-100 text-red-700': transfer.status === 'cancelled'
                                                        }" x-text="transfer.status.toUpperCase()"></span>
                                                    </div>
                                                    
                                                    <!-- Enhanced transfer display to show all database fields -->
                                                    <div class="text-sm text-gray-600 space-y-2 mt-3">
                                                        <!-- Current Location -->
                                                        <div class="bg-blue-50 p-3 rounded-lg">
                                                            <p class="font-semibold text-blue-900 mb-1">📍 Current Location</p>
                                                            <p><span class="font-medium">School:</span> <span x-text="transfer.current_school_name || transfer.current_school || 'Not specified'"></span></p>
                                                            <p><span class="font-medium">Circuit:</span> <span x-text="transfer.current_circuit_name || transfer.current_circuit || 'Not specified'"></span></p>
                                                            <p><span class="font-medium">Region:</span> <span x-text="transfer.current_region_name || transfer.current_region || 'Not specified'"></span></p>
                                                        </div>
                                                        
                                                        <!-- Desired Location -->
                                                        <div class="bg-green-50 p-3 rounded-lg">
                                                            <p class="font-semibold text-green-900 mb-1">🎯 Desired Location</p>
                                                            <p><span class="font-medium">School:</span> <span x-text="transfer.desired_school_name || transfer.desired_school || 'Any school'"></span></p>
                                                            <p><span class="font-medium">Circuit:</span> <span x-text="transfer.desired_circuit_name || transfer.desired_circuit || (transfer.allow_any_circuit ? 'Any Circuit' : 'Not specified')"></span></p>
                                                            <p><span class="font-medium">Region:</span> <span x-text="transfer.desired_region_name || transfer.desired_region || 'Not specified'"></span></p>
                                                        </div>
                                                        
                                                        <p x-show="transfer.destination_count > 0">
                                                            <span class="font-medium">Total Destinations:</span>
                                                            <span x-text="transfer.destination_count"></span>
                                                        </p>
                                                        <p x-show="transfer.escrow_count > 0">
                                                            <span class="font-medium">Escrow Offers:</span>
                                                            <span x-text="transfer.escrow_count" class="text-green-600 font-semibold"></span>
                                                        </p>
                                                        <p x-show="transfer.reason">
                                                            <span class="font-medium">Reason:</span> 
                                                            <span x-text="transfer.reason" class="text-gray-700"></span>
                                                        </p>
                                                        <!-- Additional Info -->
                                                        <div class="grid grid-cols-2 gap-2 mt-2">
                                                            <p><span class="font-medium">Subjects:</span> <span x-text="transfer.subjects || 'Not specified'"></span></p>
                                                            <p><span class="font-medium">Grades:</span> <span x-text="transfer.grades || 'Not specified'"></span></p>
                                                            <p><span class="font-medium">Transfer Type:</span> <span x-text="transfer.transfer_type || 'either'"></span></p>
                                                            <p><span class="font-medium">Urgency:</span> <span x-text="transfer.urgency || 'normal'"></span></p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-2 ml-4">
                                                    <button @click="editTransfer(transfer)" class="p-2 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded transition">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                        </svg>
                                                    </button>
                                                    <button @click="deactivateTransfer(transfer.id)" class="p-2 text-gray-600 hover:text-red-600 hover:bg-red-50 rounded transition">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <!-- Destinations list -->
                                            <div x-show="transfer.destinations && transfer.destinations.length > 0" class="mt-4 pt-4 border-t border-gray-200">
                                                <p class="text-xs font-medium text-gray-500 mb-2">Preferred Destinations:</p>
                                                <div class="flex flex-wrap gap-2">
                                                    <template x-for="(dest, index) in transfer.destinations" :key="dest.id">
                                                        <span class="inline-flex items-center px-3 py-1 text-sm bg-blue-50 text-blue-700 rounded-full">
                                                            <span class="font-medium mr-1" x-text="index + 1"></span>
                                                            <span x-text="dest.school_name || dest.circuit_name || dest.region_name"></span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Documents Tab -->
                        <div x-show="activeTab === 'documents'" x-cloak>
                            <div class="space-y-6">
                                <h3 class="text-lg font-semibold text-gray-900">Uploaded Documents</h3>

                                <template x-if="!user?.documents || user.documents.length === 0">
                                    <div class="text-center py-12 bg-gray-50 rounded-lg">
                                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                        </svg>
                                        <p class="text-gray-600">No documents uploaded yet</p>
                                    </div>
                                </template>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <template x-for="doc in user?.documents" :key="doc.id">
                                        <div class="bg-white border border-gray-200 rounded-lg p-6 hover:shadow-md transition">
                                            <div class="flex items-start gap-4">
                                                <!-- Document icon -->
                                                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                    </svg>
                                                </div>
                                                
                                                <div class="flex-1 min-w-0">
                                                    <h4 class="font-semibold text-gray-900 mb-1" x-text="doc.document_type.replace('_', ' ').toUpperCase()"></h4>
                                                    <p class="text-sm text-gray-600 mb-2 truncate" x-text="doc.file_path"></p>
                                                    
                                                    <div class="flex items-center gap-2 mb-3">
                                                        <span :class="{
                                                            'badge': true,
                                                            'bg-green-100 text-green-700': doc.verification_status === 'verified',
                                                            'bg-amber-100 text-amber-700': doc.verification_status === 'pending',
                                                            'bg-red-100 text-red-700': doc.verification_status === 'rejected'
                                                        }" x-text="doc.verification_status.toUpperCase()"></span>
                                                    </div>
                                                    
                                                    <p x-show="doc.verification_notes" class="text-xs text-gray-600 mb-3">
                                                        <span class="font-medium">Notes:</span> <span x-text="doc.verification_notes"></span>
                                                    </p>
                                                    
                                                    <div class="flex items-center gap-2">
                                                        <a :href="doc.file_path" target="_blank" class="text-sm font-medium text-blue-600 hover:text-blue-700">
                                                            View
                                                        </a>
                                                        <span x-show="doc.verification_status === 'pending'" class="text-gray-300">|</span>
                                                        <button x-show="doc.verification_status === 'pending'" @click="verifyDocument(doc.id)" class="text-sm font-medium text-green-600 hover:text-green-700">
                                                            Verify
                                                        </button>
                                                        <span x-show="doc.verification_status === 'pending'" class="text-gray-300">|</span>
                                                        <button x-show="doc.verification_status === 'pending'" @click="rejectDocument(doc.id)" class="text-sm font-medium text-red-600 hover:text-red-700">
                                                            Reject
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Subscription Tab -->
                        <div x-show="activeTab === 'subscription'" x-cloak>
                            <div class="space-y-6">
                                
                                <!-- Current Plan -->
                                <div class="bg-gradient-to-br from-blue-50 to-purple-50 rounded-lg p-6 border border-blue-200">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-3 mb-2">
                                                <h3 class="text-2xl font-bold text-gray-900" x-text="(user?.subscription?.plan || 'Free').toUpperCase() + ' PLAN'"></h3>
                                                <span :class="{
                                                    'badge': true,
                                                    'bg-green-100 text-green-700': user?.subscription?.status === 'active',
                                                    'bg-amber-100 text-amber-700': user?.subscription?.status === 'pending',
                                                    'bg-red-100 text-red-700': user?.subscription?.status === 'cancelled'
                                                }" x-text="(user?.subscription?.status || 'active').toUpperCase()"></span>
                                            </div>
                                            <p class="text-sm text-gray-600" x-show="user?.subscription?.started_at">
                                                Since: <span x-text="formatDate(user?.subscription?.started_at)"></span>
                                            </p>
                                            <p class="text-sm text-gray-600" x-show="user?.subscription?.expires_at">
                                                Expires: <span x-text="formatDate(user?.subscription?.expires_at)"></span>
                                            </p>
                                        </div>
                                        <button @click="changePlan()" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                            Change Plan
                                        </button>
                                    </div>
                                </div>

                                <!-- Payment History -->
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment History</h3>
                                    
                                    <template x-if="!user?.payments || user.payments.length === 0">
                                        <div class="text-center py-8 bg-gray-50 rounded-lg">
                                            <p class="text-gray-600">No payment history</p>
                                        </div>
                                    </template>

                                    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                        <div class="overflow-x-auto">
                                            <table class="w-full">
                                                <thead class="bg-gray-50 border-b border-gray-200">
                                                    <tr>
                                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
                                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Amount</th>
                                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Method</th>
                                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Reference</th>
                                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-200">
                                                    <template x-for="payment in user?.payments" :key="payment.id">
                                                        <tr class="hover:bg-gray-50">
                                                            <td class="px-4 py-3 text-sm text-gray-900" x-text="formatDate(payment.created_at)"></td>
                                                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">N$<span x-text="payment.amount"></span></td>
                                                            <td class="px-4 py-3 text-sm text-gray-600" x-text="payment.payment_method"></td>
                                                            <td class="px-4 py-3 text-sm text-gray-600" x-text="payment.transaction_reference || '-'"></td>
                                                            <td class="px-4 py-3">
                                                                <span :class="{
                                                                    'badge': true,
                                                                    'bg-green-100 text-green-700': payment.status === 'approved',
                                                                    'bg-amber-100 text-amber-700': payment.status === 'pending',
                                                                    'bg-red-100 text-red-700': payment.status === 'rejected'
                                                                }" x-text="payment.status.toUpperCase()"></span>
                                                            </td>
                                                            <td class="px-4 py-3">
                                                                <button x-show="payment.status === 'pending'" @click="approvePayment(payment.id)" class="text-sm font-medium text-green-600 hover:text-green-700 mr-3">
                                                                    Approve
                                                                </button>
                                                                <button x-show="payment.status === 'pending'" @click="rejectPayment(payment.id)" class="text-sm font-medium text-red-600 hover:text-red-700">
                                                                    Reject
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Activity Log Tab -->
                        <div x-show="activeTab === 'activity'" x-cloak>
                            <div class="space-y-4">
                                <h3 class="text-lg font-semibold text-gray-900">Activity Timeline</h3>

                                <template x-if="!user?.activity || user.activity.length === 0">
                                    <div class="text-center py-12 bg-gray-50 rounded-lg">
                                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <p class="text-gray-600">No activity recorded</p>
                                    </div>
                                </template>

                                <div class="relative">
                                    <div class="absolute top-0 left-5 h-full w-0.5 bg-gray-200"></div>
                                    
                                    <div class="space-y-6">
                                        <template x-for="activity in user?.activity" :key="activity.id">
                                            <div class="relative flex gap-4">
                                                <div :class="{
                                                    'relative z-10 w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0': true,
                                                    'bg-blue-100': activity.action_type === 'update',
                                                    'bg-green-100': activity.action_type === 'create',
                                                    'bg-red-100': activity.action_type === 'delete',
                                                    'bg-purple-100': activity.action_type === 'login',
                                                    'bg-amber-100': activity.action_type === 'other'
                                                }">
                                                    <svg class="w-5 h-5" :class="{
                                                        'text-blue-600': activity.action_type === 'update',
                                                        'text-green-600': activity.action_type === 'create',
                                                        'text-red-600': activity.action_type === 'delete',
                                                        'text-purple-600': activity.action_type === 'login',
                                                        'text-amber-600': activity.action_type === 'other'
                                                    }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                </div>
                                                <div class="flex-1 bg-white border border-gray-200 rounded-lg p-4">
                                                    <div class="flex items-start justify-between mb-2">
                                                        <h4 class="font-semibold text-gray-900" x-text="activity.action_description"></h4>
                                                        <span class="text-xs text-gray-500" x-text="formatDate(activity.created_at)"></span>
                                                    </div>
                                                    <p class="text-sm text-gray-600" x-text="activity.details"></p>
                                                    <p x-show="activity.admin_name" class="text-xs text-gray-500 mt-2">
                                                        By: <span x-text="activity.admin_name"></span>
                                                    </p>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- New Admin Tools Tab -->
                        <div x-show="activeTab === 'admin-tools'" x-cloak>
                            <div class="space-y-6">
                                
                                <!-- Admin Notes Section -->
                                <div class="bg-white border border-gray-200 rounded-lg p-6">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-900">Admin Notes</h3>
                                        <button @click="editNotes()" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                            Edit Notes
                                        </button>
                                    </div>
                                    <div class="prose max-w-none">
                                        <p x-show="!user?.admin_notes" class="text-gray-500 italic">No admin notes yet</p>
                                        <p x-show="user?.admin_notes" x-text="user?.admin_notes" class="text-gray-700 whitespace-pre-wrap"></p>
                                    </div>
                                </div>
                                
                                <!-- TODO List Section -->
                                <div class="bg-white border border-gray-200 rounded-lg p-6">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-900">To-Do Items</h3>
                                        <button @click="addTodo()" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                            Add Todo
                                        </button>
                                    </div>
                                    
                                    <template x-if="!user?.todos || user.todos.length === 0">
                                        <p class="text-gray-500 italic text-center py-4">No to-do items</p>
                                    </template>
                                    
                                    <div class="space-y-3">
                                        <template x-for="todo in user?.todos" :key="todo.id">
                                            <div class="flex items-start gap-3 p-4 border border-gray-200 rounded-lg hover:border-blue-300 transition">
                                                <input 
                                                    type="checkbox" 
                                                    :checked="todo.status === 'completed'"
                                                    @change="toggleTodo(todo.id)"
                                                    class="mt-1 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                                <div class="flex-1">
                                                    <p :class="{'text-gray-900': todo.status === 'pending', 'text-gray-500 line-through': todo.status === 'completed'}" x-text="todo.title"></p>
                                                    <p x-show="todo.description" class="text-sm text-gray-600 mt-1" x-text="todo.description"></p>
                                                    <div class="flex items-center gap-4 mt-2">
                                                        <span x-show="todo.due_date" class="text-xs text-gray-500">
                                                            Due: <span x-text="formatDate(todo.due_date)"></span>
                                                        </span>
                                                        <span x-show="todo.created_by_name" class="text-xs text-gray-500">
                                                            By: <span x-text="todo.created_by_name"></span>
                                                        </span>
                                                    </div>
                                                </div>
                                                <button @click="deleteTodo(todo.id)" class="text-red-600 hover:text-red-700">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                
                                <!-- Reminders Section -->
                                <div class="bg-white border border-gray-200 rounded-lg p-6">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-900">Reminders</h3>
                                        <button @click="addReminder()" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                            Add Reminder
                                        </button>
                                    </div>
                                    
                                    <template x-if="!user?.reminders || user.reminders.length === 0">
                                        <p class="text-gray-500 italic text-center py-4">No reminders set</p>
                                    </template>
                                    
                                    <div class="space-y-3">
                                        <template x-for="reminder in user?.reminders" :key="reminder.id">
                                            <div class="flex items-start gap-3 p-4 border border-gray-200 rounded-lg" :class="{'border-amber-300 bg-amber-50': reminder.status === 'pending'}">
                                                <div class="flex-1">
                                                    <p class="font-medium text-gray-900" x-text="reminder.title"></p>
                                                    <p x-show="reminder.message" class="text-sm text-gray-600 mt-1" x-text="reminder.message"></p>
                                                    <div class="flex items-center gap-4 mt-2">
                                                        <span class="text-xs px-2 py-1 rounded" :class="{'bg-amber-100 text-amber-700': reminder.status === 'pending', 'bg-gray-100 text-gray-700': reminder.status === 'completed'}">
                                                            <span x-text="reminder.status.toUpperCase()"></span>
                                                        </span>
                                                        <span class="text-xs text-gray-500">
                                                            Remind: <span x-text="formatDate(reminder.remind_at)"></span>
                                                        </span>
                                                    </div>
                                                </div>
                                                <button @click="deleteReminder(reminder.id)" class="text-red-600 hover:text-red-700">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                
                            </div>
                        </div>

                    </div>
                </div>

            </div>

        </div>

    </div>

    <script>
        function userDetailApp(userId) {
            return {
                userId: userId,
                user: null,
                loading: true,
                activeTab: 'profile', // Changed default to 'profile' for clarity
                
                // Properties for transfer modal
                showTransferModal: false,
                transferModalMode: 'add', // 'edit' or 'create'
                selectedTransfer: null,

                // Properties for location data
                locationData: {
                    regions: [],
                    circuits: [],
                    schools: []
                },
                
                // Properties for phase modal
                phaseModal: {
                    open: false,
                    mode: 'create', // 'create' or 'edit'
                    phase: '',
                    phase_id: null, // Added to store phase ID for editing
                    phase_key: null, // Added to store phase key for editing
                    selectedGrades: [],
                    selectedSubjects: [],
                    isPrimary: false,
                    loading: true,
                    error: null
                },
                phaseConfig: { // To store subjects and grades fetched from API
                    subjects: [],
                    grades: []
                },
                
                showMatchCalculator: false,
                matchCalculator: {
                    loading: false,
                    matches: [],
                    stats: {
                        total_matches: 0,
                        mutual_matches: 0,
                        high_compatibility: 0,
                        excellent_matches: 0
                    },
                    error: null // Added error property
                },
                
                async init() {
                    await this.loadUserData();
                    // Load locations in parallel to speed up initial load
                    this.loadLocations(); 
                    this.loading = false; // Set loading to false after data is loaded
                },

                async loadUserData() {
                    this.loading = true; // Keep loading true while fetching
                    try {
                        console.log('[v0] Loading user data for ID:', this.userId);
                        
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user.php?user_id=${this.userId}&include=transfers,phases,documents,activity,payments,todos,reminders`);
                        
                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                        }
                        
                        const data = await response.json();
                        
                        console.log('[v0] API Response:', {
                            success: data.success,
                            hasData: !!data.data,
                            transfersCount: data.data?.transfers?.length || 0,
                            transfers: data.data?.transfers,
                            paymentsCount: data.data?.payments?.length || 0,
                            phasesCount: data.data?.phases?.length || 0
                        });
                        
                        if (!data.success) {
                            throw new Error(data.message || 'API returned success: false');
                        }
                        
                        if (!data.data) {
                            throw new Error('No data returned from API');
                        }
                        
                        this.user = {
                            ...data.data,
                            transfers: data.data.transfers || [],
                            payments: data.data.payments || [],
                            phases: data.data.phases || [],
                            documents: data.data.documents || [],
                            activity: data.data.activity || [],
                            todos: data.data.todos || [],
                            reminders: data.data.reminders || [],
                            metrics: data.data.metrics || {
                                total_transfers: 0,
                                active_transfers: 0,
                                total_documents: 0,
                                total_payments: 0
                            }
                        };
                        
                        console.log('[v0] User data loaded successfully:', {
                            transfers: this.user.transfers.length,
                            transfersData: this.user.transfers,
                            payments: this.user.payments.length,
                            phases: this.user.phases.length
                        });
                        
                    } catch (error) {
                        console.error('[v0] Load user data error:', error);
                        this.showToast('Failed to load user data: ' + error.message, 'error');
                        this.user = {
                            transfers: [],
                            payments: [],
                            phases: [],
                            documents: [],
                            activity: [],
                            todos: [],
                            reminders: [],
                            metrics: { total_transfers: 0, active_transfers: 0, total_documents: 0, total_payments: 0 }
                        };
                    } finally {
                        this.loading = false;
                    }
                },

                getUserAvatar() {
                    if (this.user?.profile_picture) {
                        return this.user.profile_picture;
                    }
                    const gender = this.user?.gender?.toLowerCase() || 'male';
                    return `<?= BASE_PATH ?>/assets/images/avatars/${gender}.webp`;
                },

                calculateActivityScore() {
                    if (!this.user) return 0;
                    const hasProfile = this.user.profile ? 20 : 0; // Placeholder, could be more granular
                    const hasPhases = (this.user.phases?.length || 0) > 0 ? 20 : 0;
                    const hasTransfers = (this.user.transfers?.length || 0) > 0 ? 20 : 0;
                    const hasDocuments = (this.user.documents?.length || 0) > 0 ? 20 : 0;
                    const isPremium = this.user.subscription?.plan !== 'free' ? 20 : 0;
                    return hasProfile + hasPhases + hasTransfers + hasDocuments + isPremium;
                },

                formatDate(dateString) {
                    if (!dateString) return '';
                    const date = new Date(dateString);
                    return date.toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'short', 
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                },

                showToast(message, type = 'success') {
                    Toastify({
                        text: message,
                        duration: 3000,
                        gravity: "top",
                        position: "right",
                        backgroundColor: type === 'success' ? '#10b981' : '#ef4444',
                    }).showToast();
                },

                async resetPassword() {
                    const { value: resetMethod } = await Swal.fire({
                        title: 'Reset User Password',
                        html: `
                            <div class="text-left space-y-4">
                                <p class="text-sm text-gray-600 mb-4">Choose how to reset the password:</p>
                                <div class="space-y-2">
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="resetMethod" value="link" checked class="text-blue-600">
                                        <span class="text-sm">Send reset link to user's email</span>
                                    </label>
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="resetMethod" value="manual" class="text-blue-600">
                                        <span class="text-sm">Set new password manually</span>
                                    </label>
                                </div>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Continue',
                        confirmButtonColor: '#2563eb',
                        preConfirm: () => {
                            return document.querySelector('input[name="resetMethod"]:checked').value;
                        }
                    });

                    if (resetMethod === 'link') {
                        // Send reset link
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-password-reset.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: this.userId })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to send reset link');
                            }
                            this.showToast('Password reset link sent successfully');
                        } catch (error) {
                            this.showToast('Failed to send reset link: ' + error.message, 'error');
                        }
                    } else if (resetMethod === 'manual') {
                        // Set password manually
                        const { value: passwordData } = await Swal.fire({
                            title: 'Set New Password',
                            html: `
                                <div class="text-left space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                                        <input type="password" id="new-password" class="swal-input w-full" placeholder="Enter new password" minlength="8">
                                        <div id="password-strength" class="mt-2 text-xs"></div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                                        <input type="password" id="confirm-password" class="swal-input w-full" placeholder="Confirm password">
                                    </div>
                                    <p class="text-xs text-gray-500">Password must be at least 8 characters long</p>
                                </div>
                            `,
                            focusConfirm: false,
                            showCancelButton: true,
                            confirmButtonText: 'Set Password',
                            confirmButtonColor: '#2563eb',
                            didOpen: () => {
                                const passwordInput = document.getElementById('new-password');
                                const strengthDiv = document.getElementById('password-strength');
                                
                                passwordInput.addEventListener('input', (e) => {
                                    const password = e.target.value;
                                    let strength = 'Weak';
                                    let color = 'text-red-600';
                                    
                                    if (password.length >= 8) {
                                        strength = 'Medium';
                                        color = 'text-yellow-600';
                                    }
                                    if (password.length >= 12 && /[A-Z]/.test(password) && /[0-9]/.test(password)) {
                                        strength = 'Strong';
                                        color = 'text-green-600';
                                    }
                                    
                                    strengthDiv.innerHTML = `<span class="${color}">Strength: ${strength}</span>`;
                                });
                            },
                            preConfirm: () => {
                                const newPassword = document.getElementById('new-password').value;
                                const confirmPassword = document.getElementById('confirm-password').value;
                                
                                if (!newPassword || newPassword.length < 8) {
                                    Swal.showValidationMessage('Password must be at least 8 characters');
                                    return false;
                                }
                                
                                if (newPassword !== confirmPassword) {
                                    Swal.showValidationMessage('Passwords do not match');
                                    return false;
                                }
                                
                                return { password: newPassword };
                            }
                        });

                        if (passwordData) {
                            try {
                                const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-password-set.php`, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ 
                                        user_id: this.userId,
                                        new_password: passwordData.password
                                    })
                                });
                                const data = await response.json();
                                
                                if (!response.ok || !data.success) {
                                    throw new Error(data.message || 'Failed to update password');
                                }
                                this.showToast('Password updated successfully');
                            } catch (error) {
                                this.showToast('Failed to update password: ' + error.message, 'error');
                            }
                        }
                    }
                },

                async changeStatus() {
                    const { value: status } = await Swal.fire({
                        title: 'Change User Status',
                        input: 'select',
                        inputOptions: {
                            'active': 'Active',
                            'pending': 'Pending',
                            'banned': 'Banned'
                        },
                        inputValue: this.user?.status || 'active',
                        showCancelButton: true,
                        confirmButtonText: 'Update Status',
                        confirmButtonColor: '#2563eb'
                    });

                    if (status) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-status.php`, {
                                method: 'PATCH',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: this.userId, status })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to update status');
                            }
                            this.user.status = status;
                            this.showToast('Status updated successfully');
                        } catch (error) {
                            this.showToast('Failed to update status: ' + error.message, 'error');
                        }
                    }
                },

                async deleteUser() {
                    const result = await Swal.fire({
                        title: 'Delete User?',
                        html: `
                            <p class="text-gray-700 mb-4">This will permanently delete <strong>${this.user?.name || 'this user'}</strong> and all related data including:</p>
                            <ul class="text-left text-sm text-gray-600 mb-4">
                                <li>• Transfer requests</li>
                                <li>• Documents and files</li>
                                <li>• Phase assignments</li>
                                <li>• Payment history</li>
                                <li>• Admin notes and todos</li>
                            </ul>
                            <p class="text-red-600 font-semibold">This action cannot be undone!</p>
                            <textarea id="delete-reason" class="mt-4 w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Reason for deletion (required)" rows="3"></textarea>
                        `,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes, Delete User',
                        cancelButtonText: 'Cancel',
                        preConfirm: () => {
                            const reason = document.getElementById('delete-reason').value;
                            if (!reason || reason.trim() === '') {
                                Swal.showValidationMessage('Please provide a reason for deletion');
                                return false;
                            }
                            return reason;
                        }
                    });
                    
                    if (!result.isConfirmed) {
                        return;
                    }
                    
                    try {
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-delete.php`, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                user_id: this.userId,
                                reason: result.value
                            })
                        });
                        
                        const data = await response.json();
                        
                        if (!response.ok || !data.success) {
                            throw new Error(data.message || 'Failed to delete user');
                        }
                        
                        await Swal.fire('Deleted!', 'User has been permanently deleted.', 'success');
                        window.location.href = '<?= BASE_PATH ?>/admin/users.php';
                        
                    } catch (error) {
                        console.error('[v0] Delete user error:', error);
                        this.showToast('Failed to delete user: ' + error.message, 'error');
                    }
                },

                async editProfile() {
                    const { value: formData } = await Swal.fire({
                        title: 'Edit User Profile',
                        html: `
                            <div class="text-left space-y-4">
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                                        <input id="edit-name" class="swal-input w-full" value="${this.user.name || ''}" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                                        <input id="edit-email" type="email" class="swal-input w-full" value="${this.user.email || ''}" />
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                                        <input id="edit-phone" class="swal-input w-full" value="${this.user.phone || ''}" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                                        <select id="edit-gender" class="swal-input w-full">
                                            <option value="male" ${this.user.gender === 'male' ? 'selected' : ''}>Male</option>
                                            <option value="female" ${this.user.gender === 'female' ? 'selected' : ''}>Female</option>
                                            <option value="other" ${this.user.gender === 'other' ? 'selected' : ''}>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">ID Number</label>
                                        <input id="edit-id-number" class="swal-input w-full" value="${this.user.id_number || ''}" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Employer Code</label>
                                        <input id="edit-employer-code" class="swal-input w-full" value="${this.user.employer_code || ''}" />
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Bio</label>
                                    <textarea id="edit-bio" class="swal-input w-full" rows="3">${this.user.bio || ''}</textarea>
                                </div>
                            </div>
                        `,
                        width: '600px',
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Save Changes',
                        confirmButtonColor: '#2563eb',
                        preConfirm: () => {
                            const name = document.getElementById('edit-name').value;
                            const email = document.getElementById('edit-email').value;
                            
                            if (!name || !email) {
                                Swal.showValidationMessage('Name and email are required');
                                return false;
                            }
                            
                            return {
                                name: name,
                                email: email,
                                phone: document.getElementById('edit-phone').value,
                                gender: document.getElementById('edit-gender').value,
                                id_number: document.getElementById('edit-id-number').value,
                                employer_code: document.getElementById('edit-employer-code').value,
                                bio: document.getElementById('edit-bio').value
                            };
                        }
                    });

                    if (formData) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-profile-edit.php`, {
                                method: 'PATCH',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: this.userId, ...formData })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to update profile');
                            }
                            this.showToast('Profile updated successfully');
                            await this.loadUserData();
                        } catch (error) {
                            console.error('[v0] editProfile error:', error);
                            this.showToast('Failed to update profile: ' + error.message, 'error');
                        }
                    }
                },

                async editNotes() {
                    const currentNotes = this.user?.admin_notes || '';
                    
                    const { value: notes } = await Swal.fire({
                        title: 'Edit Admin Notes',
                        html: `
                            <div class="text-left">
                                <div class="mb-3">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Admin Notes
                                        <span class="text-xs text-gray-500 ml-2">(Private - only visible to admins)</span>
                                    </label>
                                    <textarea id="admin-notes-textarea" class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                              rows="8" placeholder="Add notes about this user...
                                              
    Examples:
    • User contacted support on 2024-01-15
    • Premium upgrade requested
    • Pending document verification
    • Payment issue resolved">${currentNotes}</textarea>
                                    <div class="mt-2 flex justify-between items-center text-xs text-gray-500">
                                        <span id="char-count">0 characters</span>
                                        <span>Last updated: ${this.formatDate(this.user?.admin_notes_updated_at) || 'Never'}</span>
                                    </div>
                                </div>
                                
                                <div class="bg-blue-50 border-l-4 border-blue-400 p-3 rounded">
                                    <div class="flex">
                                        <div class="flex-shrink-0">
                                            <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                            </svg>
                                        </div>
                                        <div class="ml-3">
                                            <p class="text-sm text-blue-700">
                                                <strong>Tips:</strong> Use bullet points (•) for better organization. Add dates for time-sensitive information.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `,
                        width: '700px',
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Save Notes',
                        confirmButtonColor: '#2563eb',
                        customClass: {
                            popup: 'admin-notes-modal'
                        },
                        didOpen: () => {
                            const textarea = document.getElementById('admin-notes-textarea');
                            const charCount = document.getElementById('char-count');
                            
                            const updateCount = () => {
                                charCount.textContent = `${textarea.value.length} characters`;
                            };
                            
                            textarea.addEventListener('input', updateCount);
                            updateCount();
                            
                            textarea.focus();
                        },
                        preConfirm: () => {
                            return document.getElementById('admin-notes-textarea').value;
                        }
                    });

                    if (notes !== undefined) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-notes.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ 
                                    user_id: this.userId,
                                    admin_notes: notes
                                })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to update notes');
                            }
                            this.user.admin_notes = notes;
                            this.user.admin_notes_updated_at = new Date().toISOString();
                            this.showToast('Admin notes updated');
                        } catch (error) {
                            this.showToast('Failed to update notes: ' + error.message, 'error');
                        }
                    }
                },

                async openPhaseModal(phase = null, phaseName = null) {
                    console.log('[v0] openPhaseModal called with:', phase, 'phaseName:', phaseName);
                    
                    this.phaseModal = {
                        open: true,
                        mode: phase ? 'edit' : 'create',
                        phase: phaseName || phase?.phase_name || '',
                        phase_id: phase?.id || null,
                        phase_key: phase?.phase_key || null,
                        selectedGrades: phase ? (phase.grades || []).map(g => String(g)) : [],
                        selectedSubjects: phase ? (phase.subjects || []).map(s => {
                            const subjectId = s.id || s.subject_id || s;
                            return parseInt(subjectId);
                        }).filter(id => !isNaN(id)) : [],
                        isPrimary: phase ? phase.is_primary : false,
                        loading: true,
                        error: null
                    };
                    
                    console.log('[v0] Selected grades:', this.phaseModal.selectedGrades);
                    console.log('[v0] Selected subjects:', this.phaseModal.selectedSubjects);

                    try {
                        const phaseIdentifier = phaseName || (phase ? phase.phase_name : 'Junior Primary');
                        console.log('[v0] Fetching phase config for:', phaseIdentifier);
                        
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/phase-subjects.php?phase=${encodeURIComponent(phaseIdentifier)}`);
                        
                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                        }
                        
                        const data = await response.json();
                        console.log('[v0] Phase API response:', data);
                        
                        if (!data.success) {
                            throw new Error(data.message || 'Failed to load phase data');
                        }
                        
                        const phaseData = data.data || data;
                        const subjects = phaseData.subjects || [];
                        const grades = phaseData.grades || [];
                        
                        console.log('[v0] Parsed subjects:', subjects.length, 'grades:', grades.length);
                        
                        this.phaseConfig = {
                            subjects: subjects,
                            grades: grades
                        };
                        
                        this.phaseModal.loading = false;
                        
                        // After loading config, open the actual SweetAlert modal
                        this.showPhaseConfigSwal();
                        
                    } catch (error) {
                        console.error('[v0] Error loading phase configuration:', error);
                        this.phaseModal.error = `Failed to load phase configuration: ${error.message}`;
                        this.phaseModal.loading = false;
                        
                        this.phaseConfig = {
                            subjects: [],
                            grades: []
                        };
                        this.showToast(`Error: ${error.message}`, 'error');
                    }
                },

                async showPhaseConfigSwal() {
                    const isEdit = this.phaseModal.mode === 'edit';
                    
                    const gradeCheckboxes = this.phaseConfig.grades.length > 0 ? this.phaseConfig.grades.map(g => {
                        const gradeStr = String(g);
                        const gradeInt = parseInt(g);
                        const isChecked = this.phaseModal.selectedGrades.includes(gradeStr) || 
                                         this.phaseModal.selectedGrades.includes(gradeInt) ||
                                         this.phaseModal.selectedGrades.includes(g);
                        console.log(`[v0] Grade ${g} checked: ${isChecked}`, {
                            selectedGrades: this.phaseModal.selectedGrades,
                            checkingAgainst: [gradeStr, gradeInt, g]
                        });
                        return `
                        <label class="flex items-center space-x-2 p-2 hover:bg-gray-50 rounded cursor-pointer">
                            <input type="checkbox" name="grades" value="${g}" ${isChecked ? 'checked' : ''} 
                                   class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500">
                            <span class="text-sm">Grade ${g}</span>
                        </label>
                    `;
                    }).join('') : '<p class="text-sm text-gray-500 p-2">No grades available for this phase</p>';
                    
                    const subjectCheckboxes = this.phaseConfig.subjects.length > 0 ? this.phaseConfig.subjects.map(s => {
                        const subjectId = parseInt(s.id);
                        const isChecked = this.phaseModal.selectedSubjects.includes(subjectId) || 
                                         this.phaseModal.selectedSubjects.includes(String(subjectId)) ||
                                         this.phaseModal.selectedSubjects.some(id => parseInt(id) === subjectId);
                        console.log(`[v0] Subject ${s.name} (ID: ${subjectId}) checked: ${isChecked}`, {
                            selectedSubjects: this.phaseModal.selectedSubjects
                        });
                        return `
                        <label class="flex items-center space-x-2 p-2 hover:bg-gray-50 rounded cursor-pointer">
                            <input type="checkbox" name="subjects" value="${s.id}" ${isChecked ? 'checked' : ''} 
                                   class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500">
                            <span class="text-sm">${s.name}</span>
                        </label>
                    `;
                    }).join('') : '<p class="text-sm text-gray-500 p-2">No subjects available for this phase</p>';

                    const { value: formData } = await Swal.fire({
                        title: `${isEdit ? 'Edit' : 'Add'} Phase Configuration`,
                        html: `
                            <div class="text-left space-y-6 max-h-96 overflow-y-auto">
                                <div class="flex items-center justify-between">
                                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                                        <span class="mr-2">🏫</span> Phase Name
                                    </label>
                                    <input type="text" id="phase-name-input" class="swal-input flex-1 ml-4" value="${this.phaseModal.phase}" ${isEdit ? 'readonly disabled' : ''} />
                                </div>

                                <!-- Grades Section -->
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center">
                                        <span class="mr-2">📊</span> Select Grades
                                    </h3>
                                    <div class="grid grid-cols-2 gap-2 bg-gray-50 p-3 rounded-lg">
                                        ${gradeCheckboxes}
                                    </div>
                                </div>
                                
                                <!-- Subjects Section -->
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center">
                                        <span class="mr-2">📖</span> Select Subjects
                                    </h3>
                                    <div class="grid grid-cols-1 gap-1 bg-gray-50 p-3 rounded-lg max-h-48 overflow-y-auto">
                                        ${subjectCheckboxes}
                                    </div>
                                </div>
                                
                                <!-- Primary Phase Toggle -->
                                <div class="bg-blue-50 p-3 rounded-lg">
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="checkbox" id="is-primary" ${this.phaseModal.isPrimary ? 'checked' : ''}
                                               class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500">
                                        <span class="text-sm font-medium text-blue-900">Set as Primary Teaching Phase</span>
                                    </label>
                                </div>
                            </div>
                        `,
                        width: '600px',
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: isEdit ? 'Update Phase' : 'Add Phase',
                        confirmButtonColor: '#2563eb',
                        customClass: {
                            popup: 'phase-config-modal'
                        },
                        preConfirm: () => {
                            const phaseNameInput = document.getElementById('phase-name-input');
                            const phaseNameToSave = phaseNameInput ? phaseNameInput.value : this.phaseModal.phase;

                            const selectedGrades = Array.from(document.querySelectorAll('input[name="grades"]:checked'))
                                .map(cb => parseInt(cb.value));
                            const selectedSubjects = Array.from(document.querySelectorAll('input[name="subjects"]:checked'))
                                .map(cb => parseInt(cb.value));
                            const isPrimary = document.getElementById('is-primary').checked;
                            
                            if (!phaseNameToSave) {
                                Swal.showValidationMessage('Phase name is required');
                                return false;
                            }
                            if (this.phaseConfig.grades.length > 0 && selectedGrades.length === 0) {
                                Swal.showValidationMessage('Please select at least one grade');
                                return false;
                            }
                            
                            if (this.phaseConfig.subjects.length > 0 && selectedSubjects.length === 0) {
                                Swal.showValidationMessage('Please select at least one subject');
                                return false;
                            }
                            
                            return {
                                phase_name: phaseNameToSave,
                                grades: selectedGrades,
                                subjects: selectedSubjects,
                                subject_ids: selectedSubjects,
                                is_primary: isPrimary
                            };
                        }
                    });

                    if (!formData) {
                        // Modal was cancelled
                        this.phaseModal.open = false;
                        return;
                    }
                    
                    // Call the new savePhase method
                    await this.savePhase(formData, isEdit);
                },

                async editPhase(phase) {
                    // Initiate loading phase data before showing modal
                    await this.openPhaseModal(phase);
                },

                async deletePhase(phaseId) {
                    const result = await Swal.fire({
                        title: 'Remove Phase?',
                        text: 'This will remove the teaching phase configuration',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Remove',
                        confirmButtonColor: '#ef4444'
                    });
                    
                    if (result.isConfirmed) {
                        try {
                            console.log('[v0] Deleting phase:', phaseId);
                            
                            if (!phaseId) {
                                throw new Error('Phase key is required');
                            }
                            
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/phases.php`, {
                                method: 'DELETE',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ 
                                    user_id: this.userId, 
                                    phase_key: phaseId
                                })
                            });
                            
                            console.log('[v0] Delete phase response status:', response.status);
                            
                            const data = await response.json();
                            console.log('[v0] Delete phase response data:', data);
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to remove phase');
                            }
                            
                            this.user.phases = this.user.phases.filter(p => p.phase_key !== phaseId);
                            
                            this.showToast('Phase removed successfully');
                        } catch (error) {
                            console.error('[v0] Delete phase error:', error);
                            this.showToast('Failed to remove phase: ' + error.message, 'error');
                        }
                    }
                },

                // Transfer modal functions
                async editTransfer(transfer) {
                    console.log('[v0] Editing transfer:', transfer);
                    
                    // Load locations if not already loaded
                    await Promise.all([
                        this.locationData.regions.length === 0 ? this.loadLocations('regions') : Promise.resolve(),
                        this.locationData.circuits.length === 0 ? this.loadLocations('circuits') : Promise.resolve(),
                        this.locationData.schools.length === 0 ? this.loadLocations('schools') : Promise.resolve()
                    ]);

                    // Fetch full transfer details with all destinations
                    try {
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/transfers.php?transfer_id=${transfer.id}`);
                        const result = await response.json();
                        
                        if (result.success && result.data) {
                            // Populate with complete transfer data including location names
                            this.selectedTransfer = {
                                id: result.data.id,
                                status: result.data.status,
                                current_school_name: result.data.current_school_name || transfer.current_school,
                                current_circuit_name: result.data.current_circuit_name || transfer.current_circuit,
                                current_region_name: result.data.current_region_name || transfer.current_region,
                                current_region_id: result.data.current_region_id || null,
                                current_circuit_id: result.data.current_circuit_id || null,
                                current_school_id: result.data.current_school_id || null,
                                desired_school_name: result.data.desired_school_name || transfer.desired_school,
                                desired_circuit_name: result.data.desired_circuit_name || transfer.desired_circuit,
                                desired_region_name: result.data.desired_region_name || transfer.desired_region,
                                desired_region_id: result.data.desired_region_id || null,
                                desired_circuit_id: result.data.desired_circuit_id || null,
                                desired_school_id: result.data.desired_school_id || null,
                                subjects: Array.isArray(result.data.subjects) ? result.data.subjects.join(', ') : (result.data.subjects || ''),
                                grades: Array.isArray(result.data.grades) ? result.data.grades.join(',') : (result.data.grades || ''),
                                transfer_type: result.data.transfer_type || 'either',
                                urgency: result.data.urgency || 'normal',
                                reason: result.data.reason || '',
                                notes: result.data.admin_notes || '',
                                allow_any_circuit: result.data.allow_any_circuit || false // Ensure this is handled
                            };
                            
                            // Set text values for display based on IDs if they exist
                            const currentRegion = this.locationData.regions.find(r => r.id == this.selectedTransfer.current_region_id);
                            if (currentRegion) this.selectedTransfer.current_region = currentRegion.name; else this.selectedTransfer.current_region = this.selectedTransfer.current_region_name;
                            
                            const currentCircuit = this.locationData.circuits.find(c => c.id == this.selectedTransfer.current_circuit_id);
                            if (currentCircuit) this.selectedTransfer.current_circuit = currentCircuit.name; else this.selectedTransfer.current_circuit = this.selectedTransfer.current_circuit_name;
                            
                            const currentSchool = this.locationData.schools.find(s => s.id == this.selectedTransfer.current_school_id);
                            if (currentSchool) this.selectedTransfer.current_school = currentSchool.name; else this.selectedTransfer.current_school = this.selectedTransfer.current_school_name;

                            const desiredRegion = this.locationData.regions.find(r => r.id == this.selectedTransfer.desired_region_id);
                            if (desiredRegion) this.selectedTransfer.desired_region = desiredRegion.name; else this.selectedTransfer.desired_region = this.selectedTransfer.desired_region_name;
                            
                            const desiredCircuit = this.locationData.circuits.find(c => c.id == this.selectedTransfer.desired_circuit_id);
                            if (desiredCircuit) this.selectedTransfer.desired_circuit = desiredCircuit.name; else this.selectedTransfer.desired_circuit = this.selectedTransfer.desired_circuit_name;
                            
                            const desiredSchool = this.locationData.schools.find(s => s.id == this.selectedTransfer.desired_school_id);
                            if (desiredSchool) this.selectedTransfer.desired_school = desiredSchool.name; else this.selectedTransfer.desired_school = this.selectedTransfer.desired_school_name;


                        } else {
                            // Fallback to basic transfer data
                            this.selectedTransfer = { 
                                ...transfer,
                                subjects: Array.isArray(transfer.subjects) ? transfer.subjects.join(', ') : (transfer.subjects || ''),
                                grades: Array.isArray(transfer.grades) ? transfer.grades.join(',') : (transfer.grades || ''),
                                current_region_id: null, current_circuit_id: null, current_school_id: null,
                                desired_region_id: null, desired_circuit_id: null, desired_school_id: null,
                                allow_any_circuit: false, // Default to false
                                current_region_name: transfer.current_region, // Keep text for fallback display
                                current_circuit_name: transfer.current_circuit,
                                current_school_name: transfer.current_school,
                                desired_region_name: transfer.desired_region,
                                desired_circuit_name: transfer.desired_circuit,
                                desired_school_name: transfer.desired_school,
                                notes: transfer.admin_notes || ''
                            };
                        }
                    } catch (error) {
                        console.error('[v0] Error fetching transfer details:', error);
                        // Fallback to basic transfer data
                        this.selectedTransfer = { 
                            ...transfer,
                            subjects: Array.isArray(transfer.subjects) ? transfer.subjects.join(', ') : (transfer.subjects || ''),
                            grades: Array.isArray(transfer.grades) ? transfer.grades.join(',') : (transfer.grades || ''),
                            current_region_id: null, current_circuit_id: null, current_school_id: null,
                            desired_region_id: null, desired_circuit_id: null, desired_school_id: null,
                            allow_any_circuit: false, // Default to false
                            current_region_name: transfer.current_region, // Keep text for fallback display
                            current_circuit_name: transfer.current_circuit,
                            current_school_name: transfer.current_school,
                            desired_region_name: transfer.desired_region,
                            desired_circuit_name: transfer.desired_circuit,
                            desired_school_name: transfer.desired_school,
                            notes: transfer.admin_notes || ''
                        };
                    }
                    
                    this.transferModalMode = 'edit';
                    this.showTransferModal = true;
                },

                async deactivateTransfer(transferId) {
                    const { value: reason } = await Swal.fire({
                        title: 'Deactivate Transfer?',
                        input: 'textarea',
                        inputLabel: 'Reason for deactivation',
                        inputPlaceholder: 'Enter reason...',
                        showCancelButton: true,
                        confirmButtonText: 'Deactivate',
                        confirmButtonColor: '#dc2626'
                    });

                    if (reason) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/transfers.php`, {
                                method: 'DELETE',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    transfer_id: transferId,
                                    reason: reason
                                })
                            });

                            const result = await response.json();
                            if (!response.ok || !result.success) {
                                throw new Error(result.message || 'Failed to deactivate transfer');
                            }
                            this.showToast('Transfer deactivated successfully', 'success');
                            await this.loadUserData();
                        } catch (error) {
                            this.showToast('Failed to deactivate transfer: ' + error.message, 'error');
                        }
                    }
                },

                async saveTransfer() {
                    if (!this.selectedTransfer) return;
                    
                    try {
                        const method = this.transferModalMode === 'edit' ? 'PUT' : 'POST';
                        const body = this.transferModalMode === 'edit' 
                            ? {
                                transfer_id: this.selectedTransfer.id,
                                status: this.selectedTransfer.status,
                                notes: this.selectedTransfer.notes,
                                subjects: this.selectedTransfer.subjects,
                                grades: this.selectedTransfer.grades,
                                current_school_id: this.selectedTransfer.current_school_id,
                                current_circuit_id: this.selectedTransfer.current_circuit_id,
                                current_region_id: this.selectedTransfer.current_region_id,
                                desired_school_id: this.selectedTransfer.desired_school_id,
                                desired_circuit_id: this.selectedTransfer.desired_circuit_id,
                                desired_region_id: this.selectedTransfer.desired_region_id,
                                transfer_type: this.selectedTransfer.transfer_type,
                                urgency: this.selectedTransfer.urgency,
                                reason: this.selectedTransfer.reason,
                                allow_any_circuit: this.selectedTransfer.allow_any_circuit
                            }
                            : {
                                user_id: this.userId,
                                current_school_id: this.selectedTransfer.current_school_id,
                                current_circuit_id: this.selectedTransfer.current_circuit_id,
                                current_region_id: this.selectedTransfer.current_region_id,
                                desired_school_id: this.selectedTransfer.desired_school_id,
                                desired_circuit_id: this.selectedTransfer.desired_circuit_id,
                                desired_region_id: this.selectedTransfer.desired_region_id,
                                subjects: this.selectedTransfer.subjects,
                                grades: this.selectedTransfer.grades,
                                transfer_type: this.selectedTransfer.transfer_type,
                                urgency: this.selectedTransfer.urgency,
                                reason: this.selectedTransfer.reason,
                                notes: this.selectedTransfer.notes,
                                allow_any_circuit: this.selectedTransfer.allow_any_circuit
                            };
                        
                        console.log('[v0] Saving transfer with:', body);
                        
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/transfers.php`, {
                            method,
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(body)
                        });
                        
                        const result = await response.json();
                        console.log('[v0] Save response:', result);
                        
                        if (result.success) {
                            this.showToast(
                                this.transferModalMode === 'edit' 
                                    ? 'Transfer updated successfully' 
                                    : 'Transfer created successfully',
                                'success'
                            );
                            this.showTransferModal = false;
                            await this.loadUserData();
                        } else {
                            this.showToast(result.message || 'Failed to save transfer', 'error');
                        }
                    } catch (error) {
                        console.error('[v0] Save transfer error:', error);
                        this.showToast('Error saving transfer request', 'error');
                    }
                },

                async createTransfer() {
                    console.log('[v0] Creating new transfer, loading locations...');
                    
                    // Load locations in parallel
                    await Promise.all([
                        this.locationData.regions.length === 0 ? this.loadLocations('regions') : Promise.resolve(),
                        this.locationData.circuits.length === 0 ? this.loadLocations('circuits') : Promise.resolve(),
                        this.locationData.schools.length === 0 ? this.loadLocations('schools') : Promise.resolve()
                    ]);
                    
                    // Auto-fill current location from user profile
                    this.selectedTransfer = {
                        status: 'active',
                        current_school_name: this.user?.profile?.current_school_name || '',
                        current_circuit_name: this.user?.profile?.current_circuit_name || '',
                        current_region_name: this.user?.profile?.current_region_name || '',
                        current_region_id: this.user?.profile?.current_region_id || null,
                        current_circuit_id: this.user?.profile?.current_circuit_id || null,
                        current_school_id: this.user?.profile?.current_school_id || null,
                        desired_school_name: '',
                        desired_circuit_name: '',
                        desired_region_name: '',
                        desired_region_id: null,
                        desired_circuit_id: null,
                        desired_school_id: null,
                        subjects: Array.isArray(this.user?.profile?.subjects) ? this.user.profile.subjects.join(', ') : (this.user?.profile?.subjects || ''),
                        grades: Array.isArray(this.user?.profile?.grades) ? this.user.profile.grades.join(',') : (this.user?.profile?.grades || ''),
                        transfer_type: 'either',
                        urgency: 'normal',
                        reason: '',
                        notes: '',
                        allow_any_circuit: false // Default to false
                    };
                    
                    // Set text values for display based on IDs if they exist
                    const currentRegion = this.locationData.regions.find(r => r.id == this.selectedTransfer.current_region_id);
                    if (currentRegion) this.selectedTransfer.current_region = currentRegion.name;
                    
                    const currentCircuit = this.locationData.circuits.find(c => c.id == this.selectedTransfer.current_circuit_id);
                    if (currentCircuit) this.selectedTransfer.current_circuit = currentCircuit.name;
                    
                    const currentSchool = this.locationData.schools.find(s => s.id == this.selectedTransfer.current_school_id);
                    if (currentSchool) this.selectedTransfer.current_school = currentSchool.name;
                    
                    this.transferModalMode = 'create';
                    this.showTransferModal = true;
                },

                async loadLocations(type = null) {
                    const loadRegion = type === null || type === 'regions';
                    const loadCircuit = type === null || type === 'circuits';
                    const loadSchool = type === null || type === 'schools';

                    const promises = [];
                    if (loadRegion && this.locationData.regions.length === 0) {
                        promises.push(fetch(`<?= BASE_PATH ?>/api/admin/v2/locations.php?type=regions`).then(res => res.json()).then(data => {
                            if (data.success) this.locationData.regions = data.data; else console.error('[v0] Failed to load regions:', data.message);
                        }));
                    }
                    if (loadCircuit && this.locationData.circuits.length === 0) {
                        promises.push(fetch(`<?= BASE_PATH ?>/api/admin/v2/locations.php?type=circuits`).then(res => res.json()).then(data => {
                            if (data.success) this.locationData.circuits = data.data; else console.error('[v0] Failed to load circuits:', data.message);
                        }));
                    }
                    if (loadSchool && this.locationData.schools.length === 0) {
                        promises.push(fetch(`<?= BASE_PATH ?>/api/admin/v2/locations.php?type=schools`).then(res => res.json()).then(data => {
                            if (data.success) this.locationData.schools = data.data; else console.error('[v0] Failed to load schools:', data.message);
                        }));
                    }
                    await Promise.all(promises);
                },

                getCircuitsForRegion(regionId) {
                    if (!regionId) return []; // Return empty if no region selected
                    return this.locationData.circuits.filter(c => c.region_id == regionId);
                },

                getSchoolsForCircuit(circuitId) {
                    if (!circuitId) return []; // Return empty if no circuit selected
                    return this.locationData.schools.filter(s => s.circuit_id == circuitId);
                },

                // Event handlers for location selections
                onCurrentRegionChange() {
                    this.selectedTransfer.current_circuit_id = null;
                    this.selectedTransfer.current_school_id = null;
                    this.selectedTransfer.current_circuit = '';
                    this.selectedTransfer.current_school = '';
                    const region = this.locationData.regions.find(r => r.id == this.selectedTransfer.current_region_id);
                    this.selectedTransfer.current_region = region ? region.name : '';
                },
                onCurrentCircuitChange() {
                    this.selectedTransfer.current_school_id = null;
                    this.selectedTransfer.current_school = '';
                    const circuit = this.locationData.circuits.find(c => c.id == this.selectedTransfer.current_circuit_id);
                    this.selectedTransfer.current_circuit = circuit ? circuit.name : '';
                },
                onCurrentSchoolChange() {
                    const school = this.locationData.schools.find(s => s.id == this.selectedTransfer.current_school_id);
                    this.selectedTransfer.current_school = school ? school.name : '';
                },

                onDesiredRegionChange() {
                    // Reset circuit and school if custom region is selected or if allow_any_circuit is off
                    const isCustomRegion = this.selectedTransfer.desired_region_id === 'custom';
                    
                    if (isCustomRegion) {
                        this.selectedTransfer.desired_region = ''; // Clear text if custom is selected
                        this.selectedTransfer.desired_circuit_id = null;
                        this.selectedTransfer.desired_circuit = '';
                        this.selectedTransfer.desired_school_id = null;
                        this.selectedTransfer.desired_school = '';
                        this.selectedTransfer.allow_any_circuit = false; // Cannot allow any circuit if region is custom
                    } else {
                        // If a valid region is selected, proceed normally
                        const region = this.locationData.regions.find(r => r.id == this.selectedTransfer.desired_region_id);
                        this.selectedTransfer.desired_region = region ? region.name : '';
                        
                        // If allow_any_circuit is NOT checked, ensure circuit/school are cleared
                        if (!this.selectedTransfer.allow_any_circuit) {
                            this.selectedTransfer.desired_circuit_id = null;
                            this.selectedTransfer.desired_circuit = '';
                            this.selectedTransfer.desired_school_id = null;
                            this.selectedTransfer.desired_school = '';
                        }
                    }
                },

                onDesiredCircuitChange() {
                    const isCustomCircuit = this.selectedTransfer.desired_circuit_id === 'custom';
                    if (isCustomCircuit) {
                        this.selectedTransfer.desired_circuit = ''; // Clear text if custom is selected
                        this.selectedTransfer.desired_school_id = null;
                        this.selectedTransfer.desired_school = '';
                    } else {
                        // If a valid circuit is selected
                        const circuit = this.locationData.circuits.find(c => c.id == this.selectedTransfer.desired_circuit_id);
                        this.selectedTransfer.desired_circuit = circuit ? circuit.name : '';
                        this.selectedTransfer.desired_school_id = null;
                        this.selectedTransfer.desired_school = '';
                    }
                },

                onDesiredSchoolChange() {
                    const isCustomSchool = this.selectedTransfer.desired_school_id === 'custom';
                    if (isCustomSchool) {
                        this.selectedTransfer.desired_school = ''; // Clear text if custom is selected
                    } else {
                        const school = this.locationData.schools.find(s => s.id == this.selectedTransfer.desired_school_id);
                        this.selectedTransfer.desired_school = school ? school.name : '';
                    }
                },

                onAllowAnyCircuitChange() {
                    if (this.selectedTransfer.allow_any_circuit) {
                        // If checked, clear specific circuit and school selection
                        this.selectedTransfer.desired_circuit_id = null;
                        this.selectedTransfer.desired_circuit = '';
                        this.selectedTransfer.desired_school_id = null;
                        this.selectedTransfer.desired_school = '';
                    } else {
                        // If unchecked, re-enable circuit selection, potentially based on region
                        // The actual selection logic is handled by the dropdown itself.
                        // We just ensure fields are not disabled.
                    }
                },


                verifyDocument(documentId) {
                    const result = Swal.fire({
                        title: 'Verify Document',
                        input: 'textarea',
                        inputLabel: 'Verification Notes (optional)',
                        inputPlaceholder: 'Enter any notes...',
                        showCancelButton: true,
                        confirmButtonText: 'Verify',
                        confirmButtonColor: '#10b981',
                        preConfirm: (notes) => {
                            return notes; // Return the notes provided by the user
                        }
                    });
                    
                    result.then(async (res) => {
                        if (res.isConfirmed) {
                            try {
                                const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/documents.php`, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({
                                        action: 'verify',
                                        document_id: documentId,
                                        notes: res.value
                                    })
                                });

                                const data = await response.json();
                                if (!response.ok || !data.success) {
                                    throw new Error(data.message || 'Failed to verify document');
                                }
                                this.showToast('Document verified successfully', 'success');
                                await this.loadUserData();
                            } catch (error) {
                                this.showToast('Failed to verify document: ' + error.message, 'error');
                            }
                        }
                    });
                },

                async rejectDocument(documentId) {
                    const { value: reason } = await Swal.fire({
                        title: 'Reject Document',
                        input: 'textarea',
                        inputLabel: 'Reason for rejection',
                        inputPlaceholder: 'Enter reason...',
                        showCancelButton: true,
                        confirmButtonText: 'Reject',
                        confirmButtonColor: '#dc2626',
                        inputValidator: (value) => {
                            if (!value) {
                                Swal.showValidationMessage('Please provide a reason for rejection')
                            }
                        }
                    });

                    if (reason) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/documents.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    action: 'reject',
                                    document_id: documentId,
                                    reason: reason
                                })
                            });

                            const result = await response.json();
                            if (!response.ok || !result.success) {
                                throw new Error(result.message || 'Failed to reject document');
                            }
                            this.showToast('Document rejected', 'success');
                            await this.loadUserData();
                        } catch (error) {
                            this.showToast('Failed to reject document: ' + error.message, 'error');
                        }
                    }
                },

                async changePlan() {
                    try {
                        console.log('[v0] Loading subscription plans...');
                        
                        const plansResponse = await fetch(`<?= BASE_PATH ?>/api/admin/v2/subscription.php`);
                        
                        if (!plansResponse.ok) {
                            throw new Error(`HTTP ${plansResponse.status}: Failed to fetch plans`);
                        }
                        
                        const plansData = await plansResponse.json();
                        
                        console.log('[v0] Plans API response:', plansData);
                        
                        if (!plansData.success) {
                            throw new Error(plansData.message || 'Failed to load plans');
                        }
                        
                        let plans = [];
                        
                        if (plansData.data && Array.isArray(plansData.data.plans)) {
                            plans = plansData.data.plans;
                        } else if (plansData.data && Array.isArray(plansData.data)) {
                            plans = plansData.data;
                        } else if (Array.isArray(plansData.plans)) {
                            plans = plansData.plans;
                        } else {
                            console.warn('[v0] Unexpected plans response structure:', plansData);
                        }
                        
                        if (plans.length === 0) {
                            throw new Error('No subscription plans available. Please configure plans first.');
                        }
                        
                        console.log('[v0] Found plans:', plans.length);
                        
                        const currentPlan = this.user?.subscription?.plan || 'free';
                        
                        // Build plan options HTML
                        const planOptions = plans.map(p => 
                            `<option value="${p.name || p.id}" ${(p.name === currentPlan || p.id === currentPlan) ? 'selected' : ''}>
                                ${p.display_name || (p.name || p.id).toUpperCase()} - N$${p.price || 0}
                            </option>`
                        ).join('');

                        const result = await Swal.fire({
                            title: 'Change Subscription Plan',
                            html: `
                                <div class="text-left space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Plan</label>
                                        <div class="px-4 py-2 bg-gray-100 rounded-lg text-gray-900 font-semibold">
                                            ${currentPlan.toUpperCase()}
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <label for="new-plan" class="block text-sm font-medium text-gray-700 mb-2">New Plan</label>
                                        <select id="new-plan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            ${planOptions}
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="plan-reason" class="block text-sm font-medium text-gray-700 mb-2">Reason for Change</label>
                                        <textarea id="plan-reason" class="w-full px-3 py-2 border border-gray-300 rounded-lg" rows="3" placeholder="e.g., Admin upgrade, Promotion, Support request"></textarea>
                                    </div>
                                    
                                    <div>
                                        <label class="flex items-center gap-2">
                                            <input type="checkbox" id="verify-user" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                            <span class="text-sm text-gray-700">Also verify user email</span>
                                        </label>
                                    </div>
                                </div>
                            `,
                            showCancelButton: true,
                            confirmButtonText: 'Change Plan',
                            cancelButtonText: 'Cancel',
                            preConfirm: () => {
                                const newPlan = document.getElementById('new-plan').value;
                                const reason = document.getElementById('plan-reason').value || 'Admin upgrade';
                                const verify = document.getElementById('verify-user').checked;
                                
                                if (newPlan === currentPlan) {
                                    Swal.showValidationMessage('Please select a different plan');
                                    return false;
                                }
                                
                                return { plan: newPlan, reason, verify };
                            }
                        });
                        
                        if (!result.isConfirmed) {
                            return;
                        }
                        
                        console.log('[v0] Changing plan to:', result.value.plan);
                        
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/subscription.php?user_id=${this.userId}`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                user_id: this.userId,
                                plan: result.value.plan,
                                reason: result.value.reason
                            })
                        });
                        
                        const data = await response.json();
                        
                        if (!response.ok || !data.success) {
                            throw new Error(data.message || 'Failed to change plan');
                        }
                        
                        // Verify user if requested
                        if (result.value.verify) {
                            await fetch(`<?= BASE_PATH ?>/api/admin/v2/user.php`, {
                                method: 'PATCH',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    user_id: this.userId,
                                    action: 'verify',
                                    is_verified: 1
                                })
                            });
                        }
                        
                        this.showToast('Plan changed successfully', 'success');
                        await this.loadUserData();
                        
                    } catch (error) {
                        console.error('[v0] Change plan error:', error);
                        this.showToast('Failed to update plan: ' + error.message, 'error');
                    }
                },

                async approvePayment(paymentId) {
                    const result = await Swal.fire({
                        title: 'Approve Payment?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Approve',
                        confirmButtonColor: '#10b981'
                    });

                    if (result.isConfirmed) {
                        // Placeholder for actual API call
                        this.showToast('Payment approval not implemented', 'error');
                    }
                },

                async rejectPayment(paymentId) {
                    const { value: reason } = await Swal.fire({
                        title: 'Reject Payment',
                        input: 'textarea',
                        inputPlaceholder: 'Reason for rejection',
                        showCancelButton: true,
                        confirmButtonText: 'Reject',
                        confirmButtonColor: '#dc2626'
                    });

                    if (reason) {
                         // Placeholder for actual API call
                        this.showToast('Payment rejection not implemented', 'error');
                    }
                },

                // Added match calculator methods
                async openMatchCalculator() {
                    this.showMatchCalculator = true;
                    await this.loadMatches();
                },
                
                async loadMatches() {
                    this.matchCalculator.loading = true;
                    this.matchCalculator.error = null;

                    // Create abort controller for timeout
                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 15000); // 15 second timeout

                    try {
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-matches.php?user_id=${this.userId}`, {
                          signal: controller.signal
                        });
                        clearTimeout(timeoutId);

                        if (!response.ok) {
                          throw new Error(`Server error: ${response.status}`);
                        }

                        const data = await response.json();

                        if (data.success) {
                          this.matchCalculator.matches = data?.data?.matches ?? [];
                          this.matchCalculator.stats = data?.data?.stats ?? {};
                          this.matchCalculator.error = null;
                        } else {
                          this.matchCalculator.error = data.message || 'Failed to load matches';
                          this.showToast('Failed to load matches: ' + data.message, 'error');
                        }
                    } catch (error) {
                        clearTimeout(timeoutId);
                        console.error('[v0] Load matches error:', error);

                        if (error.name === 'AbortError') {
                          this.matchCalculator.error = 'Request timed out. The server may be busy. Try recalculating matches.';
                          this.showToast('Match loading timed out. Try clicking "Recalculate" for fresh results.', 'error');
                        } else {
                          this.matchCalculator.error = 'Connection error. Please check your network and try again.';
                          this.showToast('Failed to load matches: ' + error.message, 'error');
                        }
                    } finally {
                        this.matchCalculator.loading = false;
                    }
                },
                
                async recalculateMatches() {
                    this.matchCalculator.loading = true;
                    this.matchCalculator.error = null;

                    // Create abort controller with longer timeout for recalculation
                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 30000); // 30 second timeout for recalc

                    try {
                        this.showToast('Recalculating matches... This may take a moment.', 'info');

                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-matches.php?user_id=${this.userId}&recalculate=true`, {
                          signal: controller.signal
                        });
                        clearTimeout(timeoutId);

                        if (!response.ok) {
                          throw new Error(`Server error: ${response.status}`);
                        }

                        const data = await response.json();

                        if (data.success) {
                          this.matchCalculator.matches = data?.data?.matches ?? [];
                          this.matchCalculator.stats = data?.data?.stats ?? {};
                          this.matchCalculator.error = null;
                          this.showToast(`Matches recalculated! Found ${data?.data?.matches?.length ?? 0} potential matches.`, 'success');
                        } else {
                          this.matchCalculator.error = data.message || 'Failed to recalculate';
                          this.showToast('Failed to recalculate: ' + data.message, 'error');
                        }
                    } catch (error) {
                        clearTimeout(timeoutId);
                        console.error('[v0] Recalculate matches error:', error);

                        if (error.name === 'AbortError') {
                          this.matchCalculator.error = 'Recalculation timed out. Please try again later.';
                          this.showToast('Recalculation timed out. The server may be processing many users.', 'error');
                        } else {
                          this.matchCalculator.error = 'Connection error during recalculation.';
                          this.showToast('Failed to recalculate matches: ' + error.message, 'error');
                        }
                    } finally {
                        this.matchCalculator.loading = false;
                    }
                },
                
                async sendWhatsApp(templateName) {
                    if (!this.userId) {
                        console.error('[v0] CRITICAL: userId is missing for WhatsApp send');
                        this.showToast('Error: User ID is missing. Please refresh the page.', 'error');
                        return;
                    }
                    
                    try {
                        console.log('[v0] Sending WhatsApp prepare request:', {
                            userId: this.userId,
                            template: templateName,
                            endpoint: `<?= BASE_PATH ?>/api/admin/v2/whatsapp-prepare.php`
                        });
                        
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/whatsapp-prepare.php`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'  // Added Accept header
                            },
                            body: JSON.stringify({ 
                                user_id: parseInt(this.userId),  // Ensure it's a number
                                template: templateName
                            })
                        });
                        
                        if (!response.ok) {
                            const errorText = await response.text();
                            console.error('[v0] WhatsApp prepare HTTP error:', {
                                status: response.status,
                                statusText: response.statusText,
                                method: response.type,
                                body: errorText
                            });
                            throw new Error(`HTTP ${response.status}: ${response.statusText} - ${errorText}`);
                        }
                        
                        const contentType = response.headers.get('content-type');
                        if (!contentType || !contentType.includes('application/json')) {
                            const text = await response.text();
                            console.error('[v0] Non-JSON response:', text);
                            throw new Error('Server returned non-JSON response. Check server logs.');
                        }
                        
                        const data = await response.json();
                        
                        if (!data.success) {
                            throw new Error(data.message || 'Failed to prepare message');
                        }
                        
                        let statsInfo = '';
                        if (data.data && data.data.stats) {
                            const stats = data.data.stats;
                            statsInfo = `<div class="bg-blue-50 rounded-lg p-3 mb-3">
                                <p class="text-sm font-semibold text-blue-900 mb-1">Current Platform Stats:</p>
                                <div class="grid grid-cols-2 gap-2 text-xs text-blue-700">
                                    <span>Active Teachers: <strong>${stats.active_teachers || 0}</strong></span>
                                    <span>Transfer Requests: <strong>${stats.active_requests || 0}</strong></span>
                                    <span>Premium Educators: <strong>${stats.premium_educators || 0}</strong></span>
                                    <span>Regions: <strong>${stats.regions_count || 14}</strong></span>
                                </div>
                            </div>`;
                        }
                        
                        const messageText = data.data?.message || data.message || '';
                        
                        const { value: customMessage } = await Swal.fire({
                            title: 'Send WhatsApp Message',
                            html: `
                                <p class="text-sm text-gray-600 mb-2">To: <strong>${this.user.phone}</strong></p>
                                <p class="text-xs text-gray-500 mb-3">Template: ${templateName}</p>
                                ${statsInfo}
                                <textarea id="swal-message" class="w-full p-3 border border-gray-300 rounded-lg font-mono text-sm" rows="12">${messageText}</textarea>
                                <p class="text-xs text-gray-400 mt-2">Note: Message will open in WhatsApp app. Edit the message above before sending if needed.</p>
                            `,
                            showCancelButton: true,
                            confirmButtonText: 'Open WhatsApp',
                            confirmButtonColor: '#10b981',
                            width: '600px',
                            preConfirm: () => {
                                return document.getElementById('swal-message').value;
                            }
                        });
                        
                        if (customMessage) {
                            // Log the message
                            await fetch(`<?= BASE_PATH ?>/api/admin/v2/whatsapp-log.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    user_id: this.userId,
                                    template: templateName,
                                    message: customMessage
                                })
                            });
                            
                            let phone = this.user.phone.replace(/\D/g, '');
                            // Ensure phone starts with country code (Namibia = 264)
                            if (phone.startsWith('0')) {
                                phone = '264' + phone.substring(1);
                            } else if (!phone.startsWith('264')) {
                                phone = '264' + phone;
                            }
                            
                            // WhatsApp wa.me links need proper encoding that preserves emoji unicode
                            const encoded = encodeURIComponent(customMessage)
                                .replace(/%E2%80%8B/g, '') // Remove zero-width spaces
                                .replace(/%0A/g, '%0A'); // Preserve line breaks
                            
                            const whatsappUrl = `https://wa.me/${phone}?text=${encoded}`;
                            
                            // Mobile: use location.href to open WhatsApp app directly
                            // Desktop: use window.open to open in new tab
                            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
                            
                            if (isMobile) {
                                // On mobile, location.href opens the app directly
                                window.location.href = whatsappUrl;
                            } else {
                                // On desktop, open WhatsApp Web in a new tab
                                const newWindow = window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
                                if (!newWindow || newWindow.closed || typeof newWindow.closed === 'undefined') {
                                    // Popup was blocked, fallback to location.href
                                    window.location.href = whatsappUrl;
                                }
                            }
                            
                            this.showToast('WhatsApp opened - complete sending in the app');
                        }
                    } catch (error) {
                        console.error('[v0] WhatsApp error:', error);
                        this.showToast('Failed to prepare message: ' + error.message, 'error');
                    }
                },

                printProfile() {
                    window.print();
                },

                exportProfile() {
                    this.showToast('Export functionality not implemented', 'error');
                },

                async addTodo() {
                    const { value: formData } = await Swal.fire({
                        title: 'Add To-Do Item',
                        html: `
                            <div class="text-left space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
                                    <input id="todo-title" class="swal-input w-full" placeholder="Todo title" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                    <textarea id="todo-description" class="swal-input w-full" rows="3" placeholder="Optional description"></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
                                    <input type="datetime-local" id="todo-due-date" class="swal-input w-full" />
                                </div>
                            </div>
                        `,
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Add Todo',
                        preConfirm: () => {
                            const title = document.getElementById('todo-title').value;
                            if (!title) {
                                Swal.showValidationMessage('Title is required');
                                return false;
                            }
                            return {
                                title: title,
                                description: document.getElementById('todo-description').value,
                                due_date: document.getElementById('todo-due-date').value
                            };
                        }
                    });

                    if (formData) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-todos.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: this.userId, ...formData })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to add todo');
                            }
                            this.showToast('Todo added successfully');
                            await this.loadUserData();
                        } catch (error) {
                            this.showToast('Failed to add todo: ' + error.message, 'error');
                        }
                    }
                },
                
                async toggleTodo(todoId) {
                    try {
                        const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-todos.php`, {
                            method: 'PATCH',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ todo_id: todoId, action: 'toggle' })
                        });
                        const data = await response.json();
                        
                        if (!response.ok || !data.success) {
                            throw new Error(data.message || 'Failed to update todo');
                        }
                        await this.loadUserData();
                    } catch (error) {
                        this.showToast('Failed to update todo: ' + error.message, 'error');
                    }
                },
                
                async deleteTodo(todoId) {
                    const result = await Swal.fire({
                        title: 'Delete Todo?',
                        text: 'This action cannot be undone',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Delete',
                        confirmButtonColor: '#ef4444'
                    });

                    if (result.isConfirmed) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-todos.php`, {
                                method: 'DELETE',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ todo_id: todoId })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to delete todo');
                            }
                            this.showToast('Todo deleted');
                            await this.loadUserData();
                        } catch (error) {
                            this.showToast('Failed to delete todo: ' + error.message, 'error');
                        }
                    }
                },
                
                async addReminder() {
                    const { value: formData } = await Swal.fire({
                        title: 'Add Reminder',
                        html: `
                            <div class="text-left space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
                                    <input id="reminder-title" class="swal-input w-full" placeholder="Reminder title" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                                    <textarea id="reminder-message" class="swal-input w-full" rows="3" placeholder="Reminder message"></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Remind At *</label>
                                    <input type="datetime-local" id="reminder-date" class="swal-input w-full" />
                                </div>
                            </div>
                        `,
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Add Reminder',
                        preConfirm: () => {
                            const title = document.getElementById('reminder-title').value;
                            const remindAt = document.getElementById('reminder-date').value;
                            if (!title || !remindAt) {
                                Swal.showValidationMessage('Title and remind date are required');
                                return false;
                            }
                            return {
                                title: title,
                                message: document.getElementById('reminder-message').value,
                                remind_at: remindAt
                            };
                        }
                    });

                    if (formData) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-reminders.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: this.userId, ...formData })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to add reminder');
                            }
                            this.showToast('Reminder added successfully');
                            await this.loadUserData();
                        } catch (error) {
                            this.showToast('Failed to add reminder: ' + error.message, 'error');
                        }
                    }
                },
                
                async deleteReminder(reminderId) {
                    const result = await Swal.fire({
                        title: 'Delete Reminder?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Delete',
                        confirmButtonColor: '#ef4444'
                    });

                    if (result.isConfirmed) {
                        try {
                            const response = await fetch(`<?= BASE_PATH ?>/api/admin/v2/user-reminders.php`, {
                                method: 'DELETE',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ reminder_id: reminderId })
                            });
                            const data = await response.json();
                            
                            if (!response.ok || !data.success) {
                                throw new Error(data.message || 'Failed to delete reminder');
                            }
                            this.showToast('Reminder deleted');
                            await this.loadUserData();
                        } catch (error) {
                            this.showToast('Failed to delete reminder: ' + error.message, 'error');
                        }
                    }
                },

                // Helper functions for phase styling
                getPhaseIconBackground(phaseName) {
                    switch(phaseName.toLowerCase()) {
                        case 'junior primary': return 'linear-gradient(135deg, #f97316 0%, #fb923c 100%)';
                        case 'upper primary': return 'linear-gradient(135deg, #10b981 0%, #34d399 100%)';
                        case 'junior secondary': return 'linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%)';
                        case 'senior secondary': return 'linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%)';
                        default: return 'linear-gradient(135deg, #d1d5db 0%, #e5e7eb 100%)';
                    }
                },
                getPhaseIcon(phaseName) {
                    switch(phaseName.toLowerCase()) {
                        case 'junior primary': return '<svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M7 2v11h3v9l7-12h-4l4-8z"/></svg>';
                        case 'upper primary': return '<svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L1 7l11 5 9-4.09V17h2V7L12 2zM4 17v4.18c0 1.64 3.58 2.82 8 2.82s8-1.18 8-2.82V17l-8 3.64L4 17z"/></svg>';
                        case 'junior secondary': return '<svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M19.5 12c0-.23-.01-.45-.03-.68l1.86-1.41c.4-.3.51-.86.26-1.3l-1.87-3.23c-.25-.44-.79-.62-1.25-.42l-2.15.91c-.37-.26-.76-.49-1.17-.68l-.29-2.31C14.8 2.38 14.37 2 13.87 2h-3.73c-.5 0-.93.38-.96.88l-.29 2.31c-.41.19-.8.42-1.17.68l-2.15-.91c.46-.2 1-.02-1.25.42L2.45 8.61c-.25.44-.14.99.26 1.3l1.86 1.41c-.02.22-.03.44-.03.68 0 .23.01.45.03.68l-1.86 1.41c-.4.3-.51.86-.26 1.3l1.87 3.23c.25.44.79.62 1.25.42l2.15-.91c.37.26.76.49 1.17.68l.29 2.31c.03.5.46.88.96.88h3.73c.5 0 .93-.38.96-.88l.29-2.31c.41-.19.8-.42 1.17-.68l2.15.91c.46.2 1 .02 1.25-.42l1.87-3.23c.25-.44.14-.99-.26-1.3l-1.86-1.41c.03-.23.04-.45.04-.68zm-7.46 3.5c-1.93 0-3.5-1.57-3.5-3.5s1.57-3.5 3.5-3.5 3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5z"/></svg>';
                        case 'senior secondary': return '<svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/></svg>';
                        default: return '<svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>';
                    }
                },
                
                // Implemented savePhase method
                async savePhase(formData, isEdit) {
                    if (!this.userId) {
                        console.error('[v0] CRITICAL: userId is null or undefined!', {
                            userIdFromPhp: '<?= $userId ?>',
                            thisUserId: this.userId
                        });
                        this.showToast('Error: User ID is missing. Please refresh the page.', 'error');
                        return;
                    }
                    
                    if (!formData.phase_name || !formData.grades || !formData.subject_ids) {
                        this.showToast('Please fill in all required fields', 'error');
                        return;
                    }
                    
                    const endpoint = `<?= BASE_PATH ?>/api/admin/v2/phases.php`;
                    const method = isEdit ? 'PATCH' : 'POST';
                    const body = {
                        user_id: parseInt(this.userId), // Ensure it's a number
                        phase: formData.phase_name,
                        phase_name: formData.phase_name,
                        grades: formData.grades,
                        subject_ids: formData.subject_ids,
                        subjects: formData.subject_ids,
                        is_primary: formData.is_primary
                    };
                    
                    if (isEdit) {
                        if (this.phaseModal.phase_id) {
                            body.phase_id = this.phaseModal.phase_id;
                        }
                        if (this.phaseModal.phase_key) {
                            body.phase_key = this.phaseModal.phase_key;
                        }
                    }
                    
                    console.log('[v0] Saving phase with data:', body);
                    
                    try {
                        const response = await fetch(endpoint, {
                            method: method,
                            headers: { 
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'  // Added Accept header
                            },
                            body: JSON.stringify(body)
                        });
                        
                        if (!response.ok) {
                            const errorText = await response.text();
                            console.error('[v0] Phase save HTTP error:', {
                                status: response.status,
                                statusText: response.statusText,
                                body: errorText
                            });
                            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                        }
                        
                        const result = await response.json();
                        
                        if (!result.success) {
                            throw new Error(result.message || `Failed to ${isEdit ? 'update' : 'add'} phase`);
                        }
                        
                        this.showToast(`Phase ${isEdit ? 'updated' : 'added'} successfully`);
                        await this.loadUserData();
                        this.phaseModal.open = false;
                        
                    } catch (error) {
                        console.error('[v0] Phase save error:', error);
                        this.showToast(`Failed to save phase: ${error.message}`, 'error');
                    }
                },
            }
        }
    </script>

    <!-- Enhanced Transfer Modal with professional layout and icons -->
    <div x-show="showTransferModal" 
         x-cloak
         class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
         @click.self="showTransferModal = false">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl max-h-[90vh] overflow-y-auto">
            <!-- Header with gradient -->
            <div class="sticky top-0 bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-5 flex items-center justify-between rounded-t-2xl">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-white">
                        <span x-text="transferModalMode === 'edit' ? 'Edit Transfer Request' : 'Create Transfer Request'"></span>
                    </h3>
                </div>
                <button @click="showTransferModal = false" class="text-white/80 hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-6">
                <!-- Status with enhanced styling -->
                <div class="bg-gray-50 rounded-xl p-4 border-l-4 border-blue-500">
                    <label class="block text-sm font-bold text-gray-900 mb-3 flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                        </svg>
                        Transfer Status
                    </label>
                    <select x-model="selectedTransfer.status" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-medium transition">
                        <option value="active">🟢 Active</option>
                        <option value="matched">🤝 Matched</option>
                        <option value="completed">✅ Completed</option>
                        <option value="cancelled">❌ Cancelled</option>
                        <option value="expired">⏰ Expired</option>
                    </select>
                </div>

                <!-- Current Location Section with icon -->
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 p-6 rounded-2xl border-2 border-blue-200 space-y-4">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-bold text-blue-900">Current Location</h4>
                    </div>
                    
                    <!-- Region Dropdown -->
                    <div>
                        <label class="block text-sm font-semibold text-blue-900 mb-2">Current Region</label>
                        <select x-model.number="selectedTransfer.current_region_id" @change="onCurrentRegionChange()"
                                class="w-full px-4 py-3 border-2 border-blue-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white/70 backdrop-blur-sm font-medium transition">
                            <option :value="null">-- Select Region --</option>
                            <template x-for="region in locationData.regions" :key="region.id">
                                <option :value="region.id" x-text="region.name"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Circuit Dropdown -->
                    <div>
                        <label class="block text-sm font-semibold text-blue-900 mb-2">Current Circuit</label>
                        <select x-model.number="selectedTransfer.current_circuit_id" @change="onCurrentCircuitChange()"
                                :disabled="!selectedTransfer.current_region_id"
                                class="w-full px-4 py-3 border-2 border-blue-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white/70 backdrop-blur-sm font-medium transition">
                            <option :value="null">-- Select Circuit --</option>
                            <template x-for="circuit in getCircuitsForRegion(selectedTransfer.current_region_id)" :key="circuit.id">
                                <option :value="circuit.id" x-text="circuit.name"></option>
                            </template>
                        </select>
                    </div>

                    <!-- School Dropdown -->
                    <div>
                        <label class="block text-sm font-semibold text-blue-900 mb-2">Current School</label>
                        <select x-model.number="selectedTransfer.current_school_id" @change="onCurrentSchoolChange()"
                                :disabled="!selectedTransfer.current_circuit_id"
                                class="w-full px-4 py-3 border-2 border-blue-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white/70 backdrop-blur-sm font-medium transition">
                            <option :value="null">-- Select School --</option>
                            <template x-for="school in getSchoolsForCircuit(selectedTransfer.current_circuit_id)" :key="school.id">
                                <option :value="school.id" x-text="school.name"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <!-- Desired Location Section with database dropdowns -->
                <div class="bg-gradient-to-br from-emerald-50 to-green-50 p-6 rounded-2xl border-2 border-emerald-200 space-y-4">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-green-600 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-bold text-emerald-900">Desired Location</h4>
                    </div>
                    
                    <!-- Region dropdown with database data -->
                    <div>
                        <label class="block text-sm font-semibold text-emerald-900 mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/>
                            </svg>
                            Desired Region
                        </label>
                        <template x-if="transferModalMode === 'create' && locationData.regions.length > 0">
                            <select x-model="selectedTransfer.desired_region_id" 
                                    @change="onDesiredRegionChange()"
                                    class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium">
                                <option value="">-- Select Region --</option>
                                <template x-for="region in locationData.regions" :key="region.id">
                                    <option :value="region.id" x-text="region.name"></option>
                                </template>
                                <option value="custom">➕ Enter Custom Region</option>
                            </select>
                        </template>
                        <template x-if="transferModalMode === 'edit' || !locationData.regions.length">
                            <input type="text" x-model="selectedTransfer.desired_region" 
                                   class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium"
                                   placeholder="Region name">
                        </template>
                        <!-- Custom region input -->
                        <template x-if="selectedTransfer.desired_region_id === 'custom'">
                            <input type="text" x-model="selectedTransfer.desired_region" 
                                   class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium mt-2"
                                   placeholder="Enter custom region name">
                        </template>
                    </div>

                    <!-- Circuit dropdown with cascade filtering -->
                    <div>
                        <label class="block text-sm font-semibold text-emerald-900 mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                            </svg>
                            Desired Circuit
                        </label>
                        <div class="flex items-center gap-2 mb-2">
                            <input type="checkbox" x-model="selectedTransfer.allow_any_circuit" 
                                   id="allowAnyCircuit"
                                   class="w-5 h-5 text-emerald-600 rounded focus:ring-emerald-500">
                            <label for="allowAnyCircuit" class="text-sm font-medium text-emerald-800">
                                ✓ Allow Any Circuit in Region
                            </label>
                        </div>
                        <template x-if="!selectedTransfer.allow_any_circuit && transferModalMode === 'create' && selectedTransfer.desired_region_id && locationData.circuits.length > 0">
                            <select x-model="selectedTransfer.desired_circuit_id" 
                                    @change="onDesiredCircuitChange()"
                                    class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium">
                                <option value="">-- Select Circuit --</option>
                                <template x-for="circuit in getCircuitsForRegion(selectedTransfer.desired_region_id)" :key="circuit.id">
                                    <option :value="circuit.id" x-text="circuit.name"></option>
                                </template>
                                <option value="custom">➕ Enter Custom Circuit</option>
                            </select>
                        </template>
                        <template x-if="selectedTransfer.allow_any_circuit || transferModalMode === 'edit' || !selectedTransfer.desired_region_id">
                            <input type="text" x-model="selectedTransfer.desired_circuit" 
                                   class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium"
                                   placeholder="Circuit name or leave empty for any"
                                   :disabled="selectedTransfer.allow_any_circuit">
                        </template>
                        <!-- Custom circuit input -->
                        <template x-if="selectedTransfer.desired_circuit_id === 'custom'">
                            <input type="text" x-model="selectedTransfer.desired_circuit" 
                                   class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium mt-2"
                                   placeholder="Enter custom circuit name">
                        </template>
                    </div>

                    <!-- School dropdown with cascade filtering -->
                    <div>
                        <label class="block text-sm font-semibold text-emerald-900 mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/>
                            </svg>
                            Desired School
                        </label>
                        <template x-if="!selectedTransfer.allow_any_circuit && transferModalMode === 'create' && selectedTransfer.desired_circuit_id && locationData.schools.length > 0">
                            <select x-model="selectedTransfer.desired_school_id" 
                                    @change="onDesiredSchoolChange()"
                                    class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium">
                                <option value="">-- Select School --</option>
                                <template x-for="school in getSchoolsForCircuit(selectedTransfer.desired_circuit_id)" :key="school.id">
                                    <option :value="school.id" x-text="school.name"></option>
                                </template>
                                <option value="custom">➕ Enter Custom School</option>
                            </select>
                        </template>
                        <template x-if="selectedTransfer.allow_any_circuit || transferModalMode === 'edit' || !selectedTransfer.desired_circuit_id">
                            <input type="text" x-model="selectedTransfer.desired_school" 
                                   class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium"
                                   placeholder="Enter desired school or 'Any school'"
                                   :disabled="selectedTransfer.allow_any_circuit">
                        </template>
                        <!-- Custom school input -->
                        <template x-if="selectedTransfer.desired_school_id === 'custom'">
                            <input type="text" x-model="selectedTransfer.desired_school" 
                                   class="w-full px-4 py-3 border-2 border-emerald-200 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-white/70 backdrop-blur-sm font-medium mt-2"
                                   placeholder="Enter custom school name">
                        </template>
                    </div>
                </div>

                <!-- Teaching Details with professional styling -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-purple-50 rounded-xl p-4 border-2 border-purple-200">
                        <label class="block text-sm font-bold text-purple-900 mb-3">Subjects</label>
                        <input type="text" x-model="selectedTransfer.subjects" 
                               class="w-full px-4 py-3 border-2 border-purple-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 font-medium"
                               placeholder="e.g., Mathematics, English">
                    </div>
                    <div class="bg-amber-50 rounded-xl p-4 border-2 border-amber-200">
                        <label class="block text-sm font-bold text-amber-900 mb-3">Grades</label>
                        <input type="text" x-model="selectedTransfer.grades" 
                               class="w-full px-4 py-3 border-2 border-amber-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 font-medium"
                               placeholder="e.g., 4,5,6,7">
                    </div>
                </div>

                <!-- Transfer Details -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-indigo-50 rounded-xl p-4 border-2 border-indigo-200">
                        <label class="block text-sm font-bold text-indigo-900 mb-3">Transfer Type</label>
                        <select x-model="selectedTransfer.transfer_type" class="w-full px-4 py-3 border-2 border-indigo-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-medium">
                            <option value="either">🔄 Either (Mutual or One-way)</option>
                            <option value="mutual">🤝 Mutual Only</option>
                            <option value="one_way">➡️ One-way Only</option>
                        </select>
                    </div>
                    <div class="bg-rose-50 rounded-xl p-4 border-2 border-rose-200">
                        <label class="block text-sm font-bold text-rose-900 mb-3">Urgency</label>
                        <select x-model="selectedTransfer.urgency" class="w-full px-4 py-3 border-2 border-rose-200 rounded-xl focus:ring-2 focus:ring-rose-500 focus:border-rose-500 font-medium">
                            <option value="normal">⏱️ Normal</option>
                            <option value="urgent">🚨 Urgent</option>
                            <option value="flexible">😌 Flexible</option>
                        </select>
                    </div>
                </div>

                <!-- Reason -->
                <div class="bg-gray-50 rounded-xl p-4 border-2 border-gray-200">
                    <label class="block text-sm font-bold text-gray-900 mb-3">Reason for Transfer</label>
                    <textarea x-model="selectedTransfer.reason" 
                              rows="3"
                              class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-medium resize-none"
                              placeholder="Enter reason for requesting transfer"></textarea>
                </div>

                <!-- Admin Notes -->
                <div class="bg-yellow-50 rounded-xl p-4 border-2 border-yellow-300 border-dashed">
                    <label class="block text-sm font-bold text-yellow-900 mb-3 flex items-center gap-2">
                        <svg class="w-5 h-5 text-yellow-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>
                        </svg>
                        Admin Notes (Internal Only)
                    </label>
                    <textarea x-model="selectedTransfer.notes" 
                              rows="2"
                              class="w-full px-4 py-3 border-2 border-yellow-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 font-medium resize-none bg-white"
                              placeholder="Internal notes - not visible to user"></textarea>
                </div>
            </div>

            <!-- Footer with gradient buttons -->
            <div class="sticky bottom-0 bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-5 border-t-2 border-gray-200 flex items-center justify-end gap-3 rounded-b-2xl">
                <button @click="showTransferModal = false" 
                        class="px-6 py-3 text-gray-700 bg-white border-2 border-gray-300 rounded-xl hover:bg-gray-50 transition font-semibold shadow-sm hover:shadow">
                    Cancel
                </button>
                <button @click="saveTransfer()" 
                        class="px-6 py-3 text-white bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl hover:from-blue-700 hover:to-indigo-700 transition font-bold shadow-lg hover:shadow-xl transform hover:scale-105">
                    <span x-text="transferModalMode === 'edit' ? '💾 Update Transfer' : '✨ Create Transfer'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Match Calculator Modal -->
    <div x-show="showMatchCalculator" 
         x-cloak
         class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
         @click.self="showMatchCalculator = false"
         x-transition>
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col">
            <!-- Header -->
            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">Match Calculator</h3>
                        <p class="text-white/80 text-sm">Finding compatible teachers for <span x-text="user?.name"></span></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button @click="recalculateMatches()" 
                            :disabled="matchCalculator.loading"
                            class="px-4 py-2 bg-white/20 hover:bg-white/30 text-white rounded-lg text-sm font-medium transition flex items-center gap-2">
                        <svg class="w-4 h-4" :class="{'animate-spin': matchCalculator.loading}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        Recalculate
                    </button>
                    <button @click="showMatchCalculator = false" class="text-white/80 hover:text-white transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Stats Bar -->
            <div class="bg-gray-50 border-b px-6 py-4">
                <div class="grid grid-cols-4 gap-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-900" x-text="matchCalculator.stats?.total_matches || 0"></div>
                        <div class="text-xs text-gray-500">Total Matches</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-emerald-600" x-text="matchCalculator.stats?.mutual_matches || 0"></div>
                        <div class="text-xs text-gray-500">Mutual Matches</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600" x-text="matchCalculator.stats?.high_compatibility || 0"></div>
                        <div class="text-xs text-gray-500">High Compatibility</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-purple-600" x-text="matchCalculator.stats?.excellent_matches || 0"></div>
                        <div class="text-xs text-gray-500">Excellent Matches</div>
                    </div>
                </div>
            </div>
            
            <!-- Content -->
            <div class="flex-1 overflow-y-auto p-6">
                <!-- Loading State -->
                <div x-show="matchCalculator.loading" class="flex items-center justify-center py-12">
                    <div class="text-center">
                        <svg class="w-12 h-12 text-emerald-500 animate-spin mx-auto mb-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <p class="text-gray-600">Calculating matches...</p>
                    </div>
                </div>
                
                <!-- No Matches -->
                <div x-show="!matchCalculator.loading && matchCalculator.matches.length === 0" class="text-center py-12">
                    <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <p class="text-gray-500 text-lg font-medium">No matches found</p>
                    <p class="text-gray-400 text-sm mt-1">This user may need to create a transfer request first</p>
                </div>
                
                <!-- Matches Grid -->
                <div x-show="!matchCalculator.loading && matchCalculator.matches.length > 0" class="space-y-4">
                    <template x-for="match in matchCalculator.matches" :key="match.user_id">
                        <div class="match-card rounded-xl p-4" :class="match.match_quality">
                            <div class="flex items-start gap-4">
                                <!-- Score Ring -->
                                <div class="score-ring flex-shrink-0" :class="match.match_quality">
                                    <span x-text="Math.round(match.scores.total) + '%'"></span>
                                </div>
                                
                                <!-- User Info -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h4 class="font-bold text-gray-900" x-text="match.name"></h4>
                                        <span x-show="match.is_mutual" class="px-2 py-0.5 bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-full">
                                            MUTUAL
                                        </span>
                                        <span class="px-2 py-0.5 text-xs font-medium rounded-full capitalize"
                                              :class="{
                                                  'bg-emerald-100 text-emerald-700': match.match_quality === 'excellent',
                                                  'bg-blue-100 text-blue-700': match.match_quality === 'good',
                                                  'bg-amber-100 text-amber-700': match.match_quality === 'fair',
                                                  'bg-gray-100 text-gray-700': match.match_quality === 'potential'
                                              }"
                                              x-text="match.match_quality">
                                        </span>
                                    </div>
                                    
                                    <!-- Location -->
                                    <div class="text-sm text-gray-600 mb-2">
                                        <span class="font-medium">From:</span> <span x-text="match.location.current_region || 'Not set'"></span>
                                        <span class="mx-2">→</span>
                                        <span class="font-medium">Wants:</span> <span x-text="match.location.desired_region || 'Not set'"></span>
                                    </div>
                                    
                                    <!-- Phase Info -->
                                    <div x-show="match.phases && match.phases.length > 0" class="flex flex-wrap gap-1 mb-2">
                                        <template x-for="phase in match.phases" :key="phase.name">
                                            <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-full" x-text="phase.name"></span>
                                        </template>
                                    </div>
                                    
                                    <!-- Score Breakdown -->
                                    <div class="flex gap-4 text-xs text-gray-500">
                                        <span>Phase: <strong class="text-gray-700" x-text="match.scores.phase + '%'"></strong></span>
                                        <span>Subject: <strong class="text-gray-700" x-text="match.scores.subject + '%'"></strong></span>
                                        <span>Location: <strong class="text-gray-700" x-text="match.scores.location + '%'"></strong></span>
                                    </div>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex-shrink-0 flex gap-2">
                                    <a :href="'<?= BASE_PATH ?>/admin/user-detail.php?id=' + match.user_id" 
                                       target="_blank"
                                       class="px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-sm font-medium transition">
                                        View Profile
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

</body>
</html>

<?php
$layout->renderFooter();
?>
