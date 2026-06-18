<!-- New email template for registration approval (Stage 2) -->
<h2 style="color: #15803d; margin-bottom: 20px;">🎉 Registration Approved!</h2>

<p style="font-size: 16px; line-height: 1.6;">Dear <?php echo htmlspecialchars($name); ?>,</p>

<p style="font-size: 18px; line-height: 1.6; color: #15803d; font-weight: 600;">
    Great news! Your registration with iTransfer Namibia has been <strong>approved</strong>!
</p>

<div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 25px; margin: 25px 0; border-radius: 12px; text-align: center;">
    <h3 style="color: white; margin-top: 0; font-size: 24px;">✓ You're All Set!</h3>
    <p style="font-size: 16px; margin: 10px 0;">You can now log in and start posting transfer requests</p>
    <a href="<?php echo APP_URL; ?>/login" style="display: inline-block; background: white; color: #059669; padding: 15px 40px; border-radius: 50px; text-decoration: none; font-weight: 700; margin-top: 15px; font-size: 16px;">
        Login to Your Account →
    </a>
</div>

<div style="background: #f3f4f6; border-left: 4px solid #3b82f6; padding: 20px; margin: 25px 0; border-radius: 8px;">
    <h3 style="color: #1e3a8a; margin-top: 0;">Your Account Details:</h3>
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Name:</td>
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
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Subscription:</td>
            <td style="padding: 8px 0; color: #6b7280;"><strong><?php echo strtoupper(htmlspecialchars($package)); ?> PLAN</strong></td>
        </tr>
        <?php if ($current_school): ?>
        <tr>
            <td style="padding: 8px 0; font-weight: 600; color: #4b5563;">Current School:</td>
            <td style="padding: 8px 0; color: #6b7280;"><?php echo htmlspecialchars($current_school); ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<?php if ($package === 'premium'): ?>
<div style="background: #fef3c7; border: 2px solid #f59e0b; border-radius: 8px; padding: 25px; margin: 25px 0;">
    <h3 style="color: #92400e; margin-top: 0; font-size: 20px;">💳 Payment Instructions - Premium Plan</h3>
    <p style="color: #78350f; line-height: 1.6; font-size: 15px;">
        To activate your <strong>Premium subscription</strong> and unlock all features, please make payment using the details below:
    </p>
    
    <div style="background: white; padding: 20px; border-radius: 8px; margin: 15px 0;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Monthly Fee:</td>
                <td style="padding: 10px 0; color: #92400e; font-size: 18px;"><strong>N$ 200</strong></td>
            </tr>
            <!-- Updated bank details to POPYA ASSISTANCE FOUNDATION -->
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Account Holder:</td>
                <td style="padding: 10px 0; color: #92400e;">POPYA ASSISTANCE FOUNDATION</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Bank:</td>
                <td style="padding: 10px 0; color: #92400e;">Bank Windhoek</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Account Number:</td>
                <td style="padding: 10px 0; color: #92400e;">CHK-8045950486</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Branch Code:</td>
                <td style="padding: 10px 0; color: #92400e;">483-373</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">SWIFT Code:</td>
                <td style="padding: 10px 0; color: #92400e;">BWLINANX</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Reference:</td>
                <td style="padding: 10px 0; color: #92400e;"><strong><?php echo strtoupper(htmlspecialchars($name)); ?></strong></td>
            </tr>
        </table>
    </div>

    <div style="background: #dbeafe; padding: 15px; border-radius: 8px; margin-top: 15px;">
        <h4 style="color: #1e40af; margin-top: 0; font-size: 16px;">Premium Plan Benefits:</h4>
        <ul style="color: #1e40af; line-height: 1.8; margin: 10px 0; padding-left: 20px;">
            <li><strong>Unlimited</strong> transfer requests</li>
            <li>Access to <strong>all regions</strong> and circuits</li>
            <li><strong>Instant SMS & email</strong> notifications for matches</li>
            <li><strong>Priority matching</strong> algorithm</li>
            <li>Premium customer support</li>
        </ul>
    </div>

    <p style="color: #78350f; margin-top: 15px; font-size: 14px; font-style: italic;">
        After making payment, please upload proof of payment in your account dashboard or email it to 
        <a href="mailto:payments@itransfernamibia.com" style="color: #92400e;">payments@itransfernamibia.com</a>
    </p>
</div>

