<h2 style="color: #1a1a2e; font-size: 24px; margin-bottom: 20px;">Payment Verified Successfully!</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Your escrow payment has been verified by our team. The transfer process can now proceed.</p>

<div style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); padding: 25px; border-radius: 12px; margin: 25px 0; text-align: center;">
    <div style="font-size: 48px; margin-bottom: 10px;">✓</div>
    <h3 style="color: #155724; margin: 0; font-size: 20px;">Payment Confirmed</h3>
    <p style="color: #155724; margin: 10px 0 0 0;">Reference: <strong><?= htmlspecialchars($reference) ?></strong></p>
    <p style="color: #155724; margin: 5px 0 0 0; font-size: 24px; font-weight: bold;">N$<?= number_format($amount, 2) ?></p>
</div>

<h3 style="color: #1a1a2e; font-size: 18px; margin-top: 30px;">What Happens Next:</h3>
<ol style="color: #666; line-height: 1.8;">
    <li>Both parties upload their transfer documents (appointment letters)</li>
    <li>Admin verifies all documents</li>
    <li>Transfer is marked as complete</li>
    <li>Funds are released to the recipient</li>
</ol>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #d4af37 0%, #b8962e 100%); color: #1a1a2e; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        Continue to Upload Documents
    </a>
</div>

<p style="color: #666; font-size: 14px;">Funds are securely held in escrow until all parties complete the transfer process.</p>
