<?php
/**
 * Escrow Payment Instructions Email Template
 * Sent when a user needs to make payment for escrow
 */
?>
<h2 style="color: #1a1a2e; font-size: 24px; margin-bottom: 20px;">Escrow Payment Instructions</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Please make payment to complete your escrow transaction. Below are the payment details:</p>

<div style="background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%); padding: 25px; border-radius: 12px; margin: 25px 0; border-left: 4px solid #d4af37;">
    <h3 style="color: #856404; margin: 0 0 15px 0; font-size: 18px;">Transaction Details</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #856404;">Reference:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #856404;"><?= htmlspecialchars($reference) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #856404;">Amount Due:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #856404; font-size: 24px;">N$<?= number_format($amount, 2) ?></td>
        </tr>
    </table>
</div>

<div style="background: linear-gradient(135deg, #1a1a2e 0%, #2d2d44 100%); padding: 25px; border-radius: 12px; margin: 25px 0; border: 1px solid #d4af37;">
    <h4 style="color: #d4af37; margin: 0 0 20px 0; font-size: 16px;">Bank Details for Payment:</h4>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #999; width: 40%;">Account Name:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #fff;">POPYA ASSISTANCE FOUNDATION</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #999;">Bank:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #fff;">Bank Windhoek</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #999;">Account Number:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #fff; font-family: monospace;">CHK-8045950486</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #999;">Branch Code:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #fff;">483-373</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #999;">SWIFT Code:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #fff;">BWLINANX</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #999;">Account Type:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #fff;">Business Cheque Account</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #999;">Payment Reference:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #d4af37; font-family: monospace;"><?= htmlspecialchars($reference) ?></td>
        </tr>
    </table>
</div>

<div style="background: #e8f4fd; padding: 20px; border-radius: 12px; margin: 25px 0; border-left: 4px solid #0066cc;">
    <p style="margin: 0; color: #004085;">
        <strong>Important:</strong> Please use the reference number <strong><?= htmlspecialchars($reference) ?></strong> when making payment. After payment, upload your proof of payment in your dashboard.
    </p>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/premium_user/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #d4af37 0%, #b8962e 100%); color: #1a1a2e; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        Upload Proof of Payment
    </a>
</div>

<p style="color: #666; font-size: 14px; margin-top: 30px;">
    If you have any questions or need assistance, please contact our support team.
</p>
