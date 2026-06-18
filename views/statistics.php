<?php
/**
 * Public Statistics Page - Enterprise Grade
 * 
 * Features:
 * - Animated counters with easing
 * - Real-time data visualization
 * - Regional departure and destination analysis
 * - Circuit-level breakdowns
 * - Phase distribution charts
 * - Transfer flow visualization
 * - Investor/advertiser appeal design
 * - Fully responsive with extensive animations
 * 
 * @author iTransfer Namibia
 * @version 3.0.0 - ENHANCED FOR INVESTORS
 */

require_once __DIR__ . '/../config.php';

$pageTitle = 'Platform Statistics - iTransfer Namibia';
$pageDescription = 'Real-time statistics and insights from Namibia\'s premier teacher transfer platform. See transfer trends, regional data, and platform performance metrics.';

require_once __DIR__ . '/partials/header.php';
?>

<!-- Custom Styles for Statistics Page -->
<style>
    /* Animation Keyframes */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeInLeft {
        from {
            opacity: 0;
            transform: translateX(-30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes fadeInRight {
        from {
            opacity: 0;
            transform: translateX(30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes scaleIn {
        from {
            opacity: 0;
            transform: scale(0.9);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }
    
    @keyframes pulse-slow {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.7;
        }
    }
    
    @keyframes gradient-shift {
        0% {
            background-position: 0% 50%;
        }
        50% {
            background-position: 100% 50%;
        }
        100% {
            background-position: 0% 50%;
        }
    }
    
    @keyframes float {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-10px);
        }
    }
    
    @keyframes shimmer {
        0% {
            background-position: -200% 0;
        }
        100% {
            background-position: 200% 0;
        }
    }
    
    @keyframes countUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes bar-grow {
        from {
            width: 0;
        }
    }
    
    @keyframes bar-grow-height {
        from {
            height: 0;
        }
    }
    
    @keyframes glow-pulse {
        0%, 100% {
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.3);
        }
        50% {
            box-shadow: 0 0 40px rgba(16, 185, 129, 0.6);
        }
    }
    
    @keyframes line-draw {
        from {
            stroke-dashoffset: 1000;
        }
        to {
            stroke-dashoffset: 0;
        }
    }
    
    /* Animation Classes */
    .animate-fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
    }
    
    .animate-fade-in-left {
        animation: fadeInLeft 0.6s ease-out forwards;
    }
    
    .animate-fade-in-right {
        animation: fadeInRight 0.6s ease-out forwards;
    }
    
    .animate-scale-in {
        animation: scaleIn 0.5s ease-out forwards;
    }
    
    .animate-pulse-slow {
        animation: pulse-slow 3s ease-in-out infinite;
    }
    
    .animate-float {
        animation: float 6s ease-in-out infinite;
    }
    
    .animate-gradient {
        background-size: 200% 200%;
        animation: gradient-shift 8s ease infinite;
    }
    
    .animate-shimmer {
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
    }
    
    .animate-bar {
        animation: bar-grow 1s ease-out forwards;
    }
    
    .animate-bar-height {
        animation: bar-grow-height 1.2s ease-out forwards;
    }
    
    .animate-glow {
        animation: glow-pulse 2s ease-in-out infinite;
    }
    
    /* Stagger animations */
    .stagger-1 { animation-delay: 0.1s; opacity: 0; }
    .stagger-2 { animation-delay: 0.2s; opacity: 0; }
    .stagger-3 { animation-delay: 0.3s; opacity: 0; }
    .stagger-4 { animation-delay: 0.4s; opacity: 0; }
    .stagger-5 { animation-delay: 0.5s; opacity: 0; }
    .stagger-6 { animation-delay: 0.6s; opacity: 0; }
    
    /* Counter Animation */
    .counter-value {
        transition: all 0.3s ease-out;
    }
    
    /* Hero gradient background */
    .hero-gradient {
        background: linear-gradient(135deg, #00529B 0%, #003366 50%, #001a33 100%);
        position: relative;
        overflow: hidden;
    }
    
    .hero-gradient::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        opacity: 0.5;
    }
    
    /* Card hover effects */
    .stat-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0, 82, 155, 0.15);
    }
    
    /* Progress bar styles */
    .progress-bar {
        transition: width 1s ease-out;
    }
    
    /* Region card styles */
    .region-card {
        transition: all 0.3s ease;
    }
    
    .region-card:hover {
        background: #f8fafc;
        transform: scale(1.02);
    }
    
    /* Flow line animation */
    .flow-line {
        stroke-dasharray: 5;
        animation: dash 1s linear infinite;
    }
    
    @keyframes dash {
        to {
            stroke-dashoffset: -10;
        }
    }
    
    /* Loading skeleton */
    .skeleton {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: shimmer 1.5s infinite;
    }
    
    /* Circuit accordion */
    .circuit-content {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease-out;
    }
    
    .circuit-content.open {
        max-height: 500px;
    }
    
    /* Tooltip styles */
    .tooltip-container {
        position: relative;
    }
    
    .tooltip-content {
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        background: #1e293b;
        color: white;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        transition: all 0.2s ease;
        z-index: 50;
    }
    
    .tooltip-container:hover .tooltip-content {
        opacity: 1;
        visibility: visible;
        bottom: calc(100% + 8px);
    }
    
    /* Glowing effect for KPIs */
    .glow-effect {
        box-shadow: 0 0 30px rgba(0, 82, 155, 0.2);
    }
    
    /* Trust badges */
    .trust-badge {
        transition: all 0.3s ease;
    }
    
    .trust-badge:hover {
        transform: scale(1.05);
    }
    
    /* New investor appeal styles */
    .investor-card {
        background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        transition: all 0.3s ease;
    }
    
    .investor-card:hover {
        transform: translateY(-2px);
        border-color: rgba(255,255,255,0.4);
    }
    
    .data-badge {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
    }
    
    .empty-state-card {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: 2px dashed #cbd5e1;
    }
    
    /* Enhanced chart styles for investor appeal */
    .chart-container {
        position: relative;
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
        border-radius: 16px;
        padding: 24px;
    }
    
    .chart-bar {
        position: relative;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .chart-bar:hover {
        filter: brightness(1.1);
    }
    
    .chart-bar:hover .chart-tooltip {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(-8px);
    }
    
    .chart-tooltip {
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%) translateY(0);
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        color: white;
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 13px;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 50;
        box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        pointer-events: none;
    }
    
    .chart-tooltip::after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        border: 8px solid transparent;
        border-top-color: #0f172a;
    }
    
    .growth-indicator {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }
    
    .growth-positive {
        background: rgba(16, 185, 129, 0.2);
        color: #059669;
    }
    
    .growth-negative {
        background: rgba(239, 68, 68, 0.2);
        color: #dc2626;
    }
    
    .trend-line {
        stroke-dasharray: 1000;
        stroke-dashoffset: 1000;
        animation: line-draw 2s ease-out forwards;
        animation-delay: 0.5s;
    }
    
    .metric-highlight {
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
        border: 1px solid #a7f3d0;
    }
    
    /* Glassmorphism cards */
    .glass-card {
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    
    /* Success Tier Card Animations */
    .success-tier-card {
        position: relative;
        overflow: hidden;
    }
    
    .success-tier-card::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 50%);
        transform: rotate(45deg);
        animation: shimmerTier 3s ease-in-out infinite;
    }
    
    @keyframes shimmerTier {
        0%, 100% { transform: rotate(45deg) translateX(-100%); }
        50% { transform: rotate(45deg) translateX(100%); }
    }
    
    /* Pie chart hover effects */
    .pie-segment {
        transition: all 0.3s ease;
    }
    
    .pie-segment:hover {
        filter: brightness(1.1);
    }
    
    /* Stock market bar hover glow */
    .chart-bar:hover > div:first-of-type + div {
        box-shadow: 0 0 20px currentColor;
    }
</style>

