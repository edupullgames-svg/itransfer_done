<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #dc2626; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background-color: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; border-radius: 0 0 10px 10px; }
        .button { display: inline-block; padding: 12px 24px; background-color: #dc2626; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 20px; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #6b7280; }
        .error-box { background-color: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; }
        .bank-details { background-color: #f3f4f6; padding: 15px; border-radius: 8px; margin: 20px 0; }
        .bank-details table { width: 100%; font-size: 14px; }
        .bank-details td { padding: 5px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Payment Verification Failed</h1>
        </div>
        <div class="content">
            <p>Dear <?= htmlspecialchars($name ?? 'User') ?>,</p>
            
            <p>We reviewed your payment submission, but unfortunately, we could not verify it.</p>
            
            <div class="error-box">
                <strong>Reason:</strong> <?= htmlspecialchars($reason ?? 'Payment could not be verified') ?>
            </div>
            
            <h3>What to do next:</h3>
            <ol>
                <li>Ensure your proof of payment is clear and readable</li>
                <li>Verify the payment amount matches your selected plan</li>
                <li>Make sure the payment was made to the correct account</li>
                <li>Upload a new proof of payment</li>
            </ol>
            
            <div class="bank-details">
                <strong>Our Bank Details for Reference:</strong>
                <table>
                    <tr><td>Account Holder:</td><td><strong>POPYA ASSISTANCE FOUNDATION</strong></td></tr>
                    <tr><td>Bank:</td><td>Bank Windhoek</td></tr>
                    <tr><td>Account Number:</td><td>CHK-8045950486</td></tr>
                    <tr><td>Branch Code:</td><td>483-373</td></tr>
                    <tr><td>SWIFT Code:</td><td>BWLINANX</td></tr>
                </table>
            </div>
            
            <p style="text-align: center;">
                <a href="<?= htmlspecialchars($upload_url ?? 'https://itransfernamibia.com/dashboard/subscription') ?>" class="button">Upload New Proof of Payment</a>
            </p>
            
            <p>If you believe this is an error or need assistance, please contact our support team at <a href="mailto:info@itransfernamibia.com">info@itransfernamibia.com</a>.</p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> iTransfer Namibia. All rights reserved.</p>
            <p>Erf 1298, Ekuku, Omuve Street, Oshakati, Namibia</p>
        </div>
    </div>
</body>
</html>
