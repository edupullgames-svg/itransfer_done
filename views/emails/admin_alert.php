<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px; color: white; margin-bottom: 20px;">
    <h1 style="margin: 0; font-size: 24px;">🔔 Admin Alert</h1>
    <p style="margin: 10px 0 0 0; opacity: 0.9;"><?= htmlspecialchars($timestamp) ?></p>
</div>

<div style="background: #f8f9fa; padding: 20px; border-left: 4px solid #667eea; margin-bottom: 20px;">
    <h2 style="margin: 0 0 10px 0; color: #333; font-size: 20px;"><?= htmlspecialchars($title) ?></h2>
    <p style="margin: 0; color: #666; line-height: 1.6;"><?= nl2br(htmlspecialchars($message)) ?></p>
</div>

<?php if (isset($action_url) && $action_url): ?>
<div style="text-align: center; margin: 30px 0;">
    <a href="<?= htmlspecialchars($action_url) ?>" style="display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">
        Take Action →
    </a>
</div>
<?php endif; ?>

<div style="background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin-top: 20px;">
    <p style="margin: 0; color: #856404;">
        <strong>⚠️ Action Required:</strong> Please review and respond to this notification as soon as possible.
    </p>
</div>