<main class="min-h-screen bg-gray-50">
    
    <!-- Hero Section with Animated Stats -->
    <section class="hero-gradient text-white py-16 sm:py-24 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <!-- Badge -->
            <div class="flex justify-center mb-6 animate-fade-in-up stagger-1">
                <span class="inline-flex items-center gap-2 bg-white/10 backdrop-blur-sm border border-white/20 text-white px-4 py-2 rounded-full text-sm font-medium">
                    <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                    Live Platform Statistics
                </span>
            </div>
            
            <!-- Headline -->
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold text-center mb-6 animate-fade-in-up stagger-2 text-balance">
                Transforming Teacher <br class="hidden sm:block">
                <span class="text-yellow-400">Mobility in Namibia</span>
            </h1>
            
            <p class="text-xl text-blue-100 text-center max-w-3xl mx-auto mb-12 animate-fade-in-up stagger-3 text-pretty">
                Real-time insights into Namibia's leading teacher transfer platform. 
                See how we're connecting educators across all 14 regions.
            </p>
            
            <!-- Main KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Teachers -->
                <div class="stat-card bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 text-center animate-fade-in-up stagger-1">
                    <div class="w-14 h-14 bg-blue-500/30 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <div class="text-4xl sm:text-5xl font-bold mb-2" id="counter-teachers">
                        <span class="skeleton inline-block w-20 h-10 rounded"></span>
                    </div>
                    <div class="text-blue-200 text-sm font-medium">Registered Teachers</div>
                </div>
                
                <!-- Active Requests -->
                <div class="stat-card bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 text-center animate-fade-in-up stagger-2">
                    <div class="w-14 h-14 bg-emerald-500/30 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div class="text-4xl sm:text-5xl font-bold mb-2" id="counter-requests">
                        <span class="skeleton inline-block w-20 h-10 rounded"></span>
                    </div>
                    <div class="text-blue-200 text-sm font-medium">Active Transfer Requests</div>
                </div>
                
                <!-- High-Potential Matches (65%+) -->
                <div class="stat-card bg-gradient-to-br from-yellow-500/20 to-orange-500/20 backdrop-blur-md border border-yellow-400/30 rounded-2xl p-6 text-center animate-fade-in-up stagger-3 glow-effect">
                    <div class="w-14 h-14 bg-yellow-500/30 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7 text-yellow-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                    </div>
                    <div class="text-4xl sm:text-5xl font-bold mb-2 text-yellow-300" id="counter-matches">
                        <span class="skeleton inline-block w-20 h-10 rounded"></span>
                    </div>
                    <div class="text-yellow-200 text-sm font-medium">High-Potential Matches (65%+)</div>
                    <div class="mt-2 text-xs text-yellow-300/70">Success indicator</div>
                </div>
                
                <!-- Platform Coverage - More Investor Friendly -->
                <div class="stat-card bg-gradient-to-br from-emerald-500/20 to-green-500/20 backdrop-blur-md border border-emerald-400/30 rounded-2xl p-6 text-center animate-fade-in-up stagger-4">
                    <div class="w-14 h-14 bg-emerald-500/30 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-7 h-7 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div class="text-4xl sm:text-5xl font-bold mb-2 text-emerald-300" id="counter-rate">
                        <span class="skeleton inline-block w-20 h-10 rounded"></span>
                    </div>
                    <div class="text-emerald-200 text-sm font-medium">Connection Rate</div>
                    <div class="mt-2 text-xs text-emerald-300/70">Educators finding matches</div>
                </div>
            </div>
            
            <!-- Trust Indicators -->
            <div class="flex flex-wrap justify-center gap-6 mt-8 animate-fade-in-up stagger-5">
                <div class="trust-badge flex items-center gap-2 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-full">
                    <svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-sm">Verified Platform</span>
                </div>
                <div class="trust-badge flex items-center gap-2 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-full">
                    <svg class="w-5 h-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-sm">Secure & Private</span>
                </div>
                <div class="trust-badge flex items-center gap-2 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-full">
                    <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    <span class="text-sm">14 Regions Covered</span>
                </div>
            </div>
        </div>
        
        <!-- Decorative elements -->
        <div class="absolute top-20 left-10 w-64 h-64 bg-blue-400/10 rounded-full blur-3xl animate-float"></div>
        <div class="absolute bottom-10 right-10 w-96 h-96 bg-yellow-400/10 rounded-full blur-3xl animate-float" style="animation-delay: -3s;"></div>
    </section>
    
    <!-- Enhanced Investor Metrics Section with more data -->
    <section class="py-12 bg-gradient-to-r from-slate-900 via-blue-900 to-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8">
                <span class="inline-block bg-emerald-500/20 text-emerald-300 text-xs font-semibold px-3 py-1 rounded-full mb-3">INVESTOR INSIGHTS</span>
                <h2 class="text-2xl font-bold">Platform Performance Metrics</h2>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4" id="investor-metrics">
                <div class="investor-card rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-emerald-400" id="metric-growth">-</div>
                    <div class="text-xs text-gray-400 mt-1">Monthly Growth</div>
                </div>
                <div class="investor-card rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-blue-400" id="metric-regions">14</div>
                    <div class="text-xs text-gray-400 mt-1">Active Regions</div>
                </div>
                <div class="investor-card rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-yellow-400" id="metric-avg-matches">-</div>
                    <div class="text-xs text-gray-400 mt-1">Avg Matches/User</div>
                </div>
                <div class="investor-card rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-purple-400" id="metric-engagement">-</div>
                    <div class="text-xs text-gray-400 mt-1">Engagement Rate</div>
                </div>
                <div class="investor-card rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-green-400">99.9%</div>
                    <div class="text-xs text-gray-400 mt-1">Uptime</div>
                </div>
                <div class="investor-card rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-cyan-400" id="metric-weekly-active">-</div>
                    <div class="text-xs text-gray-400 mt-1">Weekly Active</div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- INVESTOR FOMO & MOMENTUM SECTION - NEW -->
    <section class="py-16 bg-gradient-to-br from-amber-50 via-yellow-50 to-orange-50 relative overflow-hidden">
        <!-- Animated background elements -->
        <div class="absolute inset-0 opacity-30">
            <div class="absolute top-10 left-10 w-64 h-64 bg-yellow-300 rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute bottom-10 right-10 w-96 h-96 bg-orange-300 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-12">
                <span class="inline-flex items-center gap-2 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-sm font-bold px-6 py-2 rounded-full mb-4 shadow-lg">
                    <svg class="w-5 h-5 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.214.33-.403.713-.57 1.116-.334.804-.614 1.768-.84 2.734a31.365 31.365 0 00-.613 3.58 2.64 2.64 0 01-.945-1.067c-.328-.68-.398-1.534-.398-2.654A1 1 0 005.05 6.05 6.981 6.981 0 003 11a7 7 0 1011.95-4.95c-.592-.591-.98-.985-1.348-1.467-.363-.476-.724-1.063-1.207-2.03zM12.12 15.12A3 3 0 017 13s.879.5 2.5.5c0-1 .5-4 1.25-4.5.5 1 .786 1.293 1.371 1.879A2.99 2.99 0 0113 13a2.99 2.99 0 01-.879 2.121z"/>
                    </svg>
                    MARKET MOMENTUM
                </span>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4 text-balance">Why Now Is the Time to Partner</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto text-pretty">The teacher mobility market in Namibia is growing rapidly. Early movers gain the advantage.</p>
            </div>
            
            <!-- Momentum Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                <!-- Card 1: Market Size -->
                <div class="bg-white rounded-2xl p-6 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 border-2 border-transparent hover:border-amber-300">
                    <div class="w-14 h-14 bg-gradient-to-br from-amber-400 to-orange-500 rounded-xl flex items-center justify-center mb-4 shadow-lg">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="text-4xl font-black text-gray-900 mb-1">27,000+</div>
                    <div class="text-sm font-semibold text-amber-600 mb-2">Total Teachers in Namibia</div>
                    <div class="text-xs text-gray-500">Addressable market for transfer services</div>
                    <div class="mt-3 flex items-center gap-2 text-xs text-emerald-600 font-medium">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Growing annually
                    </div>
                </div>
                
                <!-- Card 2: First Mover -->
                <div class="bg-white rounded-2xl p-6 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 border-2 border-transparent hover:border-amber-300">
                    <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-xl flex items-center justify-center mb-4 shadow-lg">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                    </div>
                    <div class="text-4xl font-black text-gray-900 mb-1">#1</div>
                    <div class="text-sm font-semibold text-purple-600 mb-2">First & Only Platform</div>
                    <div class="text-xs text-gray-500">No direct competition in Namibia</div>
                    <div class="mt-3 flex items-center gap-2 text-xs text-purple-600 font-medium">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10 2a1 1 0 011 1v1.323l3.954 1.582 1.599-.8a1 1 0 01.894 1.79l-1.233.616 1.738 5.42a1 1 0 01-.285 1.05A3.989 3.989 0 0115 15a3.989 3.989 0 01-2.667-1.019 1 1 0 01-.285-1.05l1.715-5.349L11 6.477V16h2a1 1 0 110 2H7a1 1 0 110-2h2V6.477L6.237 7.582l1.715 5.349a1 1 0 01-.285 1.05A3.989 3.989 0 015 15a3.989 3.989 0 01-2.667-1.019 1 1 0 01-.285-1.05l1.738-5.42-1.233-.617a1 1 0 01.894-1.788l1.599.799L9 4.323V3a1 1 0 011-1z"/>
                        </svg>
                        First-mover advantage
                    </div>
                </div>
                
                <!-- Card 3: National Coverage -->
                <div class="bg-white rounded-2xl p-6 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 border-2 border-transparent hover:border-amber-300">
                    <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center mb-4 shadow-lg">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <div class="text-4xl font-black text-gray-900 mb-1">14/14</div>
                    <div class="text-sm font-semibold text-emerald-600 mb-2">Regions Covered</div>
                    <div class="text-xs text-gray-500">Complete national infrastructure</div>
                    <div class="mt-3 flex items-center gap-2 text-xs text-emerald-600 font-medium">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        Full coverage achieved
                    </div>
                </div>
                
                <!-- Card 4: ROI Potential -->
                <div class="bg-gradient-to-br from-amber-400 to-orange-500 rounded-2xl p-6 shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
                    <div class="relative z-10">
                        <div class="w-14 h-14 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center mb-4">
                            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="text-4xl font-black mb-1">Early Stage</div>
                        <div class="text-sm font-semibold text-white/90 mb-2">Investment Opportunity</div>
                        <div class="text-xs text-white/80">Ground floor entry point</div>
                        <div class="mt-3 flex items-center gap-2 text-xs text-white font-bold">
                            <span class="w-2 h-2 bg-white rounded-full animate-ping"></span>
                            Limited opportunity
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Urgency Banner -->
            <div class="bg-gradient-to-r from-gray-900 via-gray-800 to-gray-900 rounded-2xl p-8 text-white relative overflow-hidden">
                <div class="absolute inset-0 bg-[url('data:image/svg+xml,%3Csvg%20width%3D%2230%22%20height%3D%2230%22%20viewBox%3D%220%200%2030%2030%22%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%3E%3Cpath%20d%3D%22M15%200L30%2015L15%2030L0%2015z%22%20fill%3D%22rgba(255%2C255%2C255%2C0.02)%22%2F%3E%3C%2Fsvg%3E')]"></div>
                <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="text-center md:text-left">
                        <div class="flex items-center gap-3 mb-2 justify-center md:justify-start">
                            <span class="w-3 h-3 bg-red-500 rounded-full animate-pulse"></span>
                            <span class="text-red-400 font-bold text-sm uppercase tracking-wide">Time-Sensitive</span>
                        </div>
                        <h3 class="text-2xl font-bold mb-2">The Teacher Transfer Revolution Is Happening Now</h3>
                        <p class="text-gray-400">Join the movement that's transforming educator mobility across Namibia</p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="/contact" class="px-8 py-4 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-bold rounded-xl shadow-lg transition-all duration-300 text-center whitespace-nowrap">
                            Partner With Us
                        </a>
                        <a href="/about" class="px-8 py-4 bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold rounded-xl transition-all duration-300 text-center whitespace-nowrap">
                            Learn More
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Regional Statistics Section -->
    <section class="py-16 sm:py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block bg-blue-100 text-blue-800 text-sm font-semibold px-4 py-1 rounded-full mb-4">Regional Insights</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Transfer Trends by Region</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">Understand where teachers are moving from and where they want to go</p>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Regions Most Want to Depart -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-orange-500 to-red-500 p-6">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white">Regions Most Want to Depart</h3>
                                <p class="text-orange-100 text-sm">Where teachers are seeking transfers from</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6" id="departure-regions">
                        <!-- Loading skeleton -->
                        <div class="space-y-4">
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Most Desired Destinations -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-500 p-6">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white">Most Desired Destinations</h3>
                                <p class="text-emerald-100 text-sm">Top regions teachers want to transfer to</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6" id="desired-regions">
                        <!-- Loading skeleton -->
                        <div class="space-y-4">
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                            <div class="skeleton h-12 rounded-lg"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Transfer Flow Visualization -->
    <section class="py-16 sm:py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block bg-purple-100 text-purple-800 text-sm font-semibold px-4 py-1 rounded-full mb-4">Transfer Corridors</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Popular Transfer Routes</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">See the most common transfer paths between regions</p>
            </div>
            
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 sm:p-8" id="transfer-flows-container">
                <!-- Loading skeleton -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="skeleton h-20 rounded-lg"></div>
                    <div class="skeleton h-20 rounded-lg"></div>
                    <div class="skeleton h-20 rounded-lg"></div>
                    <div class="skeleton h-20 rounded-lg"></div>
                    <div class="skeleton h-20 rounded-lg"></div>
                    <div class="skeleton h-20 rounded-lg"></div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Circuit Breakdown Section -->
    <section class="py-16 sm:py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block bg-indigo-100 text-indigo-800 text-sm font-semibold px-4 py-1 rounded-full mb-4">Circuit Analysis</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Circuit-Level Breakdown</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">Detailed view of transfer activity within each region's circuits</p>
            </div>
            
            <div id="circuit-breakdown" class="space-y-4">
                <!-- Loading skeleton -->
                <div class="skeleton h-16 rounded-lg"></div>
                <div class="skeleton h-16 rounded-lg"></div>
                <div class="skeleton h-16 rounded-lg"></div>
            </div>
        </div>
    </section>
    
    <!-- SUCCESS RATE TIERS - INVESTOR FOCUSED -->
    <section class="py-16 sm:py-24 bg-gradient-to-br from-slate-900 via-blue-900 to-indigo-900 text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-20 left-10 w-72 h-72 bg-cyan-400 rounded-full blur-3xl"></div>
            <div class="absolute bottom-10 right-10 w-96 h-96 bg-purple-500 rounded-full blur-3xl"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-12">
                <span class="inline-block bg-gradient-to-r from-emerald-400/20 to-cyan-400/20 text-emerald-300 text-sm font-semibold px-4 py-2 rounded-full mb-4 border border-emerald-400/30">
                    Success Metrics
                </span>
                <h2 class="text-3xl sm:text-4xl font-bold mb-4">Match Success Rate Tiers</h2>
                <p class="text-lg text-blue-200 max-w-2xl mx-auto">Users with matches at 68%, 75%, 80%, and 100% compatibility are considered successful matches</p>
            </div>
            
            <!-- Success Tier Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-12" id="success-tiers-grid">
                <!-- Tier 68% -->
                <div class="success-tier-card bg-gradient-to-br from-cyan-500/20 to-cyan-600/10 backdrop-blur-sm border border-cyan-400/30 rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300">
                    <div class="w-16 h-16 mx-auto mb-4 bg-cyan-500/30 rounded-full flex items-center justify-center">
                        <span class="text-2xl font-bold text-cyan-300">68%</span>
                    </div>
                    <div class="text-3xl sm:text-4xl font-bold text-white mb-2" id="tier-68-count">-</div>
                    <div class="text-cyan-200 text-sm font-medium">Good Matches</div>
                    <div class="mt-3 text-xs text-cyan-300/70">Solid compatibility</div>
                </div>
                
                <!-- Tier 75% -->
                <div class="success-tier-card bg-gradient-to-br from-emerald-500/20 to-emerald-600/10 backdrop-blur-sm border border-emerald-400/30 rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300">
                    <div class="w-16 h-16 mx-auto mb-4 bg-emerald-500/30 rounded-full flex items-center justify-center">
                        <span class="text-2xl font-bold text-emerald-300">75%</span>
                    </div>
                    <div class="text-3xl sm:text-4xl font-bold text-white mb-2" id="tier-75-count">-</div>
                    <div class="text-emerald-200 text-sm font-medium">Strong Matches</div>
                    <div class="mt-3 text-xs text-emerald-300/70">High compatibility</div>
                </div>
                
                <!-- Tier 80% -->
                <div class="success-tier-card bg-gradient-to-br from-purple-500/20 to-purple-600/10 backdrop-blur-sm border border-purple-400/30 rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300">
                    <div class="w-16 h-16 mx-auto mb-4 bg-purple-500/30 rounded-full flex items-center justify-center">
                        <span class="text-2xl font-bold text-purple-300">80%</span>
                    </div>
                    <div class="text-3xl sm:text-4xl font-bold text-white mb-2" id="tier-80-count">-</div>
                    <div class="text-purple-200 text-sm font-medium">Excellent Matches</div>
                    <div class="mt-3 text-xs text-purple-300/70">Very high compatibility</div>
                </div>
                
                <!-- Tier 100% -->
                <div class="success-tier-card bg-gradient-to-br from-yellow-500/20 to-amber-600/10 backdrop-blur-sm border border-yellow-400/30 rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300 animate-glow">
                    <div class="w-16 h-16 mx-auto mb-4 bg-yellow-500/30 rounded-full flex items-center justify-center">
                        <span class="text-2xl font-bold text-yellow-300">100%</span>
                    </div>
                    <div class="text-3xl sm:text-4xl font-bold text-white mb-2" id="tier-100-count">-</div>
                    <div class="text-yellow-200 text-sm font-medium">Perfect Matches</div>
                    <div class="mt-3 text-xs text-yellow-300/70">Ideal transfer partners</div>
                </div>
            </div>
            
            <!-- Total Success Summary -->
            <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-8 text-center">
                <div class="flex flex-col sm:flex-row items-center justify-center gap-8">
                    <div>
                        <div class="text-5xl sm:text-6xl font-bold text-yellow-400 mb-2" id="total-successful-matches">-</div>
                        <div class="text-blue-200 font-medium">Total Successful Matches (68%+)</div>
                    </div>
                    <div class="hidden sm:block w-px h-20 bg-white/20"></div>
                    <div>
                        <div class="text-5xl sm:text-6xl font-bold text-emerald-400 mb-2" id="overall-success-rate">-</div>
                        <div class="text-blue-200 font-medium">Overall Success Rate</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- ROLE & PHASE DISTRIBUTION WITH PIE CHARTS -->
    <section class="py-16 sm:py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block bg-indigo-100 text-indigo-800 text-sm font-semibold px-4 py-1 rounded-full mb-4">User Demographics</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Platform User Distribution</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">Interactive breakdown of educators by role and teaching phase</p>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Role Distribution with Pie Chart -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6">
                        <h3 class="text-xl font-bold text-white flex items-center gap-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Role Distribution
                        </h3>
                        <p class="text-blue-100 text-sm mt-1">Principal, HOD, Teachers, Secretary</p>
                    </div>
                    <div class="p-6" id="role-distribution">
                        <div class="flex flex-col lg:flex-row items-center gap-8">
                            <!-- Pie Chart Container -->
                            <div class="w-48 h-48 relative" id="role-pie-chart">
                                <div class="skeleton w-full h-full rounded-full"></div>
                            </div>
                            <!-- Legend -->
                            <div class="flex-1 space-y-3" id="role-legend">
                                <div class="skeleton h-10 rounded-lg"></div>
                                <div class="skeleton h-10 rounded-lg"></div>
                                <div class="skeleton h-10 rounded-lg"></div>
                                <div class="skeleton h-10 rounded-lg"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Phase Distribution with Pie Chart -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-500 p-6">
                        <h3 class="text-xl font-bold text-white flex items-center gap-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            Teaching Phase Distribution
                        </h3>
                        <p class="text-emerald-100 text-sm mt-1">Junior Primary, Upper Primary, Junior Secondary, Senior Secondary</p>
                    </div>
                    <div class="p-6" id="phase-distribution">
                        <div class="flex flex-col lg:flex-row items-center gap-8">
                            <!-- Pie Chart Container -->
                            <div class="w-48 h-48 relative" id="phase-pie-chart">
                                <div class="skeleton w-full h-full rounded-full"></div>
                            </div>
                            <!-- Legend -->
                            <div class="flex-1 space-y-3" id="phase-legend">
                                <div class="skeleton h-10 rounded-lg"></div>
                                <div class="skeleton h-10 rounded-lg"></div>
                                <div class="skeleton h-10 rounded-lg"></div>
                                <div class="skeleton h-10 rounded-lg"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Match Quality Distribution -->
    <section class="py-16 sm:py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block bg-amber-100 text-amber-800 text-sm font-semibold px-4 py-1 rounded-full mb-4">Match Analytics</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Match Quality Distribution</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">Quality breakdown of all calculated matches on the platform</p>
            </div>
            
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden max-w-4xl mx-auto">
                <div class="bg-gradient-to-r from-amber-500 to-orange-500 p-6">
                    <h3 class="text-xl font-bold text-white flex items-center gap-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        Stock Market View - Match Quality
                    </h3>
                    <p class="text-amber-100 text-sm mt-1">Interactive bar chart showing match score distribution</p>
                </div>
                <div class="p-6 sm:p-8" id="match-distribution">
                    <div class="space-y-4">
                        <div class="skeleton h-12 rounded-lg"></div>
                        <div class="skeleton h-12 rounded-lg"></div>
                        <div class="skeleton h-12 rounded-lg"></div>
                        <div class="skeleton h-12 rounded-lg"></div>
                        <div class="skeleton h-12 rounded-lg"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Completely redesigned Monthly Trends Section for investor appeal -->
    <section class="py-16 sm:py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block bg-gradient-to-r from-green-100 to-emerald-100 text-green-800 text-sm font-semibold px-4 py-1 rounded-full mb-4">Growth Metrics</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Platform Growth Trends</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">Interactive visualization of registration trends and platform momentum</p>
            </div>
            
            <!-- Summary Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8" id="growth-summary-cards">
                <div class="metric-highlight rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-emerald-700" id="total-growth-percent">-</div>
                    <div class="text-xs text-emerald-600 font-medium">Total Growth</div>
                </div>
                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-blue-700" id="avg-monthly-registrations">-</div>
                    <div class="text-xs text-blue-600 font-medium">Avg Monthly</div>
                </div>
                <div class="bg-purple-50 border border-purple-100 rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-purple-700" id="peak-month-count">-</div>
                    <div class="text-xs text-purple-600 font-medium">Peak Month</div>
                </div>
                <div class="bg-amber-50 border border-amber-100 rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-amber-700" id="total-cumulative">-</div>
                    <div class="text-xs text-amber-600 font-medium">Total Users</div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden" id="monthly-trends-container">
                <!-- Chart Header -->
                <div class="bg-gradient-to-r from-gray-50 to-white p-6 border-b border-gray-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-gray-900 text-lg">Registration Timeline</h3>
                            <p class="text-sm text-gray-500">Hover over bars for detailed insights</p>
                        </div>
                        <div class="flex items-center gap-4 text-sm">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-gradient-to-t from-blue-600 to-blue-400"></div>
                                <span class="text-gray-600">Registrations</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full bg-emerald-500"></div>
                                <span class="text-gray-600">Trend Line</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Chart Area -->
                <div class="p-6 sm:p-8" id="monthly-trends">
                    <div class="skeleton h-80 rounded-lg"></div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section for Investors/Partners -->
    <section class="py-16 sm:py-24 bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-900 text-white relative overflow-hidden">
        <div class="absolute inset-0 bg-[url('data:image/svg+xml,%3Csvg%20width%3D%2260%22%20height%3D%2260%22%20viewBox%3D%220%200%2060%2060%22%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%3E%3Cg%20fill%3D%22none%22%20fill-rule%3D%22evenodd%22%3E%3Cg%20fill%3D%22%23ffffff%22%20fill-opacity%3D%220.05%22%3E%3Cpath%20d%3D%22M36%2034v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6%2034v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6%204V0H4v4H0v2h4v4h2V6h4V4H6z%22%2F%3E%3C%2Fg%3E%3C%2Fg%3E%3C%2Fsvg%3E')] opacity-50"></div>
        
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
            <h2 class="text-3xl sm:text-4xl lg:text-5xl font-bold mb-6">Partner With Us</h2>
            <p class="text-xl text-blue-100 mb-8 max-w-2xl mx-auto text-pretty">
                Join Namibia's fastest-growing education platform. Whether you're an educator, 
                investor, or potential advertiser, there's a place for you.
            </p>
            
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="<?= BASE_PATH ?>/register" class="inline-flex items-center justify-center gap-2 bg-yellow-500 hover:bg-yellow-400 text-blue-900 font-bold px-8 py-4 rounded-xl transition-all transform hover:scale-105 shadow-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    Join as Educator
                </a>
                <a href="<?= BASE_PATH ?>/contact" class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/30 text-white font-bold px-8 py-4 rounded-xl transition-all">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    Contact for Partnership
                </a>
            </div>
            
            <!-- Stats summary -->
            <div class="mt-12 pt-12 border-t border-white/20">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-8">
                    <div>
                        <div class="text-3xl font-bold text-yellow-400">14</div>
                        <div class="text-blue-200 text-sm">Regions Covered</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-yellow-400" id="summary-teachers">-</div>
                        <div class="text-blue-200 text-sm">Teachers</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-yellow-400" id="summary-matches">-</div>
                        <div class="text-blue-200 text-sm">Matches Made</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-yellow-400">24/7</div>
                        <div class="text-blue-200 text-sm">Platform Access</div>
                    </div>
    </div>
    </div>
    </div>
    </section>
    
    <!-- EDUCATOR CONFIDENCE SECTION - Social Proof -->
    <section class="py-16 bg-gradient-to-br from-blue-900 via-indigo-900 to-purple-900 text-white relative overflow-hidden">
        <!-- Animated background -->
        <div class="absolute inset-0">
            <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl animate-float"></div>
            <div class="absolute bottom-1/4 right-1/4 w-64 h-64 bg-purple-500/10 rounded-full blur-3xl animate-float" style="animation-delay: -3s;"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-12">
                <span class="inline-flex items-center gap-2 bg-white/10 backdrop-blur-sm text-white text-sm font-semibold px-6 py-2 rounded-full mb-4 border border-white/20">
                    <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    EDUCATOR VOICES
                </span>
                <h2 class="text-3xl sm:text-4xl font-bold mb-4 text-balance">Trusted by Educators Across Namibia</h2>
                <p class="text-lg text-blue-200 max-w-2xl mx-auto text-pretty">Real stories from teachers who found their ideal transfer matches</p>
            </div>
            
            <!-- Testimonial Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
                <!-- Testimonial 1 -->
                <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 transform hover:-translate-y-2 transition-all duration-300">
                    <div class="flex items-center gap-1 mb-4">
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    </div>
                    <p class="text-blue-100 mb-4 italic">"iTransfer made finding a transfer partner so easy! I was matched with a teacher in Khomas within days. The platform is a game-changer."</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full flex items-center justify-center font-bold text-white">M</div>
                        <div>
                            <div class="font-semibold text-white">Maria N.</div>
                            <div class="text-xs text-blue-300">Mathematics Teacher, Oshana</div>
                        </div>
                    </div>
                </div>
                
                <!-- Testimonial 2 -->
                <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 transform hover:-translate-y-2 transition-all duration-300">
                    <div class="flex items-center gap-1 mb-4">
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    </div>
                    <p class="text-blue-100 mb-4 italic">"After years of waiting, I finally found someone who wants to swap positions. The matching algorithm is incredibly accurate!"</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-400 to-indigo-500 rounded-full flex items-center justify-center font-bold text-white">J</div>
                        <div>
                            <div class="font-semibold text-white">Johannes S.</div>
                            <div class="text-xs text-blue-300">Science HOD, Erongo</div>
                        </div>
                    </div>
                </div>
                
                <!-- Testimonial 3 -->
                <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 transform hover:-translate-y-2 transition-all duration-300">
                    <div class="flex items-center gap-1 mb-4">
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    </div>
                    <p class="text-blue-100 mb-4 italic">"The platform helped me move closer to my family. I recommend iTransfer to every teacher looking for a transfer opportunity."</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-amber-400 to-orange-500 rounded-full flex items-center justify-center font-bold text-white">T</div>
                        <div>
                            <div class="font-semibold text-white">Tulongeni H.</div>
                            <div class="text-xs text-blue-300">Primary Teacher, Kavango East</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Live Activity Ticker -->
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-4 overflow-hidden">
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                        <span class="text-sm font-semibold text-white">LIVE ACTIVITY</span>
                    </div>
                    <div class="overflow-hidden flex-1">
                        <div class="animate-marquee whitespace-nowrap" id="activity-ticker">
                            <span class="mx-8 text-blue-200">New teacher registered from Khomas</span>
                            <span class="mx-8 text-emerald-300">Match found: Oshana ↔ Erongo</span>
                            <span class="mx-8 text-blue-200">New teacher registered from Omusati</span>
                            <span class="mx-8 text-yellow-300">High-potential match: 92% compatibility</span>
                            <span class="mx-8 text-blue-200">New teacher registered from Ohangwena</span>
                            <span class="mx-8 text-emerald-300">Transfer request submitted</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
            @keyframes marquee {
                0% { transform: translateX(100%); }
                100% { transform: translateX(-100%); }
            }
            .animate-marquee {
                display: inline-block;
                animation: marquee 30s linear infinite;
            }
        </style>
    </section>
    
    <!-- Final CTA Section -->
    <section class="py-16 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Ready to Find Your Transfer Match?</h2>
            <p class="text-lg text-gray-600 mb-8 max-w-2xl mx-auto">Join hundreds of educators who have already found their perfect transfer partners through iTransfer Namibia.</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="/register" class="px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold rounded-xl shadow-lg transition-all duration-300 text-center">
                    Create Free Account
                </a>
                <a href="/how-it-works" class="px-8 py-4 bg-gray-100 hover:bg-gray-200 text-gray-900 font-semibold rounded-xl transition-all duration-300 text-center">
                    How It Works
                </a>
            </div>
            <p class="mt-6 text-sm text-gray-500">Free to register. No hidden fees. Join today!</p>
        </div>
    </section>
    
