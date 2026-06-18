<!-- New email template for registration acknowledgment (Stage 1) -->
<h2 style="color: #1e3a8a; margin-bottom: 20px;">Registration Received!</h2>

<p style="font-size: 16px; line-height: 1.6;">Dear <?php echo htmlspecialchars($name); ?>,</p>

<p style="font-size: 16px; line-height: 1.6;">
    Thank you for registering with <strong>iTransfer Namibia</strong>, the premier platform for teacher transfers across Namibia.
</p>

<div style="background: #f3f4f6; border-left: 4px solid #3b82f6; padding: 20px; margin: 25px 0; border-radius: 8px;">
    <h3 style="color: #1e3a8a; margin-top: 0;">Your Registration Details:</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Full Name:</td>
            <td style="padding: 8px 0; color: #6b7280;"><?php echo htmlspecialchars($name); ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Email:</td>
            <td style="padding: 8px 0; color: #6b7280;"><?php echo htmlspecialchars($email); ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Role:</td>
            <td style="padding: 8px 0; color: #6b7280;"><?php echo ucfirst(htmlspecialchars($role)); ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Selected Package:</td>
            <td style="padding: 8px 0; color: #6b7280;"><strong><?php echo strtoupper(htmlspecialchars($package)); ?></strong></td>
        </tr>
        <?php if ($current_school): ?>
        <tr>
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Current School:</td>
            <td style="padding: 8px 0; color: #6b7280;"><?php echo htmlspecialchars($current_school); ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<div style="background: #fef3c7; border: 2px solid #f59e0b; border-radius: 8px; padding: 20px; margin: 25px 0;">
    <h3 style="color: #92400e; margin-top: 0; display: flex; align-items: center;">
        <span style="font-size: 24px; margin-right: 10px;">⏳</span> 
        Awaiting Admin Approval
    </h3>
    <!-- Improved clarity of the message -->
    <p style="color: #78350f; margin-bottom: 10px; font-size: 15px;">
        <strong>Verification Step Required:</strong> Your registration has been submitted for admin approval. This is a standard security step to verify all teachers on our platform.
    </p>
    <p style="color: #78350f; margin: 0; font-size: 15px;">
        You cannot post transfer requests just yet. We will notify you via email immediately once your account is approved (typically within 2-24 hours).
    </p>
</div>

<?php if ($package !== 'free'): ?>
<div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 20px; margin: 25px 0; border-radius: 8px;">
    <h3 style="color: #1e40af; margin-top: 0;">
        <?php echo strtoupper($package); ?> Plan Benefits:
    </h3>
    <?php if ($package === 'premium'): ?>
    <ul style="color: #1e40af; line-height: 1.8; padding-left: 20px;">
        <li>Unlimited transfer requests</li>
        <li>Access to all regions and circuits</li>
        <li>Instant SMS & email notifications</li>
        <li>Priority matching algorithm</li>
        <li>Premium support</li>
    </ul>
    <p style="color: #1e40af; font-weight: 600; margin-top: 15px;">
        Monthly Fee: <strong>N$ 100/month</strong>
    </p>
    <?php elseif ($package === 'ultimate'): ?>
    <ul style="color: #1e40af; line-height: 1.8; padding-left: 20px;">
        <li>All Premium features</li>
        <li>Featured listing (top placement)</li>
        <li>Highlighted profile badge</li>
        <li>3x more profile views</li>
        <li>Dedicated account manager</li>
    </ul>
    <p style="color: #1e40af; font-weight: 600; margin-top: 15px;">
        Monthly Fee: <strong>N$ 150/month</strong>
    </p>
    <?php elseif ($package === 'standard'): ?>
    <!-- Added Standard Plan logic -->
    <ul style="color: #1e40af; line-height: 1.8; padding-left: 20px;">
        <li>Unlimited transfer requests</li>
        <li>Access to all regions</li>
        <li>Email notifications</li>
        <li>Basic support</li>
    </ul>
    <p style="color: #1e40af; font-weight: 600; margin-top: 15px;">
        Monthly Fee: <strong>N$ 50/month</strong>
    </p>
    <?php endif; ?>
    <p style="color: #1e40af; font-style: italic; margin-top: 15px; font-size: 14px;">
        Payment instructions will be provided upon approval.
    </p>
</div>
<?php else: ?>
<div style="background: #f0fdf4; border-left: 4px solid #22c55e; padding: 20px; margin: 25px 0; border-radius: 8px;">
    <h3 style="color: #15803d; margin-top: 0;">Free Plan Benefits:</h3>
    <ul style="color: #15803d; line-height: 1.8; padding-left: 20px;">
        <li>Create your profile</li>
        <li>Post up to 2 transfer requests per month</li>
        <li>Outside region transfers only</li>
        <li>Basic email notifications</li>
    </ul>
    <p style="color: #15803d; font-weight: 600; margin-top: 15px;">
        Cost: <strong>FREE</strong>
    </p>
</div>
<?php endif; ?>

<div style="margin: 30px 0; padding: 20px; background: #f9fafb; border-radius: 8px;">
    <h3 style="color: #374151; margin-top: 0;">What Happens Next?</h3>
    <ol style="color: #6b7280; line-height: 1.8; padding-left: 20px;">
        <li>Our admin team will review your registration</li>
        <li>You'll receive an approval email within 24-48 hours</li>
        <li>Once approved, you can log in and start posting transfer requests</li>
        <?php if ($package !== 'free'): ?>
        <li>Payment instructions will be included in your approval email</li>
        <?php endif; ?>
    </ol>
</div>

<p style="font-size: 16px; line-height: 1.6; margin-top: 25px;">
    If you have any questions in the meantime, please don't hesitate to contact us at 
    <a href="mailto:info@itransfernamibia.com" style="color: #3b82f6; text-decoration: none;">info@itransfernamibia.com</a>
</p>

<p style="font-size: 16px; line-height: 1.6; margin-top: 25px;">
    Best regards,<br>
    <strong style="color: #1e3a8a;">The iTransfer Namibia Team</strong>
</p>
