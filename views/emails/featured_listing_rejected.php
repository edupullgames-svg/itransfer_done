<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f7fafc; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); padding: 40px 30px; text-align: center; }
        .header h1 { color: white; margin: 0; font-size: 28px; }
        .content { padding: 40px 30px; }
        .warning-box { background: #fee2e2; border-left: 4px solid #ef4444; padding: 20px; margin: 20px 0; border-radius: 8px; }
        .button { display: inline-block; padding: 14px 28px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; margin: 20px 0; }
        .footer { background: #f3f4f6; padding: 20px 30px; text-align: center; color: #6b7280; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Featured Listing Update</h1>
        </div>
        <div class="content">
            <p>Hello <strong><?= htmlspecialchars($user_name) ?></strong>,</p>
            
            <p>We've reviewed your featured listing request. Unfortunately, we were unable to approve it at this time.</p>
            
            <div class="warning-box">
                <strong>📋 Reason:</strong>
                <p style="margin: 10px 0 0 0;"><?= htmlspecialchars($reason) ?></p>
            </div>
            
            <p><strong>Payment Amount:</strong> <?= htmlspecialchars($amount) ?></p>
            
            <h3>What You Can Do:</h3>
            <ul style="line-height: 1.8;">
                <li>Resubmit with clearer payment proof</li>
                <li>Contact support for clarification</li>
                <li>Try a different payment method</li>
                <li>Send proof via WhatsApp to +264 81 457 4899</li>
            </ul>
            
            <center>
                <a href="<?= BASE_PATH ?>/dashboard/subscription" class="button">Resubmit Payment</a>
            </center>
            
            <p style="color: #6b7280; font-size: 14px; margin-top: 30px;">
                If you believe this is an error, please contact our support team for assistance.
            </p>
        </div>
        <div class="footer">
            <p><strong>iTransfer Namibia</strong> - Teacher Transfer Platform</p>
            <p>Questions? Contact us at support@itransfer.na or WhatsApp +264 81 457 4899</p>
        </div>
    </div>
</body>
</html>
