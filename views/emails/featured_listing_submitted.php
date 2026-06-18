<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f7fafc; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); padding: 40px 30px; text-align: center; }
        .header h1 { color: white; margin: 0; font-size: 28px; }
        .content { padding: 40px 30px; }
        .info-box { background: #fef3c7; border-left: 4px solid #f59e0b; padding: 20px; margin: 20px 0; border-radius: 8px; }
        .details-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .details-table td { padding: 12px; border-bottom: 1px solid #e5e7eb; }
        .details-table td:first-child { font-weight: bold; color: #4b5563; width: 40%; }
        .button { display: inline-block; padding: 14px 28px; background: #fbbf24; color: #1e3a8a; text-decoration: none; border-radius: 8px; font-weight: bold; margin: 20px 0; }
        .footer { background: #f3f4f6; padding: 20px 30px; text-align: center; color: #6b7280; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⭐ Featured Listing Submitted</h1>
        </div>
        <div class="content">
            <p>Hello <strong><?= htmlspecialchars($user_name) ?></strong>,</p>
            
            <p>Your featured listing request has been received and is pending admin approval.</p>
            
            <div class="info-box">
                <strong>📋 What Happens Next:</strong>
                <ol style="margin: 10px 0; padding-left: 20px;">
                    <li>Admin reviews your payment proof (within 24-48 hours)</li>
                    <li>Once approved, your post appears at the TOP of all listings</li>
                    <li>Featured status lasts for <?= htmlspecialchars($duration) ?></li>
                    <li>You'll receive 3x more visibility and profile views</li>
                </ol>
            </div>
            
            <table class="details-table">
                <tr>
                    <td>Request ID:</td>
                    <td>#<?= htmlspecialchars($request_id) ?></td>
                </tr>
                <tr>
                    <td>Amount:</td>
                    <td><strong><?= htmlspecialchars($amount) ?></strong></td>
                </tr>
                <tr>
                    <td>Duration:</td>
                    <td><?= htmlspecialchars($duration) ?></td>
                </tr>
                <tr>
                    <td>Start Date:</td>
                    <td><?= htmlspecialchars($start_date) ?></td>
                </tr>
                <tr>
                    <td>End Date:</td>
                    <td><?= htmlspecialchars($end_date) ?></td>
                </tr>
                <tr>
                    <td>Payment Method:</td>
                    <td><?= htmlspecialchars($payment_method) ?></td>
                </tr>
                <?php if (!empty($whatsapp_number)): ?>
                <tr>
                    <td>WhatsApp:</td>
                    <td><?= htmlspecialchars($whatsapp_number) ?></td>
                </tr>
                <?php endif; ?>
            </table>
            
            <?php if (!empty($whatsapp_number)): ?>
            <div class="info-box">
                <strong>📱 WhatsApp Payment:</strong>
                <p>Please send your proof of payment via WhatsApp to <strong><?= htmlspecialchars($whatsapp_number) ?></strong> with your Request ID (#<?= htmlspecialchars($request_id) ?>).</p>
            </div>
            <?php endif; ?>
            
            <center>
                <a href="<?= BASE_PATH ?>/dashboard" class="button">View Dashboard</a>
            </center>
            
            <p style="color: #6b7280; font-size: 14px; margin-top: 30px;">
                You will receive another email once your featured listing is approved and activated.
            </p>
        </div>
        <div class="footer">
            <p><strong>iTransfer Namibia</strong> - Teacher Transfer Platform</p>
            <p>Questions? Contact us at support@itransfer.na</p>
        </div>
    </div>
</body>
</html>
