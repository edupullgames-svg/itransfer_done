<div style="padding: 30px 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; margin-bottom: 30px;">
    <h1 style="color: white; text-align: center; margin: 0; font-size: 28px; font-weight: bold;">
        📸 Complete Your Profile
    </h1>
</div>

<div style="background: #f8f9fa; border-left: 4px solid #667eea; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
    <p style="margin: 0 0 10px 0; font-size: 16px; color: #333;">
        <strong>Hello <?= htmlspecialchars($name) ?>,</strong>
    </p>
    <p style="margin: 0; font-size: 15px; color: #555; line-height: 1.6;">
        We noticed your profile doesn't have a picture yet! Adding a professional photo increases your chances of getting matched by <strong style="color: #667eea;">300%</strong>.
    </p>
</div>

<div style="text-align: center; margin: 40px 0;">
    <div style="display: inline-block; background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
        <div style="width: 120px; height: 120px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; color: white; font-size: 48px; font-weight: bold;">
            <?= strtoupper(substr($name, 0, 1)) ?>
        </div>
        <p style="color: #999; font-size: 14px; margin: 0 0 20px 0;">Your profile is missing a photo</p>
        <a href="<?= BASE_PATH ?>/dashboard/profile" style="display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 14px 32px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);">
            Upload Profile Picture
        </a>
    </div>
</div>

<div style="background: #fff9e6; border: 2px solid #ffd700; border-radius: 12px; padding: 25px; margin: 30px 0;">
    <h3 style="color: #d97706; margin: 0 0 15px 0; font-size: 18px; display: flex; align-items: center;">
        <span style="font-size: 24px; margin-right: 10px;">✨</span>
        Why Add a Profile Picture?
    </h3>
    <ul style="margin: 0; padding-left: 20px; color: #555;">
        <li style="margin-bottom: 12px; line-height: 1.6;"><strong>Build Trust:</strong> Other teachers are more likely to connect with you when they can see who you are.</li>
        <li style="margin-bottom: 12px; line-height: 1.6;"><strong>Stand Out:</strong> Profiles with pictures get 3x more views and responses.</li>
        <li style="margin-bottom: 12px; line-height: 1.6;"><strong>Professional Image:</strong> Show your commitment to finding the perfect transfer match.</li>
        <li style="margin-bottom: 0; line-height: 1.6;"><strong>Faster Matches:</strong> Complete profiles get matched 5 days faster on average.</li>
    </ul>
</div>

<div style="background: #e6f2ff; border-radius: 12px; padding: 25px; margin: 30px 0; text-align: center;">
    <h3 style="color: #1e40af; margin: 0 0 15px 0; font-size: 18px;">
        📋 Quick Upload Tips
    </h3>
    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; text-align: left;">
        <div style="background: white; padding: 15px; border-radius: 8px;">
            <p style="margin: 0; color: #333; font-size: 14px;"><strong>✓ Professional attire</strong></p>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 13px;">Dress as you would for school</p>
        </div>
        <div style="background: white; padding: 15px; border-radius: 8px;">
            <p style="margin: 0; color: #333; font-size: 14px;"><strong>✓ Clear, well-lit photo</strong></p>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 13px;">Natural lighting works best</p>
        </div>
        <div style="background: white; padding: 15px; border-radius: 8px;">
            <p style="margin: 0; color: #333; font-size: 14px;"><strong>✓ Face clearly visible</strong></p>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 13px;">No sunglasses or hats</p>
        </div>
        <div style="background: white; padding: 15px; border-radius: 8px;">
            <p style="margin: 0; color: #333; font-size: 14px;"><strong>✓ PNG or JPEG format</strong></p>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 13px;">Max 5MB file size</p>
        </div>
    </div>
</div>

<div style="text-align: center; padding: 30px 0; border-top: 2px solid #e5e7eb; margin-top: 40px;">
    <p style="font-size: 16px; color: #333; margin: 0 0 20px 0;">
        <strong>Ready to get more matches?</strong>
    </p>
    <a href="<?= BASE_PATH ?>/dashboard/profile" style="display: inline-block; background: #10b981; color: white; padding: 14px 40px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);">
        Complete My Profile Now
    </a>
    <p style="font-size: 13px; color: #999; margin: 20px 0 0 0;">
        It only takes 30 seconds!
    </p>
</div>

<div style="background: #f9fafb; border-radius: 8px; padding: 20px; margin-top: 30px; text-align: center;">
    <p style="font-size: 14px; color: #666; margin: 0 0 10px 0;">
        Need help? Contact us at <a href="mailto:support@itransfernamibia.com" style="color: #667eea; text-decoration: none;">support@itransfernamibia.com</a>
    </p>
    <p style="font-size: 13px; color: #999; margin: 0;">
        Or visit our <a href="<?= BASE_PATH ?>/help" style="color: #667eea; text-decoration: none;">Help Center</a>
    </p>
</div>
