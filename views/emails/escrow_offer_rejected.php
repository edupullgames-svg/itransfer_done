<?php 
/**
 * Email Template: Escrow Offer Rejected
 * Sent when an offer is rejected by the payee
 */
?>

<h2 style="color: #1e3a8a; font-size: 24px; margin-bottom: 20px;">Escrow Offer Declined</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>We regret to inform you that <strong><?= htmlspecialchars($rejecter_name) ?></strong> has declined your escrow offer.</p>

<div style="background: linear-gradient(135deg, #fef2f2 0%, #fecaca 100%); padding: 25px; border-radius: 12px; margin: 25px 0; text-align: center;">
    <div style="font-size: 48px; margin-bottom: 10px;">&#10060;</div>
    <h3 style="color: #991b1b; margin: 0; font-size: 20px;">Offer Declined</h3>
    <p style="color: #991b1b; margin: 10px 0 0 0;">Reference: <strong><?= htmlspecialchars($reference) ?></strong></p>
</div>

<div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin: 25px 0;">
    <h4 style="color: #1a1a2e; margin: 0 0 15px 0;">Offer Details</h4>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #666;">Amount:</td>
            <td style="padding: 8px 0; font-weight: bold;">N$<?= number_format($amount, 2) ?></td>
        </tr>
        <?php if (!empty($rejection_reason)): ?>
        <tr>
            <td style="padding: 8px 0; color: #666;">Reason:</td>
            <td style="padding: 8px 0; color: #dc2626;"><?= htmlspecialchars($rejection_reason) ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<p style="color: #666;">You can create a new offer or contact the user to discuss alternative arrangements.</p>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        View Your Escrows
    </a>
</div>

<p style="color: #666; font-size: 14px;">If you believe this was a mistake, you can reach out to the other party through the messaging system.</p>
