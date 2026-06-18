<?php
/**
 * Plan Downgrade Email Template
 */
$userName = $data['user_name'] ?? 'Valued User';
$oldPlan = $data['old_plan'] ?? 'Premium';
$newPlan = $data['new_plan'] ?? 'Free';
$newPrice = $data['new_price'] ?? 'N$0';
$notes = $data['notes'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan Changed - iTransfer Namibia</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #64748b 0%, #475569 100%); padding: 40px; text-align: center;">
                            <h1 style="color: #ffffff; font-size: 28px; margin: 0; font-weight: 700;">Plan Changed</h1>
                            <p style="color: #e2e8f0; margin: 10px 0 0; font-size: 16px;">Your subscription has been updated</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="color: #334155; font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                                Dear <strong><?= htmlspecialchars($userName) ?></strong>,
                            </p>
                            
                            <p style="color: #334155; font-size: 16px; line-height: 1.6; margin: 0 0 30px;">
                                Your iTransfer Namibia subscription has been changed from <strong><?= htmlspecialchars($oldPlan) ?></strong> to <strong><?= htmlspecialchars($newPlan) ?></strong>.
                            </p>
                            
                            <!-- Plan Details Box -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; border-radius: 12px; padding: 24px; margin-bottom: 30px;">
                                <tr>
                                    <td>
                                        <h3 style="color: #475569; font-size: 18px; margin: 0 0 15px;">Your Current Plan</h3>
                                        <table width="100%" cellpadding="8" cellspacing="0">
                                            <tr>
                                                <td style="color: #64748b; font-size: 14px;">Plan:</td>
                                                <td style="color: #1e293b; font-size: 14px; font-weight: 600;"><?= htmlspecialchars($newPlan) ?></td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-size: 14px;">Price:</td>
                                                <td style="color: #1e293b; font-size: 14px; font-weight: 600;"><?= htmlspecialchars($newPrice) ?>/month</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <?php if ($notes): ?>
                            <p style="color: #475569; font-size: 14px; background-color: #fef9c3; padding: 16px; border-radius: 8px; margin-bottom: 30px;">
                                <strong>Note:</strong> <?= htmlspecialchars($notes) ?>
                            </p>
                            <?php endif; ?>
                            
                            <p style="color: #475569; font-size: 14px; line-height: 1.6; margin: 0 0 30px;">
                                You can upgrade your plan at any time to access more features and benefits.
                            </p>
                            
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center">
                                        <a href="<?= BASE_PATH ?>/dashboard/subscription" style="display: inline-block; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: #ffffff; text-decoration: none; font-weight: 600; font-size: 16px; padding: 14px 32px; border-radius: 12px;">
                                            View Upgrade Options
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f1f5f9; padding: 24px; text-align: center;">
                            <p style="color: #64748b; font-size: 14px; margin: 0;">
                                Questions? Contact us at support@itransfer.com.na
                            </p>
                            <p style="color: #94a3b8; font-size: 12px; margin: 10px 0 0;">
                                © <?= date('Y') ?> iTransfer Namibia. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
