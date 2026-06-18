<?php
/**
 * Email Template: Subscription Downgrade Confirmation
 * Sent when user downgrades their plan
 */
$name = $data['name'] ?? 'User';
$old_plan = $data['old_plan'] ?? 'Premium';
$new_plan = $data['new_plan'] ?? 'Standard';
$effective_date = $data['effective_date'] ?? date('F j, Y');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Updated</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1e3a8a 0%, #3730a3 100%); padding: 40px; text-align: center;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 28px; font-weight: bold;">Subscription Updated</h1>
                            <p style="color: #bfdbfe; margin: 10px 0 0 0; font-size: 16px;">You Are Now on <?= htmlspecialchars($new_plan) ?></p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;">
                                Hello <strong><?= htmlspecialchars($name) ?></strong>,
                            </p>
                            
                            <p style="color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 30px 0;">
                                This email confirms that your subscription has been updated. You have been moved from <strong><?= htmlspecialchars($old_plan) ?></strong> to <strong><?= htmlspecialchars($new_plan) ?></strong>.
                            </p>
                            
                            <!-- Change Details Box -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border-radius: 12px; margin-bottom: 30px;">
                                <tr>
                                    <td style="padding: 24px;">
                                        <h3 style="color: #1e3a8a; margin: 0 0 16px 0; font-size: 18px;">Subscription Change Details</h3>
                                        <table width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Previous Plan:</td>
                                                <td style="color: #111827; font-size: 14px; padding: 8px 0; text-align: right;"><?= htmlspecialchars($old_plan) ?></td>
                                            </tr>
                                            <tr>
                                                <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">New Plan:</td>
                                                <td style="color: #1e3a8a; font-size: 14px; padding: 8px 0; text-align: right; font-weight: bold;"><?= htmlspecialchars($new_plan) ?></td>
                                            </tr>
                                            <tr>
                                                <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Effective Date:</td>
                                                <td style="color: #111827; font-size: 14px; padding: 8px 0; text-align: right;"><?= htmlspecialchars($effective_date) ?></td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <?php if (strtolower($new_plan) !== 'free'): ?>
                            <!-- Current Features -->
                            <h3 style="color: #1e3a8a; margin: 0 0 16px 0; font-size: 18px;">Your Current Features</h3>
                            <ul style="color: #374151; font-size: 14px; line-height: 1.8; margin: 0 0 30px 0; padding-left: 20px;">
                                <li>Unlimited profile views and messaging</li>
                                <li>Priority matching algorithm</li>
                                <li>Email notifications for new matches</li>
                            </ul>
                            <?php else: ?>
                            <!-- Improved messaging for free plan downgrade with upgrade encouragement -->
                            <div style="background-color: #fef3c7; border-left: 4px solid #f59e0b; padding: 16px; border-radius: 4px; margin-bottom: 30px;">
                                <p style="color: #92400e; font-size: 14px; line-height: 1.6; margin: 0;">
                                    <strong>Note:</strong> You are now on the Free plan with limited features (1 active transfer request). You can upgrade again anytime to unlock unlimited posts and premium features.
                                </p>
                            </div>
                            <?php endif; ?>
                            
                            <!-- CTA Button -->
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center">
                                        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/dashboard/subscription" style="display: inline-block; background: linear-gradient(135deg, #1e3a8a 0%, #3730a3 100%); color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 8px; font-weight: bold; font-size: 16px;">
                                            View Subscription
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
                                Want to upgrade? Visit the <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/dashboard/subscription" style="color: #1e3a8a; text-decoration: none;">subscription page</a> to explore our plans.
                            </p>
                            <p style="color: #9ca3af; font-size: 12px; margin: 0;">
                                &copy; <?= date('Y') ?> iTransfer Namibia. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
