<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Match Found - Upgrade to View</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f3f4f6;">
    <table role="presentation" style="width: 100%; border-collapse: collapse; background-color: #f3f4f6;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" style="max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 16px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="padding: 32px 32px 24px; text-align: center; background: linear-gradient(135deg, #f97316 0%, #fb923c 100%); border-radius: 16px 16px 0 0;">
                            <div style="background-color: rgba(255, 255, 255, 0.2); width: 64px; height: 64px; border-radius: 50%; margin: 0 auto 16px; display: flex; align-items: center; justify-center;">
                                <span style="font-size: 32px;">🔔</span>
                            </div>
                            <h1 style="margin: 0; font-size: 28px; font-weight: 800; color: #ffffff; line-height: 1.2;">
                                New Transfer Match Found!
                            </h1>
                            <p style="margin: 8px 0 0; font-size: 16px; color: rgba(255, 255, 255, 0.95);">
                                Posted <?php echo htmlspecialchars($data['time_posted'] ?? 'recently'); ?> ⚡
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 32px;">
                            <p style="margin: 0 0 24px; font-size: 16px; color: #374151; line-height: 1.6;">
                                Hi <strong><?php echo htmlspecialchars($data['name']); ?></strong>,
                            </p>
                            
                            <p style="margin: 0 0 24px; font-size: 16px; color: #374151; line-height: 1.6;">
                                Great news! We found a <strong><?php echo htmlspecialchars($data['match_quality'] ?? 'Perfect'); ?> Match</strong> for your transfer request with a <strong><?php echo htmlspecialchars($data['match_score']); ?>% compatibility score</strong>.
                            </p>
                            
                            <!-- Teaser Match Card -->
                            <table role="presentation" style="width: 100%; border-collapse: collapse; background: linear-gradient(135deg, #1e293b 0%, #334155 100%); border-radius: 12px; margin: 24px 0; border: 2px solid #f97316;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <div style="background-color: rgba(249, 115, 22, 0.1); border-left: 4px solid #f97316; padding: 16px; border-radius: 8px; margin-bottom: 16px;">
                                            <p style="margin: 0; font-size: 12px; color: #fb923c; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                                                Match Preview
                                            </p>
                                        </div>
                                        
                                        <table role="presentation" style="width: 100%; border-collapse: collapse;">
                                            <tr>
                                                <td style="padding: 8px 0; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                                                    <p style="margin: 0; font-size: 12px; color: #94a3b8; font-weight: 600;">REGION</p>
                                                    <p style="margin: 4px 0 0; font-size: 16px; color: #ffffff; font-weight: 700;">
                                                        📍 <?php echo htmlspecialchars($data['match_region']); ?>
                                                    </p>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 8px 0; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                                                    <p style="margin: 0; font-size: 12px; color: #94a3b8; font-weight: 600;">CIRCUIT</p>
                                                    <p style="margin: 4px 0 0; font-size: 16px; color: #64748b; font-style: italic;">
                                                        🔒 <?php echo htmlspecialchars($data['match_circuit'] ?? '●●●●●●'); ?>
                                                    </p>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 8px 0;">
                                                    <p style="margin: 0; font-size: 12px; color: #94a3b8; font-weight: 600;">SCHOOL</p>
                                                    <p style="margin: 4px 0 0; font-size: 16px; color: #64748b; font-style: italic;">
                                                        🔒 <?php echo htmlspecialchars($data['match_school'] ?? '●●●●●●●●●●'); ?>
                                                    </p>
                                                </td>
                                            </tr>
                                        </table>
                                        
                                        <div style="background-color: rgba(249, 115, 22, 0.2); border-radius: 8px; padding: 16px; margin-top: 16px; text-align: center;">
                                            <p style="margin: 0; font-size: 14px; color: #fed7aa; line-height: 1.5;">
                                                <strong>🔐 Upgrade to unlock:</strong><br>
                                                Teacher name • School details • Subjects • Direct messaging
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Urgency Message -->
                            <div style="background-color: #fef3c7; border-left: 4px solid #f59e0b; padding: 16px; border-radius: 8px; margin: 24px 0;">
                                <p style="margin: 0; font-size: 14px; color: #92400e; font-weight: 600;">
                                    ⚠️ <strong>Act fast!</strong> This teacher posted their request <?php echo htmlspecialchars($data['time_posted'] ?? 'recently'); ?>. Other teachers are seeing this match too.
                                </p>
                            </div>
                            
                            <!-- CTA Button -->
                            <table role="presentation" style="width: 100%; border-collapse: collapse; margin: 32px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="<?php echo htmlspecialchars($data['upgrade_url']); ?>" style="display: inline-block; background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 12px; font-weight: 700; font-size: 16px; box-shadow: 0 4px 12px rgba(249, 115, 22, 0.4);">
                                            🔓 Unlock Match for N$100
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Pricing Info -->
                            <div style="background-color: #f9fafb; border-radius: 12px; padding: 20px; margin: 24px 0;">
                                <p style="margin: 0 0 12px; font-size: 14px; color: #1f2937; font-weight: 700; text-align: center;">
                                    Standard Plan Benefits:
                                </p>
                                <table role="presentation" style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        <td style="padding: 6px 0;">
                                            <p style="margin: 0; font-size: 14px; color: #374151;">✅ Unlimited match views</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0;">
                                            <p style="margin: 0; font-size: 14px; color: #374151;">✅ Direct messaging</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0;">
                                            <p style="margin: 0; font-size: 14px; color: #374151;">✅ Priority matching</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0;">
                                            <p style="margin: 0; font-size: 14px; color: #374151;">✅ 5 active transfer requests</p>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin: 16px 0 0; font-size: 18px; color: #f97316; font-weight: 800; text-align: center;">
                                    Only N$100 for Standard Plan
                                </p>
                            </div>
                            
                            <p style="margin: 24px 0 0; font-size: 14px; color: #6b7280; line-height: 1.6; text-align: center;">
                                Don't miss out on this opportunity to connect before someone else does!
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="padding: 24px 32px; background-color: #f9fafb; border-radius: 0 0 16px 16px; text-align: center;">
                            <p style="margin: 0 0 8px; font-size: 13px; color: #6b7280;">
                                <a href="<?php echo htmlspecialchars($data['view_url']); ?>" style="color: #f97316; text-decoration: none; font-weight: 600;">View All Matches</a> • 
                                <a href="https://itransfernamibia.com/dashboard/settings" style="color: #6b7280; text-decoration: none;">Settings</a>
                            </p>
                            <p style="margin: 0; font-size: 12px; color: #9ca3af;">
                                © 2025 iTransfer Namibia. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