<?php elseif ($package === 'ultimate'): ?>
<div style="background: #fef3c7; border: 2px solid #f59e0b; border-radius: 8px; padding: 25px; margin: 25px 0;">
    <h3 style="color: #92400e; margin-top: 0; font-size: 20px;">💎 Payment Instructions - Ultimate Plan</h3>
    <p style="color: #78350f; line-height: 1.6; font-size: 15px;">
        To activate your <strong>Ultimate subscription</strong> with featured listing, please make payment using the details below:
    </p>
    
    <div style="background: white; padding: 20px; border-radius: 8px; margin: 15px 0;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Monthly Fee:</td>
                <td style="padding: 10px 0; color: #92400e; font-size: 18px;"><strong>N$ 300</strong></td>
            </tr>
            <!-- Updated bank details to POPYA ASSISTANCE FOUNDATION -->
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Account Holder:</td>
                <td style="padding: 10px 0; color: #92400e;">POPYA ASSISTANCE FOUNDATION</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Bank:</td>
                <td style="padding: 10px 0; color: #92400e;">Bank Windhoek</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Account Number:</td>
                <td style="padding: 10px 0; color: #92400e;">CHK-8045950486</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Branch Code:</td>
                <td style="padding: 10px 0; color: #92400e;">483-373</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">SWIFT Code:</td>
                <td style="padding: 10px 0; color: #92400e;">BWLINANX</td>
            </tr>
            <tr>
                <td style="padding: 10px 0; font-weight: 600; color: #92400e;">Reference:</td>
                <td style="padding: 10px 0; color: #92400e;"><strong><?php echo strtoupper(htmlspecialchars($name)); ?></strong></td>
            </tr>
        </table>
    </div>

    <div style="background: #dbeafe; padding: 15px; border-radius: 8px; margin-top: 15px;">
        <h4 style="color: #1e40af; margin-top: 0; font-size: 16px;">Ultimate Plan Benefits:</h4>
        <ul style="color: #1e40af; line-height: 1.8; margin: 10px 0; padding-left: 20px;">
            <li>All <strong>Premium features</strong></li>
            <li><strong>Featured listing</strong> - Top placement in search</li>
            <li><strong>Highlighted profile</strong> with special badge</li>
            <li><strong>3x more views</strong> than standard profiles</li>
            <li>Dedicated account manager</li>
        </ul>
    </div>

    <p style="color: #78350f; margin-top: 15px; font-size: 14px; font-style: italic;">
        After making payment, please upload proof of payment in your account dashboard or email it to 
        <a href="mailto:payments@itransfernamibia.com" style="color: #92400e;">payments@itransfernamibia.com</a>
    </p>
</div>

<?php else: ?>
<div style="background: #f0fdf4; border-left: 4px solid #22c55e; padding: 20px; margin: 25px 0; border-radius: 8px;">
    <h3 style="color: #15803d; margin-top: 0;">Free Plan - Active & Ready!</h3>
    <p style="color: #166534; line-height: 1.6;">
        Your <strong>Free Plan</strong> is now active. You can start using iTransfer immediately with the following benefits:
    </p>
    <ul style="color: #166534; line-height: 1.8; padding-left: 20px;">
        <li>Create and maintain your profile</li>
        <li>Post up to <strong>2 transfer requests per month</strong></li>
        <li>Outside region transfers only</li>
        <li>Basic email notifications</li>
        <li>Valid for <strong>2 weeks</strong> per request</li>
    </ul>
    <p style="color: #166534; font-weight: 600; margin-top: 15px;">
        Cost: <strong>FREE</strong> - No payment required!
    </p>
    <div style="background: white; padding: 15px; border-radius: 8px; margin-top: 15px;">
        <p style="color: #15803d; margin: 0; font-size: 14px;">
            💡 <strong>Want more?</strong> Upgrade to Premium anytime for unlimited requests, priority matching, and access to all regions!
        </p>
    </div>
</div>
<?php endif; ?>

<div style="margin: 30px 0; padding: 25px; background: #f9fafb; border-radius: 8px; border: 2px solid #e5e7eb;">
    <h3 style="color: #374151; margin-top: 0;">🚀 Get Started in 3 Easy Steps:</h3>
    <ol style="color: #6b7280; line-height: 2; padding-left: 20px; font-size: 15px;">
        <li><strong>Login</strong> to your account using the button above</li>
        <li><strong>Complete your profile</strong> with your teaching details and preferences</li>
        <li><strong>Post your first transfer request</strong> and start finding matches!</li>
    </ol>
</div>

<div style="text-align: center; margin: 30px 0; padding: 20px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border-radius: 12px;">
    <p style="color: #1e40af; font-size: 16px; margin: 0; font-weight: 600;">
        Need help getting started? Our support team is here for you!
    </p>
    <p style="color: #3b82f6; margin: 10px 0;">
        📧 <a href="mailto:support@itransfernamibia.com" style="color: #1e40af; text-decoration: none; font-weight: 600;">support@itransfernamibia.com</a>
        <br>
        📞 +264 81 457 4899
    </p>
</div>

<p style="font-size: 16px; line-height: 1.6; margin-top: 25px;">
    We're excited to help you find your perfect teaching placement!
</p>

<p style="font-size: 16px; line-height: 1.6; margin-top: 25px;">
    Best regards,<br>
    <strong style="color: #1e3a8a;">The iTransfer Namibia Team</strong>
</p>
