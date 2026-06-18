<?php
/**
 * Plan Upgrade Email Template
 */
$userName = $data['user_name'] ?? 'Valued User';
$oldPlan = $data['old_plan'] ?? 'Free';
$newPlan = $data['new_plan'] ?? 'Premium';
$newPrice = $data['new_price'] ?? 'N$200';
$expiryDate = $data['expiry_date'] ?? 'N/A';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan Upgraded - iTransfer Namibia</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); padding: 40px; text-align: center;">
                            <h1 style="color: #1e293b; font-size: 28px; margin: 0; font-weight: 700;">🎉 Plan Upgraded!</h1>
                            <p style="color: #1e293b; opacity: 0.9; margin: 10px 0 0; font-size: 16px;">Welcome to <?= htmlspecialchars($newPlan) ?></p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="color: #334155; font-size: 16px; line-height: 1.6; margin: 0 0 20px;">
                                Dear <strong><?= htmlspecialchars($userName) ?></strong>,
                            </p>
                            
                            <p style="color: #334155; font-size: 16px; line-height: 1.6; margin: 0 0 30px;">
                                Great news! Your iTransfer Namibia account has been upgraded from <strong><?= htmlspecialchars($oldPlan) ?></strong> to <strong><?= htmlspecialchars($newPlan) ?></strong>.
                            </p>
                            
                            <!-- Plan Details Box -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #fef3c7; border-radius: 12px; padding: 24px; margin-bottom: 30px;">
                                <tr>
                                    <td>
                                        <h3 style="color: #92400e; font-size: 18px; margin: 0 0 15px;">Your New Plan Details</h3>
                                        <table width="100%" cellpadding="8" cellspacing="0">
                                            <tr>
                                                <td style="color: #78350f; font-size: 14px;">Plan:</td>
                                                <td style="color: #1e293b; font-size: 14px; font-weight: 600;"><?= htmlspecialchars($newPlan) ?></td>
                                            </tr>
                                            <tr>
                                                <td style="color: #78350f; font-size: 14px;">Price:</td>
                                                <td style="color: #1e293b; font-size: 14px; font-weight: 600;"><?= htmlspecialchars($newPrice) ?>/month</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #78350f; font-size: 14px;">Valid Until:</td>
                                                <td style="color: #1e293b; font-size: 14px; font-weight: 600;"><?= htmlspecialchars($expiryDate) ?></td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <?php if ($newPlan === 'Premium'): ?>
                            <!-- Premium Features -->
                            <h3 style="color: #1e293b; font-size: 18px; margin: 0 0 15px;">Your Premium Benefits:</h3>
                            <ul style="color: #475569; font-size: 14px; line-height: 2; padding-left: 20px; margin: 0 0 30px;">
                                <li>✓ Unlimited transfer requests</li>
                                <li>✓ Unlimited messaging</li>
                                <li>✓ Priority matching algorithm</li>
                                <li>✓ Secure Escrow services</li>
                                <li>✓ Featured profile placement</li>
                                <li>✓ Dedicated support</li>
                            </ul>
                            <?php endif; ?>
                            
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center">
                                        <a href="<?= BASE_PATH ?>/dashboard" style="display: inline-block; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #1e293b; text-decoration: none; font-weight: 600; font-size: 16px; padding: 14px 32px; border-radius: 12px;">
                                            Go to Dashboard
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
                                Thank you for choosing iTransfer Namibia!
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
