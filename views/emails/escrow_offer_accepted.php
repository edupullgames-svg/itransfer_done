<h2 style="color: #1a1a2e; font-size: 24px; margin-bottom: 20px;">Escrow Offer Accepted!</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Great news! <strong><?= htmlspecialchars($accepter_name) ?></strong> has accepted your escrow offer.</p>

<div style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); padding: 25px; border-radius: 12px; margin: 25px 0; border-left: 4px solid #28a745;">
    <h3 style="color: #155724; margin: 0 0 15px 0; font-size: 18px;">Offer Accepted</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #155724;">Reference:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #155724;"><?= htmlspecialchars($reference) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #155724;">Amount:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #155724; font-size: 20px;">N$<?= number_format($amount, 2) ?></td>
        </tr>
    </table>
</div>

<h3 style="color: #1a1a2e; font-size: 18px; margin-top: 30px;">Next Steps:</h3>
<ol style="color: #666; line-height: 1.8;">
    <li>Make payment of <strong>N$<?= number_format($amount, 2) ?></strong> to our escrow account</li>
    <li>Upload your proof of payment</li>
    <li>Wait for admin verification</li>
    <li>Complete the transfer process</li>
    <li>Funds will be released to the recipient</li>
</ol>

<!-- Updated bank details to POPYA ASSISTANCE FOUNDATION -->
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
            <td style="padding: 8px 0; color: #999;">Reference:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #d4af37; font-family: monospace;"><?= htmlspecialchars($reference) ?></td>
        </tr>
    </table>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/premium_user/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #d4af37 0%, #b8962e 100%); color: #1a1a2e; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        Upload Proof of Payment
    </a>
</div>