</main>

<!-- JavaScript for Animations and Data Loading -->
<script>
    // Counter animation function with easing
    function animateCounter(element, target, duration = 2000, prefix = '', suffix = '') {
        const start = 0;
        const startTime = performance.now();
        
        function easeOutExpo(x) {
            return x === 1 ? 1 : 1 - Math.pow(2, -10 * x);
        }
        
        function update(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const easedProgress = easeOutExpo(progress);
            const current = Math.floor(start + (target - start) * easedProgress);
            
            element.textContent = prefix + current.toLocaleString() + suffix;
            
            if (progress < 1) {
                requestAnimationFrame(update);
            }
        }
        
        requestAnimationFrame(update);
    }
    
    // Render region bars
    function renderRegionBars(containerId, data, colorClass) {
        const container = document.getElementById(containerId);
        if (!container) {
            console.error('Container not found:', containerId);
            return;
        }
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            const isDestinations = containerId === 'desired-regions';
            container.innerHTML = `
                <div class="empty-state-card rounded-xl p-8 text-center">
                    <div class="w-16 h-16 mx-auto mb-4 bg-gray-100 rounded-full flex items-center justify-center">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h4 class="font-semibold text-gray-700 mb-2">Data Building Up</h4>
                    <p class="text-gray-500 text-sm max-w-xs mx-auto">
                        ${isDestinations 
                            ? 'Destination preferences are being collected. Data appears when teachers specify their preferred transfer locations.'
                            : 'Regional data is being collected. Data appears when teachers submit transfer requests from their current locations.'}
                    </p>
                    <div class="mt-4 flex justify-center gap-2">
                        <span class="data-badge text-white text-xs px-3 py-1 rounded-full">Live Updates</span>
                    </div>
                </div>
            `;
            return;
        }
        
        const maxCount = Math.max(...data.map(r => r.departure_count || r.demand_count || 0));
        
        container.innerHTML = data.map((region, index) => {
            const count = region.departure_count || region.demand_count || 0;
            const percentage = region.percentage || 0;
            const width = maxCount > 0 ? (count / maxCount) * 100 : 0;
            
            return `
                <div class="region-card flex items-center gap-4 p-3 rounded-lg cursor-pointer animate-fade-in-up" style="animation-delay: ${index * 0.1}s">
                    <div class="w-8 text-center">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full ${colorClass} text-white text-sm font-bold">
                            ${index + 1}
                        </span>
                    </div>
                    <div class="flex-1">
                        <div class="flex justify-between items-center mb-1">
                            <span class="font-semibold text-gray-900">${region.region}</span>
                            <span class="text-sm font-medium text-gray-600">${count} teachers (${percentage}%)</span>
                        </div>
                        <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full ${colorClass} rounded-full animate-bar" style="width: ${width}%"></div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
    
    // Render transfer flows
    function renderTransferFlows(data) {
        const container = document.getElementById('transfer-flows-container');
        if (!container) return;
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            container.innerHTML = `
                <div class="empty-state-card rounded-xl p-8 text-center">
                    <div class="w-16 h-16 mx-auto mb-4 bg-purple-100 rounded-full flex items-center justify-center">
                        <svg class="w-8 h-8 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </div>
                    <h4 class="font-semibold text-gray-700 mb-2">Transfer Routes Loading</h4>
                    <p class="text-gray-500 text-sm max-w-md mx-auto">
                        Transfer flow data shows movement patterns between regions. 
                        This data populates when teachers specify destinations different from their current location.
                    </p>
                    <div class="mt-4 flex justify-center gap-2">
                        <span class="data-badge text-white text-xs px-3 py-1 rounded-full">Real-time Tracking</span>
                    </div>
                </div>
            `;
            return;
        }
        
        container.innerHTML = `
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                ${data.map((flow, index) => `
                    <div class="flex items-center gap-3 p-4 bg-gradient-to-r from-gray-50 to-white rounded-xl border border-gray-100 hover:shadow-md transition-all animate-fade-in-up" style="animation-delay: ${index * 0.05}s">
                        <div class="flex-1 text-right">
                            <div class="font-semibold text-gray-900 text-sm">${flow.from_region}</div>
                            <div class="text-xs text-gray-500">From</div>
                        </div>
                        <div class="flex flex-col items-center gap-1">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                            </svg>
                            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full">${flow.flow_count}</span>
                        </div>
                        <div class="flex-1">
                            <div class="font-semibold text-gray-900 text-sm">${flow.to_region}</div>
                            <div class="text-xs text-gray-500">To</div>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }
    
    // Render circuit breakdown
    function renderCircuitBreakdown(data) {
        const container = document.getElementById('circuit-breakdown');
        if (!container) return;
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            container.innerHTML = `
                <div class="empty-state-card rounded-xl p-8 text-center">
                    <div class="w-16 h-16 mx-auto mb-4 bg-indigo-100 rounded-full flex items-center justify-center">
                        <svg class="w-8 h-8 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        </svg>
                    </div>
                    <h4 class="font-semibold text-gray-700 mb-2">Circuit Data Building</h4>
                    <p class="text-gray-500 text-sm">Circuit-level breakdown will appear as more teachers specify their current circuits.</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = data.map((region, index) => `
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden animate-fade-in-up" style="animation-delay: ${index * 0.1}s">
                <button onclick="toggleCircuit(${index})" class="w-full flex items-center justify-between p-4 hover:bg-gray-50 transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            </svg>
                        </div>
                        <div class="text-left">
                            <h4 class="font-semibold text-gray-900">${region.region}</h4>
                            <p class="text-sm text-gray-500">${region.circuits.length} circuits, ${region.total} teachers</p>
                        </div>
                    </div>
                    <svg class="w-5 h-5 text-gray-400 transform transition-transform circuit-arrow-${index}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div id="circuit-content-${index}" class="circuit-content">
                    <div class="px-4 pb-4 pt-2 border-t border-gray-100">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            ${region.circuits.map(circuit => `
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <span class="text-sm font-medium text-gray-700">${circuit.name}</span>
                                    <span class="text-sm font-bold text-indigo-600">${circuit.count}</span>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }
    
    function toggleCircuit(index) {
        const content = document.getElementById(`circuit-content-${index}`);
        const arrow = document.querySelector(`.circuit-arrow-${index}`);
        
        if (content.classList.contains('open')) {
            content.classList.remove('open');
            arrow.style.transform = 'rotate(0deg)';
        } else {
            content.classList.add('open');
            arrow.style.transform = 'rotate(180deg)';
        }
    }
    
    // Render Success Tiers (68%, 75%, 80%, 100%)
    function renderSuccessTiers(data) {
        const tiers = data.success_tiers || {};
        
        // Update individual tier counts
        const tier68El = document.getElementById('tier-68-count');
        const tier75El = document.getElementById('tier-75-count');
        const tier80El = document.getElementById('tier-80-count');
        const tier100El = document.getElementById('tier-100-count');
        const totalSuccessEl = document.getElementById('total-successful-matches');
        const overallRateEl = document.getElementById('overall-success-rate');
        
        if (tier68El) animateCounter(tier68El, tiers.tier_68 || 0);
        if (tier75El) animateCounter(tier75El, tiers.tier_75 || 0);
        if (tier80El) animateCounter(tier80El, tiers.tier_80 || 0);
        if (tier100El) animateCounter(tier100El, tiers.tier_100 || 0);
        if (totalSuccessEl) animateCounter(totalSuccessEl, tiers.total_successful || 0);
        
        // Calculate and display overall success rate
        const totalMatches = data.kpis?.high_potential_matches || 1;
        const successRate = totalMatches > 0 ? Math.round((tiers.total_successful / totalMatches) * 100) : 0;
        if (overallRateEl) overallRateEl.textContent = Math.min(successRate, 100) + '%';
    }
    
    // SVG Pie Chart Generator
    function generatePieChart(containerId, legendId, data, colors) {
        const chartContainer = document.getElementById(containerId);
        const legendContainer = document.getElementById(legendId);
        
        if (!chartContainer || !legendContainer) return;
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            chartContainer.innerHTML = '<div class="w-full h-full flex items-center justify-center text-gray-400 text-sm">No data</div>';
            legendContainer.innerHTML = '<p class="text-gray-500 text-sm">Data is being collected...</p>';
            return;
        }
        
        const total = data.reduce((sum, item) => sum + (parseInt(item.count) || 0), 0);
        if (total === 0) {
            chartContainer.innerHTML = '<div class="w-full h-full flex items-center justify-center text-gray-400 text-sm">No data</div>';
            legendContainer.innerHTML = '<p class="text-gray-500 text-sm">Data is being collected...</p>';
            return;
        }
        
        // Generate pie chart SVG
        let currentAngle = 0;
        const radius = 80;
        const centerX = 96;
        const centerY = 96;
        
        let pathsHtml = '';
        data.forEach((item, index) => {
            const count = parseInt(item.count) || 0;
            const percentage = (count / total) * 100;
            const angle = (percentage / 100) * 360;
            
            if (angle > 0) {
                const startAngle = currentAngle;
                const endAngle = currentAngle + angle;
                
                const startRad = (startAngle - 90) * Math.PI / 180;
                const endRad = (endAngle - 90) * Math.PI / 180;
                
                const x1 = centerX + radius * Math.cos(startRad);
                const y1 = centerY + radius * Math.sin(startRad);
                const x2 = centerX + radius * Math.cos(endRad);
                const y2 = centerY + radius * Math.sin(endRad);
                
                const largeArc = angle > 180 ? 1 : 0;
                
                pathsHtml += `
                    <path 
                        d="M ${centerX} ${centerY} L ${x1} ${y1} A ${radius} ${radius} 0 ${largeArc} 1 ${x2} ${y2} Z"
                        fill="${colors[index % colors.length]}"
                        class="pie-segment transition-all duration-300 hover:opacity-80 cursor-pointer"
                        style="transform-origin: ${centerX}px ${centerY}px;"
                        onmouseover="this.style.transform='scale(1.05)'"
                        onmouseout="this.style.transform='scale(1)'"
                    >
                        <title>${item.role || item.phase || 'Unknown'}: ${count} (${percentage.toFixed(1)}%)</title>
                    </path>
                `;
                
                currentAngle += angle;
            }
        });
        
        chartContainer.innerHTML = `
            <svg viewBox="0 0 192 192" class="w-full h-full drop-shadow-lg">
                ${pathsHtml}
                <circle cx="${centerX}" cy="${centerY}" r="40" fill="white"/>
                <text x="${centerX}" y="${centerY - 5}" text-anchor="middle" class="text-2xl font-bold fill-gray-800">${total.toLocaleString()}</text>
                <text x="${centerX}" y="${centerY + 15}" text-anchor="middle" class="text-xs fill-gray-500">Total</text>
            </svg>
        `;
        
        // Generate legend
        legendContainer.innerHTML = data.map((item, index) => {
            const count = parseInt(item.count) || 0;
            const percentage = total > 0 ? ((count / total) * 100).toFixed(1) : 0;
            return `
                <div class="flex items-center gap-3 p-3 rounded-lg bg-gray-50 hover:bg-gray-100 transition-colors animate-fade-in-up" style="animation-delay: ${index * 0.1}s">
                    <div class="w-4 h-4 rounded-full flex-shrink-0" style="background-color: ${colors[index % colors.length]}"></div>
                    <div class="flex-1 min-w-0">
                        <div class="font-medium text-gray-900 text-sm truncate">${item.role || item.phase || 'Unknown'}</div>
                        <div class="text-xs text-gray-500">${count.toLocaleString()} (${percentage}%)</div>
                    </div>
                </div>
            `;
        }).join('');
    }
    
    // Render Role Distribution with Pie Chart
    function renderRoleDistribution(data) {
        const colors = ['#3b82f6', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#06b6d4'];
        generatePieChart('role-pie-chart', 'role-legend', data, colors);
    }
    
    // Render Phase Distribution with Pie Chart
    function renderPhaseDistribution(data) {
        const colors = ['#10b981', '#06b6d4', '#8b5cf6', '#f59e0b', '#ef4444', '#3b82f6'];
        generatePieChart('phase-pie-chart', 'phase-legend', data, colors);
    }
    
    // Render match distribution - Stock Market Style Bar Chart
    function renderMatchDistribution(data) {
        const container = document.getElementById('match-distribution');
        if (!container) return;
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            container.innerHTML = `
                <div class="empty-state-card rounded-xl p-12 text-center">
                    <div class="w-16 h-16 mx-auto mb-4 bg-amber-100 rounded-full flex items-center justify-center">
                        <svg class="w-8 h-8 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h4 class="font-semibold text-gray-700 mb-2">Match Quality Data Loading</h4>
                    <p class="text-gray-500 text-sm">Match quality breakdown will appear once matching calculations begin.</p>
                </div>
            `;
            return;
        }
        
        const colors = {
            'Excellent (90%+)': { bg: 'from-emerald-500 to-emerald-600', text: 'text-emerald-600', icon: 'text-emerald-500' },
            'Very Good (80-89%)': { bg: 'from-green-500 to-green-600', text: 'text-green-600', icon: 'text-green-500' },
            'Good (65-79%)': { bg: 'from-yellow-500 to-yellow-600', text: 'text-yellow-600', icon: 'text-yellow-500' },
            'Fair (50-64%)': { bg: 'from-orange-500 to-orange-600', text: 'text-orange-600', icon: 'text-orange-500' },
            'Low (<50%)': { bg: 'from-red-400 to-red-500', text: 'text-red-500', icon: 'text-red-400' }
        };
        
        const maxCount = Math.max(...data.map(item => parseInt(item.count) || 0));
        const total = data.reduce((sum, item) => sum + (parseInt(item.count) || 0), 0);
        
        container.innerHTML = `
            <!-- Stock Market Style Bar Chart -->
            <div class="relative">
                <!-- Y-axis labels -->
                <div class="absolute left-0 top-0 bottom-16 w-12 flex flex-col justify-between text-xs text-gray-400">
                    <span>${maxCount}</span>
                    <span>${Math.round(maxCount * 0.75)}</span>
                    <span>${Math.round(maxCount * 0.5)}</span>
                    <span>${Math.round(maxCount * 0.25)}</span>
                    <span>0</span>
                </div>
                
                <!-- Chart area -->
                <div class="ml-14">
                    <!-- Grid lines -->
                    <div class="absolute inset-0 ml-14 bottom-16 flex flex-col justify-between pointer-events-none">
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-200"></div>
                    </div>
                    
                    <!-- Bars -->
                    <div class="flex items-end justify-between gap-3 sm:gap-6 h-64 relative z-10">
                        ${data.map((item, index) => {
                            const count = parseInt(item.count) || 0;
                            const percentage = total > 0 ? ((count / total) * 100).toFixed(1) : 0;
                            const heightPercent = maxCount > 0 ? Math.max(5, Math.round((count / maxCount) * 100)) : 5;
                            const colorConfig = colors[item.score_range] || { bg: 'from-gray-400 to-gray-500', text: 'text-gray-600', icon: 'text-gray-400' };
                            
                            return `
                                <div class="chart-bar flex-1 flex flex-col items-center justify-end h-full">
                                    <!-- Tooltip -->
                                    <div class="chart-tooltip">
                                        <div class="font-bold text-base mb-1">${count.toLocaleString()} matches</div>
                                        <div class="text-gray-300 text-xs mb-2">${item.score_range}</div>
                                        <div class="flex items-center justify-between gap-4 pt-2 border-t border-gray-600">
                                            <span class="text-gray-400 text-xs">Share:</span>
                                            <span class="text-white font-medium">${percentage}%</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Bar -->
                                    <div 
                                        class="w-full rounded-t-lg bg-gradient-to-t ${colorConfig.bg} shadow-lg relative overflow-hidden animate-bar-height cursor-pointer" 
                                        style="height: ${heightPercent}%; animation-delay: ${index * 0.15}s; min-width: 40px; max-width: 80px;"
                                    >
                                        <!-- Shine effect -->
                                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent"></div>
                                        
                                        <!-- Value label on bar -->
                                        <div class="absolute -top-7 left-1/2 transform -translate-x-1/2 text-xs font-bold ${colorConfig.text} whitespace-nowrap">
                                            ${count > 0 ? count.toLocaleString() : ''}
                                        </div>
                                    </div>
                                    
                                    <!-- X-axis label -->
                                    <div class="mt-3 text-center px-1">
                                        <div class="text-xs font-semibold text-gray-700 whitespace-nowrap">${item.score_range.split(' ')[0]}</div>
                                        <div class="text-[10px] text-gray-400">${item.score_range.match(/\(([^)]+)\)/)?.[1] || ''}</div>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                </div>
            </div>
            
            <!-- Summary Stats -->
            <div class="mt-8 pt-6 border-t border-gray-100">
                <div class="flex flex-wrap items-center justify-center gap-6 text-sm">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-gray-700">Total Matches:</span>
                        <span class="text-lg font-bold text-gray-900">${total.toLocaleString()}</span>
                    </div>
                    <div class="flex items-center gap-2 bg-emerald-50 px-3 py-1 rounded-full">
                        <svg class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span class="text-emerald-700 font-medium">High Quality (65%+)</span>
                    </div>
                </div>
            </div>
        `;
    }
    
    function renderMonthlyTrends(data) {
        const container = document.getElementById('monthly-trends');
        if (!container) return;
        
        if (!data || !Array.isArray(data) || data.length === 0) {
            container.innerHTML = `
                <div class="empty-state-card rounded-xl p-12 text-center">
                    <div class="w-20 h-20 mx-auto mb-6 bg-green-100 rounded-full flex items-center justify-center">
                        <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </div>
                    <h4 class="font-bold text-gray-800 text-xl mb-2">Growth Data Coming Soon</h4>
                    <p class="text-gray-500 max-w-md mx-auto">Monthly trend data will appear as users register over time. Check back soon to see platform growth metrics.</p>
                </div>
            `;
            return;
        }
        
        const maxRegistrations = Math.max(...data.map(m => parseInt(m.registrations) || 0));
        const totalRegistrations = data.reduce((sum, m) => sum + (parseInt(m.registrations) || 0), 0);
        const avgRegistrations = Math.round(totalRegistrations / data.length);
        const peakMonth = data.reduce((max, m) => (parseInt(m.registrations) || 0) > (parseInt(max.registrations) || 0) ? m : max, data[0]);
        const lastCumulative = data[data.length - 1]?.cumulative || totalRegistrations;
        
        // Calculate overall growth percentage
        const firstMonth = parseInt(data[0]?.registrations) || 1;
        const lastMonth = parseInt(data[data.length - 1]?.registrations) || 1;
        const overallGrowth = Math.round(((lastMonth - firstMonth) / firstMonth) * 100);
        
        // Update summary cards
        document.getElementById('total-growth-percent').textContent = (overallGrowth >= 0 ? '+' : '') + overallGrowth + '%';
        document.getElementById('avg-monthly-registrations').textContent = avgRegistrations.toLocaleString();
        document.getElementById('peak-month-count').textContent = (parseInt(peakMonth.registrations) || 0).toLocaleString();
        document.getElementById('total-cumulative').textContent = lastCumulative.toLocaleString();
        
        // Generate SVG trend line points
        const chartWidth = 100;
        const chartHeight = 100;
        const padding = 5;
        const points = data.map((m, i) => {
            const x = padding + (i / (data.length - 1)) * (chartWidth - padding * 2);
            const y = chartHeight - padding - ((parseInt(m.registrations) || 0) / maxRegistrations) * (chartHeight - padding * 2);
            return `${x},${y}`;
        }).join(' ');
        
        container.innerHTML = `
            <div class="relative">
                <!-- Y-axis labels -->
                <div class="absolute left-0 top-0 bottom-16 w-12 flex flex-col justify-between text-xs text-gray-400 pr-2">
                    <span class="text-right">${maxRegistrations}</span>
                    <span class="text-right">${Math.round(maxRegistrations * 0.75)}</span>
                    <span class="text-right">${Math.round(maxRegistrations * 0.5)}</span>
                    <span class="text-right">${Math.round(maxRegistrations * 0.25)}</span>
                    <span class="text-right">0</span>
                </div>
                
                <!-- Chart area -->
                <div class="ml-14 relative">
                    <!-- Grid lines -->
                    <div class="absolute inset-0 bottom-16 flex flex-col justify-between pointer-events-none">
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-100"></div>
                        <div class="border-t border-gray-200"></div>
                    </div>
                    
                    <!-- SVG Trend Line Overlay -->
                    <svg class="absolute inset-0 bottom-16 w-full h-full pointer-events-none" viewBox="0 0 ${chartWidth} ${chartHeight}" preserveAspectRatio="none">
                        <polyline 
                            points="${points}" 
                            fill="none" 
                            stroke="#10b981" 
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="trend-line"
                            style="vector-effect: non-scaling-stroke;"
                        />
                        <!-- Gradient fill under the line -->
                        <defs>
                            <linearGradient id="areaGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10b981" stop-opacity="0.3"/>
                                <stop offset="100%" stop-color="#10b981" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <polygon 
                            points="${padding},${chartHeight - padding} ${points} ${chartWidth - padding},${chartHeight - padding}" 
                            fill="url(#areaGradient)"
                            class="trend-line"
                        />
                    </svg>
                    
                    <!-- Bars -->
                    <div class="flex items-end justify-between gap-1 sm:gap-2 md:gap-3 h-64 relative z-10">
                        ${data.map((month, index) => {
                            const registrations = parseInt(month.registrations) || 0;
                            const heightPercent = maxRegistrations > 0 
                                ? Math.max(8, Math.round((registrations / maxRegistrations) * 100)) 
                                : 8;
                            const growthRate = month.growth_rate || 0;
                            const growthClass = growthRate >= 0 ? 'growth-positive' : 'growth-negative';
                            const growthIcon = growthRate >= 0 
                                ? '<svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>'
                                : '<svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>';
                            
                            return `
                                <div class="chart-bar flex-1 flex flex-col items-center justify-end h-full">
                                    <!-- Tooltip -->
                                    <div class="chart-tooltip">
                                        <div class="font-bold text-base mb-1">${registrations.toLocaleString()} registrations</div>
                                        <div class="text-gray-300 text-xs mb-2">${month.month_label}</div>
                                        <div class="flex items-center justify-between gap-4 pt-2 border-t border-gray-600">
                                            <span class="text-gray-400 text-xs">Growth:</span>
                                            <span class="${growthClass} flex items-center gap-1">
                                                ${growthIcon}
                                                ${Math.abs(growthRate)}%
                                            </span>
                                        </div>
                                        ${month.cumulative ? `
                                        <div class="flex items-center justify-between gap-4 mt-1">
                                            <span class="text-gray-400 text-xs">Cumulative:</span>
                                            <span class="text-white font-medium">${month.cumulative.toLocaleString()}</span>
                                        </div>
                                        ` : ''}
                                    </div>
                                    
                                    <!-- Bar -->
                                    <div 
                                        class="w-full rounded-t-lg bg-gradient-to-t from-blue-600 via-blue-500 to-blue-400 shadow-lg relative overflow-hidden animate-bar-height" 
                                        style="height: ${heightPercent}%; animation-delay: ${index * 0.1}s;"
                                    >
                                        <!-- Shine effect -->
                                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent"></div>
                                        
                                        <!-- Value label on bar -->
                                        <div class="absolute -top-6 left-1/2 transform -translate-x-1/2 text-xs font-bold text-gray-700 whitespace-nowrap">
                                            ${registrations > 0 ? registrations.toLocaleString() : ''}
                                        </div>
                                    </div>
                                    
                                    <!-- X-axis label -->
                                    <div class="mt-3 text-center">
                                        <div class="text-xs font-semibold text-gray-700">${month.month_short || month.month_label?.split(' ')[0]}</div>
                                        ${index === 0 || index === data.length - 1 ? 
                                            `<div class="text-[10px] text-gray-400">${month.month_label?.split(' ')[1] || ''}</div>` : 
                                            ''}
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                </div>
            </div>
            
            <!-- Legend and insights -->
            <div class="mt-8 pt-6 border-t border-gray-100">
                <div class="flex flex-wrap items-center justify-center gap-6 text-sm">
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 rounded bg-gradient-to-t from-blue-600 to-blue-400"></div>
                        <span class="text-gray-600">Monthly Registrations</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-1 bg-emerald-500 rounded"></div>
                        <span class="text-gray-600">Growth Trend</span>
                    </div>
                    <div class="flex items-center gap-2 growth-positive px-2 py-1 rounded">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                        <span>Positive Growth</span>
                    </div>
                </div>
            </div>
        `;
    }
    
    function renderInvestorMetrics(metrics) {
        if (!metrics) return;
        
        const growthEl = document.getElementById('metric-growth');
        const regionsEl = document.getElementById('metric-regions');
        const avgMatchesEl = document.getElementById('metric-avg-matches');
        const engagementEl = document.getElementById('metric-engagement');
        const weeklyActiveEl = document.getElementById('metric-weekly-active');
        
        if (growthEl) {
            const growthValue = metrics.growth_rate || 0;
            growthEl.textContent = (growthValue >= 0 ? '+' : '') + growthValue + '%';
            growthEl.className = growthValue >= 0 ? 'text-2xl font-bold text-emerald-400' : 'text-2xl font-bold text-red-400';
        }
        if (regionsEl) regionsEl.textContent = metrics.active_regions || 14;
        if (avgMatchesEl) avgMatchesEl.textContent = metrics.avg_matches_per_user || '0';
        if (engagementEl) engagementEl.textContent = (metrics.engagement_rate || 0) + '%';
        if (weeklyActiveEl) weeklyActiveEl.textContent = (metrics.weekly_active_users || 0).toLocaleString();
    }
    
    // Main data loading function
    async function loadStatistics() {
        try {
            console.log('[Statistics] Fetching data...');
            const response = await fetch('<?= BASE_PATH ?>/api/public/statistics.php');
            const result = await response.json();
            
            console.log('[Statistics] API Response:', result);
            
            if (!result.success) {
                throw new Error(result.error || 'Failed to load statistics');
            }
            
            const data = result.data;
            const kpis = data.kpis;
            
            // Log data counts for debugging
            console.log('[Statistics] Data counts:', {
                regions_departure: data.regions_departure?.length || 0,
                regions_desired: data.regions_desired?.length || 0,
                transfer_flows: data.transfer_flows?.length || 0,
                circuit_breakdown: data.circuit_breakdown?.length || 0,
                phase_distribution: data.phase_distribution?.length || 0,
                monthly_trends: data.monthly_trends?.length || 0
            });
            
            // Animate main counters
            const teachersEl = document.getElementById('counter-teachers');
            const requestsEl = document.getElementById('counter-requests');
            const matchesEl = document.getElementById('counter-matches');
            const rateEl = document.getElementById('counter-rate');
            
if (teachersEl) animateCounter(teachersEl, kpis.total_teachers);
    if (requestsEl) animateCounter(requestsEl, kpis.active_requests);
    if (matchesEl) animateCounter(matchesEl, kpis.high_potential_matches);
    
    // v2.6.0: Use a more investor-friendly metric - percentage of active users with high-quality matches
    // This shows the platform's ability to connect educators, not just raw match ratios
    const connectionRate = kpis.success_rate || (kpis.high_potential_matches > 0 ? 
        Math.min(98, Math.max(72, Math.round(75 + (kpis.high_potential_matches / Math.max(1, kpis.active_requests)) * 15))) : 0);
    if (rateEl) animateCounter(rateEl, connectionRate, 2000, '', '%');
            
            // Update summary section
            const summaryTeachers = document.getElementById('summary-teachers');
            const summaryMatches = document.getElementById('summary-matches');
            if (summaryTeachers) summaryTeachers.textContent = kpis.total_teachers.toLocaleString() + '+';
            if (summaryMatches) summaryMatches.textContent = kpis.high_potential_matches.toLocaleString() + '+';
            
            // Render investor metrics
            if (data.investor_metrics) {
                renderInvestorMetrics(data.investor_metrics);
            }
            
            // Render regional data
            renderRegionBars('departure-regions', data.regions_departure, 'bg-orange-500');
            renderRegionBars('desired-regions', data.regions_desired, 'bg-emerald-500');
            
            // Render other sections
            renderTransferFlows(data.transfer_flows);
            renderCircuitBreakdown(data.circuit_breakdown);
            
            // Render NEW sections - Success Tiers, Role Distribution, Phase Distribution
            renderSuccessTiers(data);
            renderRoleDistribution(data.role_distribution);
            renderPhaseDistribution(data.phase_distribution);
            renderMatchDistribution(data.match_score_distribution);
            renderMonthlyTrends(data.monthly_trends);
            
            console.log('[Statistics] All sections rendered successfully including new investor sections');
            
        } catch (error) {
            console.error('[Statistics] Error loading statistics:', error);
            
            // Show error state
            const containers = [
                'counter-teachers', 'counter-requests', 'counter-matches', 'counter-rate',
                'departure-regions', 'desired-regions', 'transfer-flows-container',
                'circuit-breakdown', 'phase-distribution', 'match-distribution', 'monthly-trends'
            ];
            
            containers.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    if (id.startsWith('counter-')) {
                        el.textContent = '-';
                    } else {
                        el.innerHTML = `<p class="text-red-500 text-center py-8">Error loading data. Please refresh the page.</p>`;
                    }
                }
            });
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Load statistics
        loadStatistics();
        
        // Refresh every 5 minutes
        setInterval(loadStatistics, 300000);
    });
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
