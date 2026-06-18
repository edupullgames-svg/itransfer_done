<?php
/**
 * Match Interest Email Template
 * Sent immediately when someone expresses interest in your transfer
 */
$viewUrl = $view_url ?? (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard/matches';
$interestedUserName = $interested_user_name ?? 'A teacher';
$interestedUserSchool = $interested_user_school ?? 'Not specified';
$interestedUserRegion = $interested_user_region ?? 'Not specified';
$interestType = $interest_type ?? 'like';
$isSuperLike = $interestType === 'super_like';
?>

<?php if ($isSuperLike): ?>
<div style="background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%); color: white; padding: 30px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
    <div style="font-size: 48px; margin-bottom: 10px;">⭐</div>
    <h1 style="margin: 0; font-size: 28px; font-weight: bold;">Super Like!</h1>
    <p style="margin: 10px 0 0; opacity: 0.9;">Someone is very interested in your transfer</p>
</div>
<?php else: ?>
<div style="background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%); color: white; padding: 30px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
    <div style="font-size: 48px; margin-bottom: 10px;">👋</div>
    <h1 style="margin: 0; font-size: 28px; font-weight: bold;">New Interest!</h1>
    <p style="margin: 10px 0 0; opacity: 0.9;">A teacher is interested in your transfer request</p>
</div>
<?php endif; ?>

<p style="font-size: 16px; color: #374151;">Dear <strong><?= htmlspecialchars($name ?? 'Teacher') ?></strong>,</p>

<p style="font-size: 16px; color: #374151; line-height: 1.6;">
    <?php if ($isSuperLike): ?>
    Great news! <strong><?= htmlspecialchars($interestedUserName) ?></strong> has sent you a <span style="color: #ec4899; font-weight: bold;">Super Like</span>! This means they're highly interested in connecting with you for a potential transfer swap.
    <?php else: ?>
    Good news! <strong><?= htmlspecialchars($interestedUserName) ?></strong> has expressed interest in your transfer request. This could be the beginning of a successful transfer match!
    <?php endif; ?>
</p>

<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin: 24px 0;">
    <h3 style="margin: 0 0 16px; color: #1e3a8a; font-size: 18px;">
        <?= $isSuperLike ? '⭐' : '👤' ?> About <?= htmlspecialchars($interestedUserName) ?>
    </h3>
    
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 8px 0; color: #6b7280; font-size: 14px;">Current School:</td>
            <td style="padding: 8px 0; color: #111827; font-weight: 600; font-size: 14px;"><?= htmlspecialchars($interestedUserSchool) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px 0; color: #6b7280; font-size: 14px;">Region:</td>
            <td style="padding: 8px 0; color: #111827; font-weight: 600; font-size: 14px;"><?= htmlspecialchars($interestedUserRegion) ?></td>
        </tr>
    </table>
</div>

<div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 16px; margin: 20px 0;">
    <p style="margin: 0; color: #065f46; font-size: 14px;">
        <?php if ($isSuperLike): ?>
        <strong>💡 Super Like Tip:</strong> Teachers who respond to Super Likes within 24 hours are 5x more likely to complete a successful transfer!
        <?php else: ?>
        <strong>💡 Tip:</strong> Check their profile and if they match your preferences, express your interest back to create a mutual match!
        <?php endif; ?>
    </p>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="<?= htmlspecialchars($viewUrl) ?>" 
       style="display: inline-block; background: <?= $isSuperLike ? 'linear-gradient(135deg, #ec4899 0%, #f43f5e 100%)' : 'linear-gradient(135deg, #3b82f6 0%, #1e40af 100%)' ?>; color: white; padding: 16px 40px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 16px; box-shadow: 0 4px 14px rgba(59, 130, 246, 0.4);">
        View Their Profile →
    </a>
</div>

<p style="font-size: 14px; color: #6b7280; line-height: 1.6;">
    Don't miss this opportunity! Log in now to check their full profile and see if they could be your perfect transfer match.
</p>

<p style="font-size: 16px; color: #374151; margin-top: 24px;">
    Best of luck with your transfer!<br>
    <strong>The iTransfer Namibia Team</strong>
</p>
