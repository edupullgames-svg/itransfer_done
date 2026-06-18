<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; padding: 30px 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { background-color: #ffffff; padding: 30px; border: 1px solid #e5e7eb; border-top: none; }
        .warning-box { background-color: #fef2f2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; border-radius: 0 8px 8px 0; }
        .info-box { background-color: #f3f4f6; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .info-box table { width: 100%; }
        .info-box td { padding: 8px 0; }
        .info-box td:first-child { color: #6b7280; width: 40%; }
        .info-box td:last-child { font-weight: 600; }
        .button { display: inline-block; padding: 14px 28px; background-color: #dc2626; color: white !important; text-decoration: none; border-radius: 8px; font-weight: bold; margin-top: 10px; }
        .button:hover { background-color: #b91c1c; }
        .button-secondary { background-color: #6b7280; }
        .footer { background-color: #f9fafb; text-align: center; padding: 20px; font-size: 12px; color: #6b7280; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 10px 10px; }
        .features-lost { background-color: #fff7ed; border: 1px solid #fed7aa; padding: 15px; border-radius: 8px; margin: 20px 0; }
        .features-lost h4 { color: #c2410c; margin-top: 0; }
        .features-lost ul { margin: 0; padding-left: 20px; color: #9a3412; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Subscription Cancelled</h1>
        </div>
        <div class="content">
            <p>Dear <?= htmlspecialchars($name ?? 'User') ?>,</p>
            
            <div class="warning-box">
                <strong>Important Notice:</strong> Your <?= ucfirst(htmlspecialchars($plan ?? 'Premium')) ?> subscription has been cancelled and your account has been downgraded to the <strong>Free Plan</strong>.
            </div>
            
            <div class="info-box">
                <table>
                    <tr>
                        <td>Previous Plan:</td>
                        <td><?= ucfirst(htmlspecialchars($plan ?? 'Premium')) ?></td>
                    </tr>
                    <tr>
                        <td>New Plan:</td>
                        <td>Free</td>
                    </tr>
                    <tr>
                        <td>Cancelled By:</td>
                        <td><?= htmlspecialchars($cancelled_by ?? 'Administrator') ?></td>
                    </tr>
                    <tr>
                        <td>Cancelled On:</td>
                        <td><?= htmlspecialchars($cancelled_at ?? date('F j, Y g:i A')) ?></td>
                    </tr>
                    <?php if (!empty($reason) && $reason !== 'No specific reason provided'): ?>
                    <tr>
                        <td>Reason:</td>
                        <td><?= htmlspecialchars($reason) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <div class="features-lost">
                <h4>Features You No Longer Have Access To:</h4>
                <ul>
                    <li>Unlimited transfer requests (limited to 1 lifetime request)</li>
                    <li>Extended request duration (now 14 days instead of 30/90)</li>
                    <li>Priority matching with other educators</li>
                    <li>Full messaging capabilities</li>
                    <li>Featured placement in search results</li>
                </ul>
            </div>
            
            <p>If you believe this was done in error, please contact our support team immediately. You can also renew your subscription at any time to regain access to all premium features.</p>
            
            <p style="text-align: center; margin-top: 30px;">
                <a href="<?= htmlspecialchars($renew_url ?? 'https://itransfernamibia.com/dashboard/subscription') ?>" class="button">Renew Subscription</a>
            </p>
            
            <p style="text-align: center; margin-top: 15px;">
                <a href="mailto:info@itransfernamibia.com" class="button button-secondary">Contact Support</a>
            </p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> iTransfer Namibia. All rights reserved.</p>
            <p>Erf 1298, Ekuku, Omuve Street, Oshakati, Namibia</p>
            <p>Questions? Email us at <a href="mailto:info@itransfernamibia.com">info@itransfernamibia.com</a></p>
        </div>
    </div>
</body>
</html>
