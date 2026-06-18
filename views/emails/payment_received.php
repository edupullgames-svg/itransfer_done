<h2 style="color: #22c55e;">✅ Payment Received Successfully</h2>

<p>Dear <?php echo htmlspecialchars($name); ?>,</p>

<p>We have successfully received your payment. Your subscription is now being processed.</p>

<div class="success-box">
    <h3 style="color: #15803d; margin-top: 0;">Payment Details</h3>
    <table class="info-table" style="margin: 0;">
        <tr>
            <td>Payment For:</td>
            <td><strong><?php echo htmlspecialchars($payment_type); ?></strong></td>
        </tr>
        <tr>
            <td>Amount Paid:</td>
            <td><strong>N$ <?php echo number_format($amount, 2); ?></strong></td>
        </tr>
        <tr>
            <td>Payment Method:</td>
            <td><?php echo htmlspecialchars($payment_method); ?></td>
        </tr>
        <tr>
            <td>Transaction Ref:</td>
            <td><code><?php echo htmlspecialchars($transaction_ref); ?></code></td>
        </tr>
        <tr>
            <td>Date:</td>
            <td><?php echo date('F j, Y, g:i a'); ?></td>
        </tr>
    </table>
</div>

<div class="info-box">
    <h3 style="color: #1e40af; margin-top: 0;">What's Next?</h3>
    <ol style="margin: 10px 0; padding-left: 20px;">
        <li>Our admin team will verify your payment within 24 hours</li>
        <li>You'll receive a confirmation email once approved</li>
        <li>Your subscription will be activated immediately after approval</li>
    </ol>
</div>

<?php
$bankDetails = "POPYA ASSISTANCE FOUNDATION\nBank: Bank Windhoek\nAccount Number: CHK-8045950486\nBranch Code: 483-373\nSWIFT Code: BWLINANX\nAccount Type: Business Cheque Account";

try {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'invoice_bank_details'");
    $stmt->execute();
    $customBankDetails = $stmt->fetchColumn();
    
    if ($customBankDetails) {
        $bankDetails = $customBankDetails;
    }
} catch (Exception $e) {
    // Use default
}
?>

<div style="background-color: #f9fafb; padding: 20px; border-radius: 8px; margin-top: 25px; border: 1px solid #e5e7eb;">
    <p style="margin: 0 0 10px 0; font-size: 14px; color: #6b7280; font-weight: 600;">For future reference, our banking details are:</p>
    <div style="font-family: 'Courier New', monospace; font-size: 13px; color: #374151; white-space: pre-wrap; line-height: 1.8;">
<?= htmlspecialchars($bankDetails) ?>
    </div>
</div>

<p>If you have any questions, please contact us at <a href="mailto:info@itransfernamibia.com" style="color: #3b82f6;">info@itransfernamibia.com</a></p>

<p>Thank you for choosing iTransfer Namibia!</p>

<p>Best regards,<br><strong>The iTransfer Team</strong></p>
