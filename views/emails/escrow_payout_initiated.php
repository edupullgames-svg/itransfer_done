<h2 style="color: #1a1a2e; font-size: 24px; margin-bottom: 20px;">Payout Initiated!</h2>

<p>Dear <strong><?= htmlspecialchars($name) ?></strong>,</p>

<p>Great news! Your escrow payout has been initiated and is being processed.</p>

<div style="background: linear-gradient(135deg, #cce5ff 0%, #b8daff 100%); padding: 25px; border-radius: 12px; margin: 25px 0; border-left: 4px solid #004085;">
    <h3 style="color: #004085; margin: 0 0 15px 0; font-size: 18px;">Payout Details</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #004085;">Reference:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #004085;"><?= htmlspecialchars($reference) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #004085;">Amount:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #004085; font-size: 24px;">N$<?= number_format($amount, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #004085;">Bank:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #004085;"><?= htmlspecialchars($bank_name) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #004085;">Account:</td>
            <td style="padding: 8px 0; font-weight: bold; color: #004085;">****<?= substr($account_number, -4) ?></td>
        </tr>
    </table>
</div>

<div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0;">
    <p style="margin: 0; color: #856404; font-size: 14px;">
        <strong>Processing Time:</strong> Payouts typically take 24-48 business hours to reflect in your account, depending on your bank.
    </p>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= BASE_URL ?>/dashboard/escrow" 
       style="display: inline-block; background: linear-gradient(135deg, #d4af37 0%, #b8962e 100%); color: #1a1a2e; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px;">
        View Payout Status
    </a>
</div>

<p style="color: #666; font-size: 14px;">If you don't see the funds in your account after 48 hours, please contact our support team with your reference number.</p>
