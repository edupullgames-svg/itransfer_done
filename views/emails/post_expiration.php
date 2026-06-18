<h2 style="color: #f59e0b;">⏰ Your Transfer Request is Expiring Soon</h2>

<p>Dear <?php echo htmlspecialchars($name); ?>,</p>

<p>This is a reminder that your transfer request is about to expire.</p>

<div class="warning-box">
    <table class="info-table" style="margin: 0;">
        <tr>
            <td>Post ID:</td>
            <td><strong><?php echo htmlspecialchars($request_id); ?></strong></td>
        </tr>
        <tr>
            <td>Expires On:</td>
            <td><strong style="color: #f59e0b;"><?php echo htmlspecialchars($expires_at); ?></strong></td>
        </tr>
        <tr>
            <td>Status:</td>
            <td><?php echo htmlspecialchars($status); ?></td>
        </tr>
    </table>
</div>

<p style="font-size: 15px; color: #78350f;">
    Once expired, your post will no longer be visible to other teachers. You can renew it or create a new transfer request from your dashboard.
</p>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://itransfernamibia.com/dashboard/requests" class="button">View My Requests</a>
</div>

<p>Best regards,<br><strong>The iTransfer Team</strong></p>
