<h2>Advertising Quotation</h2>
<p>Dear <?= htmlspecialchars($name) ?>,</p>

<?php if (!empty($company_name) || !empty($campaign_title)): ?>
    <p>
        <strong>Re:</strong> 
        <?php if (!empty($campaign_title)): ?>Campaign "<?= htmlspecialchars($campaign_title) ?>"<?php endif; ?>
        <?php if (!empty($company_name)): ?> for <?= htmlspecialchars($company_name) ?><?php endif; ?>
    </p>
<?php endif; ?>

<p>Thank you for your interest in advertising with iTransfer Namibia. Based on your request, we are pleased to provide the following quotation:</p>

<table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
    <tr style="background-color: #f8f9fa;">
        <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Description</th>
        <th style="padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;">Amount (N$)</th>
    </tr>
    <tr>
        <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
            <strong><?= htmlspecialchars($package_name) ?></strong><br>
            Duration: <?= htmlspecialchars($duration) ?> days
        </td>
        <td style="padding: 12px; text-align: right; border-bottom: 1px solid #dee2e6;">
            <?= number_format($amount, 2) ?>
        </td>
    </tr>
    <tr>
        <td style="padding: 12px; font-weight: bold; text-align: right;">Total:</td>
        <td style="padding: 12px; text-align: right; font-weight: bold;">
            N$ <?= number_format($amount, 2) ?>
        </td>
    </tr>
</table>

<?php
$bankDetails = "POPYA ASSISTANCE FOUNDATION\nBank: Bank Windhoek\nAccount Number: CHK-8045950486\nBranch Code: 483-373\nSWIFT Code: BWLINANX\nAccount Type: Business Cheque Account";

try {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'campaign_bank_footer'");
    $stmt->execute();
    $customBankDetails = $stmt->fetchColumn();
    
    if ($customBankDetails) {
        $bankDetails = $customBankDetails;
    }
} catch (Exception $e) {
    error_log("Failed to fetch bank details: " . $e->getMessage());
}
?>

<h3 style="margin-top: 30px; color: #1f2937;">Payment Information</h3>
<p>Upon acceptance of this quotation, please make payment to:</p>
<div style="background-color: #f0f9ff; padding: 20px; border-radius: 8px; border-left: 4px solid #2563eb; font-family: 'Courier New', monospace; white-space: pre-wrap; line-height: 1.8; margin-bottom: 20px;">
<?= htmlspecialchars($bankDetails) ?>
</div>

<p>To proceed with this booking, please click the button below to upload your banner and finalize the invoice:</p>

<p style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/sales/adverts/create?quote=<?= urlencode($quote_ref) ?>" 
       style="background-color: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold;">
       Proceed with Booking
    </a>
</p>

<p>This quotation is valid for 7 days.</p>

<p>Best regards,<br>Sales Team<br>iTransfer Namibia</p>
