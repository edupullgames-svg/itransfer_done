<h2 style="color: #7c3aed; margin-bottom: 20px;">Secure Your Transfer with Premium, <?= htmlspecialchars($name) ?>!</h2>

<p style="font-size: 16px; color: #374151; line-height: 1.8;">
    You have <strong><?= $mutual_matches ?> mutual matches</strong>! Take the next step with 
    Premium protection for your transfer payments.
</p>

<div style="background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%); padding: 30px; border-radius: 16px; margin: 25px 0; color: white; position: relative; overflow: hidden;">
    <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
    <div style="position: absolute; bottom: -30px; left: -30px; width: 80px; height: 80px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
    
    <div style="text-align: center; position: relative; z-index: 1;">
        <span style="display: inline-block; background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px; font-size: 12px; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 15px;">👑 Premium</span>
        <div style="font-size: 48px; font-weight: bold; margin: 10px 0;"><?= $price ?></div>
        <span style="font-size: 14px; opacity: 0.9;">per month</span>
    </div>
</div>

<div style="background: #faf5ff; border: 2px solid #c4b5fd; padding: 20px; border-radius: 12px; margin: 25px 0;">
    <h3 style="color: #5b21b6; margin: 0 0 15px 0; display: flex; align-items: center;">
        <span style="margin-right: 10px;">🛡️</span> ESCROW PROTECTION
    </h3>
    <p style="color: #6b21a8; margin: 0; font-size: 14px; line-height: 1.6;">
        Your transfer payment is held securely until BOTH parties upload their official 
        appointment letters. No more payment risks!
    </p>
</div>

<h3 style="color: #1f2937; margin: 25px 0 15px 0;">Premium Benefits:</h3>

<ul style="list-style: none; padding: 0; margin: 0;">
    <?php foreach ($benefits as $benefit): ?>
    <li style="padding: 12px 0; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center;">
        <span style="display: inline-block; width: 24px; height: 24px; background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%); border-radius: 50%; text-align: center; line-height: 24px; margin-right: 12px; color: white; font-size: 12px;">✓</span>
        <span style="color: #374151;"><?= htmlspecialchars($benefit) ?></span>
    </li>
    <?php endforeach; ?>
</ul>

<div style="text-align: center; margin: 35px 0;">
    <a href="<?= $upgrade_url ?>" style="display: inline-block; background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%); color: white; padding: 18px 50px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; box-shadow: 0 6px 20px rgba(124, 58, 237, 0.4);">
        👑 Upgrade to Premium
    </a>
</div>

<div style="background: #ecfdf5; padding: 20px; border-radius: 8px; margin: 25px 0;">
    <p style="margin: 0; color: #065f46; font-size: 14px;">
        <strong>✅ 100% Secure:</strong> Premium users have completed 500+ successful transfers 
        with zero payment disputes thanks to Escrow Protection!
    </p>
</div>
