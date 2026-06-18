<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f7fafc; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px 30px; text-align: center; }
        .header h1 { color: white; margin: 0; font-size: 28px; }
        .content { padding: 40px 30px; }
        .success-box { background: #d1fae5; border-left: 4px solid #10b981; padding: 20px; margin: 20px 0; border-radius: 8px; }
        .button { display: inline-block; padding: 14px 28px; background: #fbbf24; color: #1e3a8a; text-decoration: none; border-radius: 8px; font-weight: bold; margin: 20px 0; }
        .footer { background: #f3f4f6; padding: 20px 30px; text-align: center; color: #6b7280; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎉 Featured Listing Approved!</h1>
        </div>
        <div class="content">
            <p>Congratulations <strong><?= htmlspecialchars($user_name) ?></strong>!</p>
            
            <div class="success-box">
                <h3 style="margin-top: 0; color: #065f46;">✅ Your transfer request is now FEATURED!</h3>
                <p style="margin-bottom: 0;">Your post will appear at the top of all search results and listings, giving you maximum visibility to find your perfect transfer match.</p>
            </div>
            
            <p><strong>Featured Period:</strong></p>
            <p>📅 From: <strong><?= htmlspecialchars($start_date) ?></strong><br>
            📅 To: <strong><?= htmlspecialchars($end_date) ?></strong></p>
            
            <p><strong>Payment Confirmed:</strong> <?= htmlspecialchars($amount) ?></p>
            
            <h3>🚀 What This Means For You:</h3>
            <ul style="line-height: 1.8;">
                <li>Your post appears at the TOP of all listings</li>
                <li>Special gold "FEATURED" badge on your post</li>
                <li>3x more profile views and visibility</li>
                <li>Priority placement in search results</li>
                <li>Highlighted on the homepage</li>
            </ul>
            
            <center>
                <a href="<?= BASE_PATH ?>/dashboard" class="button">View Your Featured Post</a>
            </center>
            
            <p style="color: #6b7280; font-size: 14px; margin-top: 30px;">
                💡 <strong>Pro Tip:</strong> Respond quickly to messages and keep your profile updated for best results!
            </p>
        </div>
        <div class="footer">
            <p><strong>iTransfer Namibia</strong> - Teacher Transfer Platform</p>
            <p>Questions? Contact us at support@itransfer.na</p>
        </div>
    </div>
</body>
</html>
