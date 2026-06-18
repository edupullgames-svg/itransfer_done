<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #16a34a; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background-color: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; border-radius: 0 0 10px 10px; }
        .button { display: inline-block; padding: 12px 24px; background-color: #dc2626; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 20px; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #6b7280; }
        .info-table { width: 100%; margin-top: 20px; border-collapse: collapse; }
        .info-table td { padding: 10px; border-bottom: 1px solid #eee; }
        .success-box { background-color: #dcfce7; border-left: 4px solid #16a34a; padding: 15px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Payment Approved!</h1>
        </div>
        <div class="content">
            <p>Dear <?= htmlspecialchars($name ?? 'User') ?>,</p>
            
            <div class="success-box">
                <strong>Great news!</strong> Your payment has been verified and approved.
            </div>
            
            <p>Your <strong><?= ucfirst(htmlspecialchars($package ?? 'Standard')) ?> Plan</strong> subscription is now active and valid until <strong><?= htmlspecialchars($valid_until ?? date('F j, Y', strtotime('+30 days'))) ?></strong>.</p>
            
            <h3>Subscription Details:</h3>
            <table class="info-table">
                <tr>
                    <td>Plan:</td>
                    <td><strong><?= ucfirst(htmlspecialchars($package ?? 'Standard')) ?></strong></td>
                </tr>
                <?php if (!empty($amount)): ?>
                <tr>
                    <td>Amount Paid:</td>
                    <td><strong>N$ <?= number_format($amount, 2) ?></strong></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td>Valid Until:</td>
                    <td><?= htmlspecialchars($valid_until ?? date('F j, Y', strtotime('+30 days'))) ?></td>
                </tr>
            </table>
            
            <h3>What you can do now:</h3>
            <ul>
                <?php if (strtolower($package ?? '') === 'premium'): ?>
                <li>Create unlimited transfer requests</li>
                <li>Get featured placement in search results</li>
                <li>Access priority matching with other educators</li>
                <li>Send unlimited messages to potential matches</li>
                <?php else: ?>
                <li>Create transfer requests</li>
                <li>Browse and connect with other educators</li>
                <li>Access matching features</li>
                <li>Message potential transfer partners</li>
                <?php endif; ?>
            </ul>
            
            <p style="text-align: center;">
                <a href="https://itransfernamibia.com/dashboard" class="button">Go to Dashboard</a>
            </p>
            
            <p>Thank you for choosing iTransfer Namibia!</p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> iTransfer Namibia. All rights reserved.</p>
            <p>Erf 1298, Ekuku, Omuve Street, Oshakati, Namibia</p>
            <p>Questions? Email us at <a href="mailto:info@itransfernamibia.com">info@itransfernamibia.com</a></p>
        </div>
    </div>
</body>
</html>
