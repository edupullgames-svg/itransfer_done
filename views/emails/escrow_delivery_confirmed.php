<?php 
/**
 * Email Template: Escrow Delivery Confirmed
 * Sent when the payee confirms they have completed their side of the transfer
 */
?>

<h2 style="color: #1e3a8a; font-size: 24px; margin-bottom: 20px;">Delivery Confirmed!</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Great news! <?= htmlspecialchars($confirmer_name) ?> has confirmed that the transfer delivery has been completed.</p>

<div style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); padding: 25px; border-radius: 12px; margin: 25px 0; text-align: center;">
    <div style="font-size: 48px; margin-bottom: 10px;">&#10003;</div>
    <h3 style="color: #155724; margin: 0; font-size: 20px;">Delivery Confirmed</h3>
    <p style="color: #155724; margin: 10px 0 0 0;">Reference: <strong><?= htmlspecialchars($reference) ?></strong></p>
</div>

<div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin: 25px 0;">
    <h4 style="color: #1a1a2e; margin: 0 0 15px 0;">Escrow Details</h4>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #666;">Amount:</td>
            <td style="padding: 8px 0; font-weight: bold;">N$<?= number_format($amount, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Confirmed By:</td>
            <td style="padding: 8px 0;"><?= htmlspecialchars($confirmer_name) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Confirmed At:</td>
            <td style="padding: 8px 0;"><?= date('F j, Y \a\t g:i A') ?></td>
        </tr>
        <?php if (!empty($delivery_notes)): ?>
        <tr>
            <td style="padding: 8px 0; color: #666;">Notes:</td>
            <td style="padding: 8px 0;"><?= htmlspecialchars($delivery_notes) ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<h3 style="color: #1a1a2e; font-size: 18px; margin-top: 30px;">What Happens Next:</h3>
<ol style="color: #666; line-height: 1.8;">
    <li>Our admin team will review all uploaded documents</li>
    <li>Once verified, the transfer will be marked as complete</li>
    <li>Funds will be released to the recipient within 24-48 hours</li>
</ol>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow/<?= $escrow_id ?>" 
       style="display: inline-block; background: linear-gradient(135deg, #d4af37 0%, #b8962e 100%); color: #1a1a2e; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        View Escrow Details
    </a>
</div>

<p style="color: #666; font-size: 14px;">If you have any questions about the escrow process, please contact our support team.</p>
