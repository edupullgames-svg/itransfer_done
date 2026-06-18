<?php
/**
 * Email Template: Subscription Reactivated
 * Sent when admin reactivates a user's subscription
 */
$name = $name ?? $data['name'] ?? 'User';
$plan = $plan ?? $data['plan'] ?? 'Standard';
$end_date = $end_date ?? $data['end_date'] ?? date('F j, Y', strtotime('+30 days'));
$reactivated_by = $reactivated_by ?? $data['reactivated_by'] ?? 'Administrator';
$reactivated_at = $reactivated_at ?? $data['reactivated_at'] ?? date('F j, Y g:i A');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Reactivated</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); padding: 40px; text-align: center;">
                            <div style="width: 64px; height: 64px; background-color: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 16px; line-height: 64px;">
                                <span style="font-size: 32px;">&#10003;</span>
                            </div>
                            <h1 style="color: #ffffff; margin: 0; font-size: 28px; font-weight: bold;">Subscription Reactivated!</h1>
                            <p style="color: #a7f3d0; margin: 10px 0 0 0; font-size: 16px;">Your <?= htmlspecialchars($plan) ?> plan is now active</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;">
                                Hello <strong><?= htmlspecialchars($name) ?></strong>,
                            </p>
                            
                            <p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 30px 0;">
                                Great news! Your <strong><?= htmlspecialchars($plan) ?></strong> subscription has been reactivated. You now have full access to all the features included in your plan.
                            </p>
                            
                            <!-- Subscription Details Box -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #ecfdf5; border-radius: 12px; margin-bottom: 30px;">
                                <tr>
                                    <td style="padding: 24px;">
                                        <h3 style="color: #059669; margin: 0 0 16px 0; font-size: 18px;">Subscription Details</h3>
                                        <table width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plan:</td>
                                                <td style="color: #059669; font-size: 14px; padding: 8px 0; text-align: right; font-weight: bold;"><?= htmlspecialchars($plan) ?></td>
                                            </tr>
                                            <tr>
                                                <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Status:</td>
                                                <td style="color: #059669; font-size: 14px; padding: 8px 0; text-align: right;">
                                                    <span style="background-color: #d1fae5; color: #059669; padding: 4px 12px; border-radius: 12px; font-size: 12px;">Active</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Valid Until:</td>
                                                <td style="color: #111827; font-size: 14px; padding: 8px 0; text-align: right; font-weight: bold;"><?= htmlspecialchars($end_date) ?></td>
                                            </tr>
                                            <tr>
                                                <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Reactivated:</td>
                                                <td style="color: #111827; font-size: 14px; padding: 8px 0; text-align: right;"><?= htmlspecialchars($reactivated_at) ?></td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Features Reminder -->
                            <h3 style="color: #1f2937; margin: 0 0 16px 0; font-size: 18px;">What You Can Do Now</h3>
                            <ul style="color: #374151; font-size: 14px; line-height: 1.8; margin: 0 0 30px 0; padding-left: 20px;">
                                <li>Create transfer requests (<?= strtolower($plan) === 'premium' ? 'unlimited' : 'up to 5 active' ?>)</li>
                                <li>Access priority matching with other educators</li>
                                <li>Use in-app messaging to connect</li>
                                <?php if (strtolower($plan) === 'premium' || strtolower($plan) === 'ultimate'): ?>
                                <li>Secure escrow payment protection</li>
                                <li>Verified badge on your profile</li>
                                <li>Priority customer support</li>
                                <li>90-day request duration</li>
                                <?php else: ?>
                                <li>30-day request duration</li>
                                <?php endif; ?>
                            </ul>
                            
                            <!-- CTA Button -->
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center">
                                        <a href="<?= defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com' ?>/dashboard" style="display: inline-block; background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 8px; font-weight: bold; font-size: 16px;">
                                            Go to Dashboard
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; padding: 24px; text-align: center; border-top: 1px solid #e5e7eb;">
                            <p style="color: #6b7280; font-size: 14px; margin: 0 0 8px 0;">
                                Thank you for being a valued member of iTransfer Namibia!
                            </p>
                            <p style="color: #9ca3af; font-size: 12px; margin: 0;">
                                &copy; <?= date('Y') ?> iTransfer Namibia. All rights reserved.
                            </p>
                            <p style="color: #9ca3af; font-size: 12px; margin: 8px 0 0 0;">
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
