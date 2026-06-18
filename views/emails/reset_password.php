<?php
?>
<h2>Password Reset Request</h2>

<p>Hello <?php echo htmlspecialchars($name); ?>,</p>

<p>We received a request to reset your password for your iTransfer Namibia account. Click the button below to set a new password:</p>

<p style="text-align: center; margin: 30px 0;">
    <a href="<?php echo htmlspecialchars($link); ?>" class="button" style="background-color: #1e3a8a; color: white; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;">Reset My Password</a>
</p>

<p>If you did not request a password reset, please ignore this email. This link will expire in 1 hour for security reasons.</p>

<p><strong>Security Tips:</strong></p>
<ul>
    <li>Never share your password with anyone</li>
    <li>Use a unique password for your iTransfer account</li>
    <li>If you suspect unauthorized access, contact support immediately</li>
</ul>

<p>If the button above doesn't work, copy and paste this link into your browser:</p>
<p style="word-break: break-all; color: #666; font-size: 12px;"><?php echo htmlspecialchars($link); ?></p>

<p>Best regards,<br>The iTransfer Namibia Team</p>
