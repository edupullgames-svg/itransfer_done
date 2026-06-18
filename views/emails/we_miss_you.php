<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f8f9fa; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { padding: 20px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 5px 5px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #17a2b8; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>We Miss You!</h2>
        </div>
        <div class="content">
            <p>Hello <?= htmlspecialchars($name) ?>,</p>
            <p>It's been a while since we last saw you on <?= APP_NAME ?>.</p>
            <p>Since your last visit, <strong><?= $new_teachers_count ?></strong> new teachers have joined from your desired regions.</p>
            <p>Your perfect transfer match might be waiting for you right now.</p>
            <p style="text-align: center;">
                <a href="<?= APP_URL ?>/login" class="button">Come Back & Check Matches</a>
            </p>
            <p>Best regards,<br>The <?= APP_NAME ?> Team</p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
