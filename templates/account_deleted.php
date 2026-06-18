<?php
/**
 * Account Deleted Email Template
 */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Deleted</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="color: #1e40af; margin: 0;">iTransfer Namibia</h1>
    </div>
    
    <div style="background: #f8fafc; border-radius: 12px; padding: 30px; margin-bottom: 20px;">
        <h2 style="color: #1e293b; margin-top: 0;">Account Deleted</h2>
        
        <p>Dear <?= htmlspecialchars($name ?? 'User') ?>,</p>
        
        <p>This email confirms that your iTransfer Namibia account has been successfully deleted as per your request.</p>
        
        <p>All your personal data has been anonymized in accordance with our privacy policy and data protection regulations.</p>
        
        <p>We're sorry to see you go. If you ever wish to use our services again in the future, you're welcome to create a new account.</p>
        
        <p>If you did not request this deletion, please contact our support team immediately.</p>
    </div>
    
    <div style="text-align: center; color: #64748b; font-size: 14px;">
        <p>Thank you for being part of iTransfer Namibia.</p>
        <p style="margin-top: 20px;">
            <a href="mailto:support@itransfernamibia.com" style="color: #2563eb;">support@itransfernamibia.com</a>
        </p>
    </div>
</body>
</html>
