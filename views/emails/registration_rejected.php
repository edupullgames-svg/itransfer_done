<!-- New email template for registration rejection -->
<h2 style="color: #dc2626; margin-bottom: 20px;">Registration Status Update</h2>

<p style="font-size: 16px; line-height: 1.6;">Dear <?php echo htmlspecialchars($name); ?>,</p>

<p style="font-size: 16px; line-height: 1.6;">
    Thank you for your interest in iTransfer Namibia. After reviewing your registration, we regret to inform you that we are unable to approve your account at this time.
</p>

<div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 20px; margin: 25px 0; border-radius: 8px;">
    <h3 style="color: #991b1b; margin-top: 0;">Reason:</h3>
    <p style="color: #7f1d1d; font-size: 15px; line-height: 1.6;">
        <?php echo htmlspecialchars($reason); ?>
    </p>
</div>

<p style="font-size: 16px; line-height: 1.6;">
    If you believe this is an error or would like more information, please contact our support team:
</p>

<div style="background: #f3f4f6; padding: 20px; border-radius: 8px; margin: 20px 0;">
    <p style="margin: 5px 0; color: #4b5563;">
        📧 Email: <a href="mailto:support@itransfernamibia.com" style="color: #3b82f6;">support@itransfernamibia.com</a>
    </p>
    <p style="margin: 5px 0; color: #4b5563;">
        📞 Phone: +264 81 457 4899
    </p>
</div>

<p style="font-size: 16px; line-height: 1.6; margin-top: 25px;">
    Best regards,<br>
    <strong>The iTransfer Namibia Team</strong>
</p>
