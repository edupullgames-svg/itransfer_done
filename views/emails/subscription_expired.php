<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #fff3cd; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { padding: 20px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 5px 5px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #ffc107; color: #000; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Subscription Expired</h2>
        </div>
        <div class="content">
            <p>Hello <?= htmlspecialchars($name) ?>,</p>
            <p>Your <strong><?= htmlspecialchars(ucfirst($plan)) ?></strong> subscription on <?= APP_NAME ?> has expired.</p>
            <p>As a result, your premium features have been paused. Your active transfer requests may be hidden or limited according to the free plan rules.</p>
            <p>Don't miss out on your perfect transfer match! Renew today to restore full access.</p>
            <p style="text-align: center;">
                <a href="<?= APP_URL ?>/dashboard?tab=subscription" class="button">Restore Access</a>
            </p>
            <p>Best regards,<br>The <?= APP_NAME ?> Team</p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
