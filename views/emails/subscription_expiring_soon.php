<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f8f9fa; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { padding: 20px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 5px 5px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Subscription Expiring Soon</h2>
        </div>
        <div class="content">
            <p>Hello <?= htmlspecialchars($name) ?>,</p>
            <p>This is a friendly reminder that your <strong><?= htmlspecialchars(ucfirst($plan)) ?></strong> subscription on <?= APP_NAME ?> will expire in <strong>3 days</strong>.</p>
            <p>To ensure your transfer requests remain active and you continue to receive premium matches, please renew your subscription.</p>
            <p style="text-align: center;">
                <a href="<?= APP_URL ?>/dashboard?tab=subscription" class="button">Renew Subscription</a>
            </p>
            <p>If you have already renewed, please ignore this message.</p>
            <p>Best regards,<br>The <?= APP_NAME ?> Team</p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
