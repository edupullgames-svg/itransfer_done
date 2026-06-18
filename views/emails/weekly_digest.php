<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f8f9fa; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { padding: 20px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 5px 5px; }
        .stat-box { background: #f1f3f5; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #28a745; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Your Weekly Transfer Update</h2>
        </div>
        <div class="content">
            <p>Hello <?= htmlspecialchars($name) ?>,</p>
            <p>Here's what happened on <?= APP_NAME ?> this week:</p>
            
            <div class="stat-box">
                <strong><?= $new_matches_count ?></strong> new potential matches found for you.
            </div>
            <div class="stat-box">
                <strong><?= $views_count ?></strong> teachers viewed your profile.
            </div>

            <p>Log in now to check your new matches and connect with other teachers!</p>
            
            <p style="text-align: center;">
                <a href="<?= APP_URL ?>/dashboard" class="button">View My Matches</a>
            </p>
            <p>Best regards,<br>The <?= APP_NAME ?> Team</p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
