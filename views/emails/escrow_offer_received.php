<h2 style="color: #1a1a2e; font-size: 24px; margin-bottom: 20px;">You've Received an Escrow Offer!</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Great news! <strong><?= htmlspecialchars($sender_name) ?></strong> has sent you an escrow offer for a transfer arrangement.</p>

<div style="background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%); padding: 25px; border-radius: 12px; margin: 25px 0; border-left: 4px solid #d4af37;">
    <h3 style="color: #1a1a2e; margin: 0 0 15px 0; font-size: 18px;">Offer Details</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #666;">Reference:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #1a1a2e;"><?= htmlspecialchars($reference) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Amount:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #d4af37; font-size: 20px;">N$<?= number_format($amount, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">Platform Fee:</td>
            <td style="padding: 8px 0; color: #1a1a2e;">N$<?= number_format($platform_fee, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #666;">You Will Receive:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #28a745; font-size: 18px;">N$<?= number_format($net_amount, 2) ?></td>
        </tr>
        <?php if (!empty($notes)): ?>
        <tr>
            <td style="padding: 8px 0; color: #666;">Message:</td>
            <td style="padding: 8px 0; color: #1a1a2e;"><?= htmlspecialchars($notes) ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<p style="color: #666;">Please review this offer and respond within 48 hours. You can accept or decline this offer from your dashboard.</p>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #d4af37 0%, #b8962e 100%); color: #1a1a2e; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);">
        View & Respond to Offer
    </a>
</div>

<div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0;">
    <p style="margin: 0; color: #856404; font-size: 14px;">
        <strong>How Escrow Works:</strong> Once you accept, the payer will deposit funds into our secure escrow account. 
        After verification, you'll both complete the transfer process, and funds will be released to you.
    </p>
</div>

<p style="color: #666; font-size: 14px;">If you didn't expect this offer or have questions, please contact our support team.</p>
