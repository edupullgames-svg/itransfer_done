<h2 style="color: #1e3a8a;">Welcome to iTransfer Namibia, <?php echo htmlspecialchars($name); ?>!</h2>

<p>Thank you for joining Namibia's premier teacher transfer platform. We are excited to help you find your perfect teaching post match.</p>

<div style="background: #f0f9ff; border-radius: 8px; padding: 20px; margin: 20px 0;">
    <p style="margin: 0 0 10px 0;"><strong>Your Account Details:</strong></p>
    <table style="width: 100%;">
        <tr>
            <td style="padding: 5px 0;"><strong>Email:</strong></td>
            <td><?php echo htmlspecialchars($email); ?></td>
        </tr>
        <tr>
            <td style="padding: 5px 0;"><strong>Role:</strong></td>
            <td><?php echo ucfirst(htmlspecialchars($role)); ?></td>
        </tr>
        <?php if (!empty($package) && $package !== 'free'): ?>
        <tr>
            <td style="padding: 5px 0;"><strong>Package:</strong></td>
            <td><?php echo ucfirst(htmlspecialchars($package)); ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<p>To get started:</p>
<ol style="margin: 15px 0; padding-left: 20px;">
    <li style="margin-bottom: 8px;">Complete your profile with accurate information</li>
    <li style="margin-bottom: 8px;">Upload your verification documents (ID, payslip)</li>
    <li style="margin-bottom: 8px;">Create your first transfer request</li>
    <li style="margin-bottom: 8px;">Browse available matches in your desired regions</li>
</ol>

<p style="text-align: center; margin: 30px 0;">
    <a href="<?php echo $login_url ?? BASE_URL . '/login'; ?>" style="display: inline-block; background: #3b82f6; color: white; padding: 14px 40px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 16px;">Login to Your Account</a>
</p>

<p style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 12px 15px; margin: 20px 0;">
    <strong>Tip:</strong> Complete your profile to increase your visibility and chances of finding a match quickly!
</p>

<p>If you have any questions, feel free to reply to this email or contact our support team.</p>

<p>Best regards,<br><strong>The iTransfer Namibia Team</strong></p>
