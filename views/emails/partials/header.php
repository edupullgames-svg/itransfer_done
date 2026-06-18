<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iTransfer Namibia</title>
    <style>
        /* Reset and base styles */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333333;
            background-color: #f5f7fa;
        }
        
        /* Container */
        .email-wrapper {
            width: 100%;
            background-color: #f5f7fa;
            padding: 40px 20px;
        }
        
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        }
        
        /* Header with gradient */
        .email-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            padding: 30px 40px;
            text-align: center;
        }
        
        .logo {
            max-width: 180px;
            height: auto;
            margin-bottom: 10px;
        }
        
        .header-tagline {
            color: #ffffff;
            font-size: 14px;
            margin: 0;
            opacity: 0.95;
            font-weight: 300;
            letter-spacing: 0.5px;
        }
        
        /* Content area */
        .email-content {
            padding: 40px;
        }
        
        /* Typography */
        h1, h2, h3, h4 {
            color: #1e3a8a;
            margin-top: 0;
        }
        
        h2 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        p {
            font-size: 16px;
            line-height: 1.7;
            color: #4b5563;
            margin-bottom: 15px;
        }
        
        /* Buttons */
        .button {
            display: inline-block;
            padding: 14px 32px;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            margin-top: 20px;
            transition: transform 0.2s;
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.3);
        }
        
        .button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(59, 130, 246, 0.4);
        }
        
        /* Info boxes */
        .info-box {
            background: #f3f4f6;
            border-left: 4px solid #3b82f6;
            padding: 20px;
            margin: 25px 0;
            border-radius: 8px;
        }
        
        .success-box {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
        }
        
        .warning-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
        }
        
        .error-box {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
        }
        
        /* Table */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .info-table td {
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .info-table td:first-child {
            font-weight: 600;
            color: #374151;
            width: 40%;
        }
        
        .info-table td:last-child {
            color: #6b7280;
        }
        
        /* Lists */
        ul {
            padding-left: 25px;
            margin: 15px 0;
        }
        
        ul li {
            margin-bottom: 10px;
            color: #4b5563;
            line-height: 1.6;
        }
        
        /* Mobile responsive */
        @media only screen and (max-width: 600px) {
            .email-wrapper {
                padding: 20px 10px;
            }
            
            .email-header, .email-content {
                padding: 25px 20px;
            }
            
            h2 {
                font-size: 20px;
            }
            
            p {
                font-size: 14px;
            }
            
            .button {
                padding: 12px 24px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <img src="<?php echo $logoUrl ?? 'https://itransfernamibia.com/public/images/logo-white.png'; ?>" alt="iTransfer Namibia" class="logo">
                <p class="header-tagline">Connecting Teachers Across Namibia</p>
            </div>
            <div class="email-content">
