<h2 style="color: #2563eb;">Payment Proof Received</h2>

<p>Dear <?= htmlspecialchars($name) ?>,</p>

<p>Thank you for submitting your payment proof. We have received your payment information and it is currently under review.</p>

<div style="background: #f3f4f6; padding: 20px; border-radius: 8px; margin: 20px 0;">
    <h3 style="margin-top: 0; color: #374151;">Payment Details:</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Plan:</td>
            <td><?= htmlspecialchars($plan) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Amount:</td>
            <td>N$<?= number_format($amount, 2) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Payment Method:</td>
            <td><?= htmlspecialchars($payment_method) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Submitted:</td>
            <td><?= htmlspecialchars($submission_date) ?></td>
        </tr>
    </table>
</div>

<h3 style="color: #059669;">What Happens Next?</h3>

<div style="background: #ecfdf5; border-left: 4px solid #059669; padding: 15px; margin: 20px 0;">
    <p style="margin: 0;"><strong>1. Admin Review (Within 24 hours)</strong><br>
    Our admin team will verify your payment proof.</p>
    
    <p style="margin: 10px 0 0 0;"><strong>2. Email Notification</strong><br>
    You'll receive an email once your payment is approved.</p>
    
    <p style="margin: 10px 0 0 0;"><strong>3. Subscription Activated</strong><br>
    Your <?= htmlspecialchars($plan) ?> plan will be activated immediately after approval.</p>
    
    <p style="margin: 10px 0 0 0;"><strong>4. Start Posting</strong><br>
    You can then post transfer requests and access all premium features!</p>
</div>

<?php if ($payment_method === 'WhatsApp'): ?>
<div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0;">
    <p style="margin: 0; color: #92400e;">
        <strong><i class="fas fa-exclamation-triangle"></i> WhatsApp Payment Notice:</strong><br>
        Please send your payment proof to our WhatsApp number: <strong>+264 81 457 4899</strong>
    </p>
</div>
<?php endif; ?>

<p><strong>Important:</strong> If your payment is not approved, we will contact you with the reason and instructions to resubmit.</p>

<p>If you have any questions, please contact us at <a href="mailto:support@itransfernamibia.com">support@itransfernamibia.com</a> or WhatsApp: +264 81 457 4899</p>

<p>Best regards,<br>
<strong>iTransfer Namibia Team</strong></p>
