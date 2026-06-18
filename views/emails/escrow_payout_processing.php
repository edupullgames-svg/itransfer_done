<?php 
/**
 * Email Template: Escrow Payout Processing
 * Sent when the payout is being processed for the payee
 */
?>

<h2 style="color: #1e3a8a; font-size: 24px; margin-bottom: 20px;">Payout Processing</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Great news! Your escrow transfer has been confirmed and your payout is now being processed.</p>

<div style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); padding: 25px; border-radius: 12px; margin: 25px 0; text-align: center;">
    <div style="font-size: 48px; margin-bottom: 10px;">&#128176;</div>
    <h3 style="color: #1e40af; margin: 0; font-size: 20px;">Payout In Progress</h3>
    <p style="color: #1e40af; margin: 10px 0 0 0;">Reference: <strong><?= htmlspecialchars($reference) ?></strong></p>
    <p style="color: #1e40af; margin: 10px 0 0 0; font-size: 28px; font-weight: bold;">N$<?= number_format($net_amount, 2) ?></p>
</div>

<div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin: 25px 0;">
    <h4 style="color: #1a1a2e; margin: 0 0 15px 0;">What to Expect</h4>
    <ul style="color: #666; line-height: 1.8; margin: 0; padding-left: 20px;">
        <li>Payouts are processed within 1-2 business days</li>
        <li>Funds will be deposited to your registered bank account</li>
        <li>You will receive a confirmation email once the transfer is complete</li>
    </ul>
</div>

<?php if (!empty($message)): ?>
<div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0;">
    <p style="margin: 0; color: #856404; font-size: 14px;">
        <?= htmlspecialchars($message) ?>
    </p>
</div>
<?php endif; ?>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #d4af37 0%, #b8962e 100%); color: #1a1a2e; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        View Payout Status
    </a>
</div>

<p style="color: #666; font-size: 14px;">Thank you for using iTransfer Namibia's secure escrow service!</p>
