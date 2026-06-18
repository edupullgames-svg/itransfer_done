<h2 style="color: #22c55e;">🎉 Transfer Request Successful!</h2>

<p>Dear <?php echo htmlspecialchars($name); ?>,</p>

<p>Congratulations! Your transfer request has been successfully completed.</p>

<div class="success-box">
    <h3 style="color: #15803d; margin-top: 0;">Transfer Summary</h3>
    <table class="info-table" style="margin: 0;">
        <tr>
            <td>From School:</td>
            <td><?php echo htmlspecialchars($from_school); ?></td>
        </tr>
        <tr>
            <td>To School:</td>
            <td><strong><?php echo htmlspecialchars($to_school); ?></strong></td>
        </tr>
        <tr>
            <td>Region:</td>
            <td><?php echo htmlspecialchars($to_region); ?></td>
        </tr>
        <tr>
            <td>Completed On:</td>
            <td><?php echo date('F j, Y'); ?></td>
        </tr>
    </table>
</div>

<div class="info-box">
    <p style="margin: 0; color: #1e40af;">
        We're glad we could help you find your perfect teaching position! Please share your experience with other teachers.
    </p>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://itransfernamibia.com/dashboard" class="button">View Dashboard</a>
</div>

<p>Thank you for using iTransfer Namibia. We wish you all the best in your new position!</p>

<p>Best regards,<br><strong>The iTransfer Team</strong></p>
