<h2>Invoice #<?= htmlspecialchars($invoice_number) ?></h2>
<p>Dear <?= htmlspecialchars($company_name) ?>,</p>

<p>Please find below the invoice for your advertising placement on iTransfer Namibia.</p>

<div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
    <table style="width: 100%;">
        <tr>
            <td><strong>Invoice Number:</strong></td>
            <td style="text-align: right;"><?= htmlspecialchars($invoice_number) ?></td>
        </tr>
        <tr>
            <td><strong>Date:</strong></td>
            <td style="text-align: right;"><?= date('F j, Y') ?></td>
        </tr>
        <tr>
            <td><strong>Due Date:</strong></td>
            <td style="text-align: right;"><?= date('F j, Y', strtotime($due_date)) ?></td>
        </tr>
        <tr>
            <td><strong>Status:</strong></td>
            <td style="text-align: right; color: #d97706; font-weight: bold;">Unpaid</td>
        </tr>
    </table>
</div>

<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
    <tr style="background-color: #e5e7eb;">
        <th style="padding: 12px; text-align: left;">Item</th>
        <th style="padding: 12px; text-align: right;">Total</th>
    </tr>
    <tr>
        <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
            Advertising Placement - <?= htmlspecialchars($placement) ?><br>
            <span style="font-size: 12px; color: #666;">Duration: <?= $duration_days ?> days (<?= $start_date ?> to <?= $end_date ?>)</span>
        </td>
        <td style="padding: 12px; text-align: right; border-bottom: 1px solid #dee2e6;">
            N$ <?= number_format($amount, 2) ?>
        </td>
    </tr>
    <tr>
        <td style="padding: 12px; text-align: right; font-weight: bold;">Total Due:</td>
        <td style="padding: 12px; text-align: right; font-weight: bold; color: #2563eb;">
            N$ <?= number_format($amount, 2) ?>
        </td>
    </tr>
</table>

<?php
// Fetch bank details from settings, or use default if not set
$bankDetails = "POPYA ASSISTANCE FOUNDATION\nBank: Bank Windhoek\nAccount Number: CHK-8045950486\nBranch Code: 483-373\nSWIFT Code: BWLINANX\nAccount Type: Business Cheque Account";

try {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'invoice_bank_details'");
    $stmt->execute();
    $customBankDetails = $stmt->fetchColumn();
    
    if ($customBankDetails) {
        $bankDetails = $customBankDetails;
    }
} catch (Exception $e) {
    error_log("Failed to fetch bank details from settings: " . $e->getMessage());
}

// Ensure reference is included
if (strpos($bankDetails, 'Reference:') === false && strpos($bankDetails, 'Ref:') === false) {
    $bankDetails .= "\nReference: " . $invoice_number;
} else {
    $bankDetails = str_replace('{{invoice_number}}', $invoice_number, $bankDetails);
}
?>

<h3>Payment Instructions</h3>
<p>Please make payment to the following account:</p>
<div style="background-color: #f0f9ff; padding: 20px; border-radius: 8px; border-left: 4px solid #2563eb; font-family: 'Courier New', monospace; white-space: pre-wrap; line-height: 1.8; margin-bottom: 20px;">
<?= htmlspecialchars($bankDetails) ?>
</div>

<p>Please send proof of payment to <strong>sales@itransfernamibia.com</strong>.</p>

<p>Best regards,<br>Finance Team<br>iTransfer Namibia</p>
