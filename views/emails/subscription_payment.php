<?php
/**
 * Subscription Payment Email Template
 * Sent when user needs to make subscription payment
 */
?>
<h2 style="color: #1a1a2e; font-size: 24px; margin-bottom: 20px;">Complete Your Subscription</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Thank you for choosing to upgrade your iTransfer account. Please complete your payment to activate your <strong><?= htmlspecialchars(ucfirst($plan)) ?></strong> subscription.</p>

<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px; border-radius: 12px; margin: 25px 0; color: white;">
    <h3 style="margin: 0 0 15px 0; font-size: 18px;">Subscription Details</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; opacity: 0.9;">Plan:</td>
            <td style="padding: 8px 0; font-weight: bold;"><?= htmlspecialchars(ucfirst($plan)) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; opacity: 0.9;">Amount:</td>
            <td style="padding: 8px 0; font-weight: bold; font-size: 28px;">N$<?= number_format($amount, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; opacity: 0.9;">Duration:</td>
            <td style="padding: 8px 0; font-weight: bold;">30 Days</td>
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
            <td style="padding: 8px 0; font-weight: bold; color: #d4af37; font-family: monospace;"><?= htmlspecialchars($reference ?? $email) ?></td>
        </tr>
    </table>
</div>

<h3 style="color: #1a1a2e; font-size: 18px; margin-top: 30px;"><?= htmlspecialchars(ucfirst($plan)) ?> Plan Benefits:</h3>
<ul style="color: #666; line-height: 1.8;">
    <?php if ($plan === 'standard'): ?>
    <li>Priority matching with compatible teachers</li>
    <li>Direct messaging with matches</li>
    <li>Extended request visibility (30 days)</li>
    <li>Email notifications for new matches</li>
    <?php elseif ($plan === 'premium'): ?>
    <li>All Standard features included</li>
    <li>Secure Escrow payment protection</li>
    <li>Featured profile listing</li>
    <li>Advanced search filters</li>
    <li>Priority customer support</li>
    <?php endif; ?>
</ul>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/subscription" 
       style="display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        Upload Proof of Payment
    </a>
</div>

<p style="color: #666; font-size: 14px; margin-top: 30px;">
    After making payment, please upload your proof of payment in your dashboard. Your subscription will be activated within 24 hours of verification.
</p>
