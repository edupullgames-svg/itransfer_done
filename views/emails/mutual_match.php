<div style="text-align: center; padding: 30px 0;">
    <div style="display: inline-block; background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%); padding: 20px 40px; border-radius: 50px; margin-bottom: 20px;">
        <span style="font-size: 32px;">💕</span>
    </div>
    <h1 style="color: #be185d; margin: 0; font-size: 32px;">It's a Match!</h1>
</div>

<p style="font-size: 18px; color: #374151; line-height: 1.8; text-align: center;">
    <strong><?= htmlspecialchars($name) ?></strong>, you and <strong><?= htmlspecialchars($match_name) ?></strong> 
    both want to connect!
</p>

<div style="background: linear-gradient(135deg, #fce7f3 0%, #fdf2f8 100%); padding: 30px; border-radius: 16px; margin: 30px 0; text-align: center;">
    <p style="color: #9d174d; font-size: 16px; margin: 0 0 10px 0;">
        <?= htmlspecialchars($match_name) ?> is at
    </p>
    <p style="color: #1f2937; font-size: 20px; font-weight: bold; margin: 0;">
        <?= htmlspecialchars($match_school) ?>
    </p>
    <p style="color: #6b7280; font-size: 14px; margin: 5px 0 0 0;">
        <?= htmlspecialchars($match_region) ?>
    </p>
</div>

<p style="font-size: 16px; color: #374151; line-height: 1.8; text-align: center;">
    This is the moment you've been waiting for! Start a conversation now and 
    discuss your transfer possibilities.
</p>

<div style="text-align: center; margin: 35px 0;">
    <a href="<?= $chat_url ?>" style="display: inline-block; background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%); color: white; padding: 18px 50px; text-decoration: none; border-radius: 50px; font-weight: bold; font-size: 18px; box-shadow: 0 6px 20px rgba(236, 72, 153, 0.4);">
        Start Chatting Now 💬
    </a>
</div>

<div style="background: #ecfdf5; padding: 20px; border-radius: 8px; margin: 25px 0; text-align: center;">
    <p style="margin: 0; color: #065f46; font-size: 14px;">
        <strong>🎯 Success Tip:</strong> Teachers who message within 24 hours of matching 
        are 5x more likely to complete a successful transfer!
    </p>
</div>

<p style="color: #6b7280; font-size: 14px; margin-top: 30px; text-align: center;">
    Wishing you success,<br>
    <strong>The iTransfer Namibia Team</strong>
</p>
