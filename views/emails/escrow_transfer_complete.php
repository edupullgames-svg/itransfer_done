<h2 style="color: #1a1a2e; font-size: 24px; margin-bottom: 20px;">Transfer Complete - Congratulations!</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Congratulations! Your transfer has been successfully completed and verified.</p>

<div style="background: linear-gradient(135deg, #d4af37 0%, #f4e4bc 100%); padding: 30px; border-radius: 12px; margin: 25px 0; text-align: center;">
    <div style="font-size: 60px; margin-bottom: 15px;">🎉</div>
    <h3 style="color: #1a1a2e; margin: 0; font-size: 24px;">Transfer Successful!</h3>
    <p style="color: #1a1a2e; margin: 15px 0 0 0;">Reference: <strong><?= htmlspecialchars($reference) ?></strong></p>
</div>

<div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin: 25px 0;">
    <h4 style="color: #1a1a2e; margin: 0 0 15px 0;">Transfer Summary</h4>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #666;">Amount:</td>
            <td style="padding: 8px 0; font-weight: bold;">N$<?= number_format($amount, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Platform Fee:</td>
            <td style="padding: 8px 0;">N$<?= number_format($platform_fee, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Net Amount:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #28a745;">N$<?= number_format($net_amount, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Completed On:</td>
            <td style="padding: 8px 0;"><?= date('F j, Y') ?></td>
        </tr>
    </table>
</div>

<?php if ($is_recipient): ?>
<div style="background: #d4edda; padding: 20px; border-radius: 12px; margin: 25px 0;">
    <h4 style="color: #155724; margin: 0 0 10px 0;">Payout Information</h4>
    <p style="color: #155724; margin: 0;">Your payout of <strong>N$<?= number_format($net_amount, 2) ?></strong> will be processed within 24-48 hours to your registered bank account.</p>
</div>
<?php endif; ?>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #1a1a2e 0%, #2d2d4a 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        View Transfer Details
    </a>
</div>

<p style="color: #666;">Thank you for using iTransfer Namibia's secure escrow service. We wish you all the best in your new position!</p>
