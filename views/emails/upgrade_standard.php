<h2 style="color: #1e40af; margin-bottom: 20px;">Unlock Your Transfer Potential, <?= htmlspecialchars($name) ?>!</h2>

<p style="font-size: 16px; color: #374151; line-height: 1.8;">
    You currently have <strong><?= $match_count ?> potential matches</strong> waiting for you. 
    Upgrade to Standard to connect with them faster!
</p>

<div style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); padding: 30px; border-radius: 16px; margin: 25px 0; color: white;">
    <div style="text-align: center; margin-bottom: 20px;">
        <span style="font-size: 14px; text-transform: uppercase; letter-spacing: 2px; opacity: 0.9;">Standard Plan</span>
        <div style="font-size: 42px; font-weight: bold; margin: 10px 0;"><?= $price ?></div>
        <span style="font-size: 14px; opacity: 0.9;">per month</span>
    </div>
</div>

<h3 style="color: #1f2937; margin: 25px 0 15px 0;">What You'll Get:</h3>

<ul style="list-style: none; padding: 0; margin: 0;">
    <?php foreach ($benefits as $benefit): ?>
    <li style="padding: 12px 0; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center;">
        <span style="display: inline-block; width: 24px; height: 24px; background: #d1fae5; border-radius: 50%; text-align: center; line-height: 24px; margin-right: 12px; color: #059669;">✓</span>
        <span style="color: #374151;"><?= htmlspecialchars($benefit) ?></span>
    </li>
    <?php endforeach; ?>
</ul>

<div style="text-align: center; margin: 35px 0;">
    <a href="<?= $upgrade_url ?>" style="display: inline-block; background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 18px 50px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; box-shadow: 0 6px 20px rgba(30, 64, 175, 0.4);">
        Upgrade to Standard Now
    </a>
</div>

<div style="background: #fef3c7; padding: 20px; border-radius: 8px; margin: 25px 0;">
    <p style="margin: 0; color: #92400e; font-size: 14px;">
        <strong>📊 Did you know?</strong> Standard members are 3x more likely to find successful transfers 
        compared to free users!
    </p>
</div>
