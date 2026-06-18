<?php
/**
 * Email Template: Free Plan Limit Reached
 * Sent when free user tries to post second transfer request
 */
$name = $data['name'] ?? 'User';
$subscriptionUrl = $data['subscription_url'] ?? (defined('BASE_URL') ? BASE_URL . '/dashboard/subscription' : '#');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upgrade Required</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1e40af 0%, #4f46e5 100%); padding: 40px; text-align: center;">
                            <h1 style="color: #ffffff; font-size: 24px; margin: 0;">Action Required</h1>
                            <p style="color: #bfdbfe; font-size: 14px; margin-top: 8px;">Upgrade to post more transfer requests</p>
                        </td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                                Hello <?= htmlspecialchars($name) ?>,
                            </p>
                            
                            <p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                                You have reached the <strong>Free plan limit</strong> of 1 active transfer request. To post more requests and access premium features, please upgrade your plan.
                            </p>
                            
                            <!-- Plan Options -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background: #f3f4f6; border-radius: 12px; padding: 24px; margin: 24px 0;">
                                <tr>
                                    <td style="padding: 24px;">
                                        <h3 style="color: #111827; font-size: 16px; margin: 0 0 16px;">Choose Your Plan:</h3>
                                        
                                        <!-- Standard -->
                                        <table width="100%" cellpadding="0" cellspacing="0" style="background: #ffffff; border: 2px solid #3b82f6; border-radius: 8px; margin-bottom: 12px;">
                                            <tr>
                                                <td style="padding: 16px;">
                                                    <table width="100%" cellpadding="0" cellspacing="0">
                                                        <tr>
                                                            <td>
                                                                <h4 style="color: #1e40af; font-size: 18px; margin: 0;">Standard</h4>
                                                                <p style="color: #6b7280; font-size: 13px; margin: 4px 0 0;">Unlimited posts, priority matching, messaging</p>
                                                            </td>
                                                            <td style="text-align: right;">
                                                                <span style="color: #1e40af; font-size: 20px; font-weight: bold;">N$100</span>
                                                                <span style="color: #6b7280; font-size: 12px;">/month</span>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                        
                                        <!-- Premium -->
                                        <table width="100%" cellpadding="0" cellspacing="0" style="background: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%); border: 2px solid #f59e0b; border-radius: 8px; position: relative;">
                                            <tr>
                                                <td style="padding: 16px;">
                                                    <table width="100%" cellpadding="0" cellspacing="0">
                                                        <tr>
                                                            <td colspan="2" style="padding-bottom: 8px;">
                                                                <span style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); color: #ffffff; font-size: 10px; font-weight: bold; padding: 4px 10px; border-radius: 12px;">BEST VALUE</span>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td>
                                                                <h4 style="color: #92400e; font-size: 18px; margin: 0;">Premium</h4>
                                                                <p style="color: #78350f; font-size: 13px; margin: 4px 0 0;">+ Escrow payments, verified badge, priority support</p>
                                                            </td>
                                                            <td style="text-align: right;">
                                                                <span style="color: #92400e; font-size: 20px; font-weight: bold;">N$200</span>
                                                                <span style="color: #78350f; font-size: 12px;">/month</span>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- CTA Button -->
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding: 32px 0;">
                                        <a href="<?= htmlspecialchars($subscriptionUrl) ?>" style="display: inline-block; background: linear-gradient(135deg, #3b82f6 0%, #4f46e5 100%); color: #ffffff; font-size: 16px; font-weight: bold; text-decoration: none; padding: 14px 32px; border-radius: 8px;">
                                            Upgrade Now
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="color: #6b7280; font-size: 14px; line-height: 1.6; margin: 0;">
                                After payment and approval by admin, your account will be upgraded instantly. You will receive a notification when your payment is verified.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background: #f9fafb; padding: 24px; text-align: center; border-top: 1px solid #e5e7eb;">
                            <p style="color: #6b7280; font-size: 12px; margin: 0;">
                                &copy; <?= date('Y') ?> iTransfer Namibia. All rights reserved.
                            </p>
                            <p style="color: #9ca3af; font-size: 11px; margin: 8px 0 0;">
                                Erf 1298, Ekuku, Omuve Street, Oshakati, Namibia
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
