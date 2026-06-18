<?php
$matchName = htmlspecialchars($match_name ?? 'A teacher');
$matchSchool = htmlspecialchars($match_school ?? 'Not specified');
$matchRegion = htmlspecialchars($match_region ?? 'Not specified');
$matchCircuit = htmlspecialchars($match_circuit ?? '');
$totalScore = $total_score ?? 0;
$regionScore = $region_score ?? 0;
$circuitScore = $circuit_score ?? 0;
$subjectScore = $subject_score ?? 0;
$gradeScore = $grade_score ?? 0;
$isPerfectMatch = $is_perfect_match ?? false;
$matchUserId = $match_user_id ?? '';
$matchSubjects = $match_subjects ?? '';
$matchGrades = $match_grades ?? '';
$matchProfilePicture = $match_profile_picture ?? '';

$baseUrl = defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com';
$profileUrl = $baseUrl . '/views/dashboard/profile/view.php?id=' . $matchUserId;
$matchesUrl = $baseUrl . '/views/dashboard/matches.php';
$settingsUrl = $baseUrl . '/views/dashboard/settings.php';
$chatUrl = $baseUrl . '/views/dashboard/chat.php?user_id=' . $matchUserId;

// Determine match quality badge
$badgeColor = '#10b981'; // Green
$badgeText = 'Great Match!';
if ($totalScore >= 95) {
    $badgeColor = '#8b5cf6'; // Purple
    $badgeText = 'Perfect Match!';
} else if ($totalScore >= 89) {
    $badgeColor = '#10b981'; // Green
    $badgeText = 'Excellent Match!';
} else if ($totalScore >= 70) {
    $badgeColor = '#3b82f6'; // Blue
    $badgeText = 'Good Match!';
}

if ($isPerfectMatch) {
    $badgeColor = '#f59e0b'; // Gold
    $badgeText = 'Mutual Interest!';
}

// Parse subjects and grades for display
$subjectList = $matchSubjects ? array_map('trim', explode(',', $matchSubjects)) : [];
$gradeList = $matchGrades ? array_map('trim', explode(',', $matchGrades)) : [];

// Avatar fallback
$avatarUrl = $matchProfilePicture ? $baseUrl . '/' . ltrim($matchProfilePicture, '/') : $baseUrl . '/assets/images/avatars/male.webp';
?>

<!-- Header Section with Match Score Badge -->
<div style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 40px 30px; border-radius: 16px; margin-bottom: 30px; text-align: center; position: relative;">
    <div style="font-size: 56px; margin-bottom: 15px; line-height: 1;">🎉</div>
    <h1 style="margin: 0 0 10px 0; font-size: 32px; font-weight: bold; color: white;">New Match Found!</h1>
    <div style="background: <?= $badgeColor ?>; color: white; display: inline-block; padding: 12px 24px; border-radius: 50px; font-size: 18px; font-weight: bold; margin-top: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        <?= $totalScore ?>% <?= $badgeText ?>
    </div>
</div>

<p style="font-size: 18px; color: #374151; line-height: 1.6;">Dear <strong><?= htmlspecialchars($name ?? 'Teacher') ?></strong>,</p>

<p style="font-size: 16px; color: #374151; line-height: 1.7;">
    Exciting news! We've found a teacher who is a <strong style="color: <?= $badgeColor ?>;"><?= $totalScore ?>% match</strong> with your transfer preferences. This could be the opportunity you've been waiting for!
</p>

<!-- Match Profile Card -->
<div style="background: #ffffff; border: 2px solid #e5e7eb; border-radius: 16px; padding: 0; margin: 30px 0; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
    <!-- Profile Header with Avatar -->
    <div style="background: linear-gradient(135deg, #f8fafc 0%, #e5e7eb 100%); padding: 30px; text-align: center; border-bottom: 2px solid #e5e7eb;">
        <img src="<?= $avatarUrl ?>" 
             alt="<?= $matchName ?>" 
             style="width: 100px; height: 100px; border-radius: 50%; border: 4px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.15); margin-bottom: 15px; object-fit: cover;"
             onerror="this.src='<?= $baseUrl ?>/assets/images/avatars/male.webp';">
        <h2 style="margin: 0 0 5px 0; color: #1e3a8a; font-size: 24px; font-weight: bold;"><?= $matchName ?></h2>
        <p style="margin: 0; color: #6b7280; font-size: 14px;"><?= $matchSchool ?></p>
    </div>
    
    <!-- Match Details -->
    <div style="padding: 25px 30px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 12px 0; color: #6b7280; font-size: 15px; border-bottom: 1px solid #f3f4f6;">
                    <strong>📍 Region:</strong>
                </td>
                <td style="padding: 12px 0; color: #111827; font-weight: 600; font-size: 15px; text-align: right; border-bottom: 1px solid #f3f4f6;">
                    <?= $matchRegion ?><?= $matchCircuit ? ' (' . $matchCircuit . ')' : '' ?>
                </td>
            </tr>
            <?php if (!empty($subjectList)): ?>
            <tr>
                <td style="padding: 12px 0; color: #6b7280; font-size: 15px; border-bottom: 1px solid #f3f4f6;">
                    <strong>📚 Subjects:</strong>
                </td>
                <td style="padding: 12px 0; color: #111827; font-weight: 600; font-size: 15px; text-align: right; border-bottom: 1px solid #f3f4f6;">
                    <?= implode(', ', array_slice($subjectList, 0, 3)) ?><?= count($subjectList) > 3 ? '...' : '' ?>
                </td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($gradeList)): ?>
            <tr>
                <td style="padding: 12px 0; color: #6b7280; font-size: 15px;">
                    <strong>🎓 Grades:</strong>
                </td>
                <td style="padding: 12px 0; color: #111827; font-weight: 600; font-size: 15px; text-align: right;">
                    <?= implode(', ', $gradeList) ?>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Match Score Breakdown -->
<div style="background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; padding: 25px; margin: 25px 0;">
    <h3 style="margin: 0 0 20px 0; color: #1e3a8a; font-size: 18px;">Why They Matched:</h3>
    
    <!-- Score Bars -->
    <div style="margin-bottom: 15px;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span style="color: #6b7280; font-size: 14px;">Region Match</span>
            <span style="color: #1e3a8a; font-weight: bold; font-size: 14px;"><?= $regionScore ?>%</span>
        </div>
        <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
            <div style="background: linear-gradient(90deg, #3b82f6, #1e40af); width: <?= $regionScore ?>%; height: 100%;"></div>
        </div>
    </div>
    
    <div style="margin-bottom: 15px;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span style="color: #6b7280; font-size: 14px;">Circuit Proximity</span>
            <span style="color: #1e3a8a; font-weight: bold; font-size: 14px;"><?= $circuitScore ?>%</span>
        </div>
        <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
            <div style="background: linear-gradient(90deg, #8b5cf6, #6366f1); width: <?= $circuitScore ?>%; height: 100%;"></div>
        </div>
    </div>
    
    <div style="margin-bottom: 15px;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span style="color: #6b7280; font-size: 14px;">Subject Match</span>
            <span style="color: #1e3a8a; font-weight: bold; font-size: 14px;"><?= $subjectScore ?>%</span>
        </div>
        <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
            <div style="background: linear-gradient(90deg, #10b981, #059669); width: <?= $subjectScore ?>%; height: 100%;"></div>
        </div>
    </div>
    
    <div style="margin-bottom: 0;">
        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span style="color: #6b7280; font-size: 14px;">Grade Level Match</span>
            <span style="color: #1e3a8a; font-weight: bold; font-size: 14px;"><?= $gradeScore ?>%</span>
        </div>
        <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
            <div style="background: linear-gradient(90deg, #f59e0b, #d97706); width: <?= $gradeScore ?>%; height: 100%;"></div>
        </div>
    </div>
</div>

<?php if ($isPerfectMatch): ?>
<!-- Mutual Interest Highlight -->
<div style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 2px solid #f59e0b; border-radius: 12px; padding: 20px; margin: 20px 0; text-align: center;">
    <div style="font-size: 32px; margin-bottom: 8px;">⭐</div>
    <p style="margin: 0; color: #92400e; font-size: 16px; font-weight: bold;">
        This is a mutual match! You both want each other's regions.
    </p>
</div>
<?php endif; ?>

<!-- Action Tip Box -->
<div style="background: #ecfdf5; border-left: 4px solid #10b981; border-radius: 8px; padding: 20px; margin: 25px 0;">
    <p style="margin: 0; color: #065f46; font-size: 15px; line-height: 1.6;">
        <strong>💡 Quick Tip:</strong> High-quality matches like this don't come often! Log in now to view <?= $matchName ?>'s full profile and start a conversation. Other teachers may also be interested in this match.
    </p>
</div>

<!-- Call-to-Action Buttons -->
<div style="text-align: center; margin: 35px 0;">
    <a href="<?= $profileUrl ?>" 
       style="display: inline-block; background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 16px 40px; border-radius: 12px; text-decoration: none; font-weight: bold; font-size: 17px; box-shadow: 0 4px 14px rgba(30, 64, 175, 0.4); margin: 0 8px 12px 8px;">
        View <?= $matchName ?>'s Full Profile →
    </a>
    <br>
    <a href="<?= $matchesUrl ?>" 
       style="display: inline-block; background: white; color: #1e40af; padding: 16px 40px; border-radius: 12px; text-decoration: none; font-weight: 600; font-size: 17px; border: 2px solid #1e40af; margin: 0 8px;">
        See All My Matches
    </a>
    <br>
    <a href="<?= $chatUrl ?>" 
       style="display: inline-block; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; padding: 16px 40px; border-radius: 12px; text-decoration: none; font-weight: bold; font-size: 17px; box-shadow: 0 4px 14px rgba(245, 158, 11, 0.4); margin: 12px 8px 0 8px;">
        Start a Conversation →
    </a>
</div>

<p style="font-size: 14px; color: #6b7280; line-height: 1.6; margin-top: 30px;">
    If you're no longer looking for a transfer, you can update your preferences in your <a href="<?= $settingsUrl ?>" style="color: #3b82f6; text-decoration: none;">dashboard settings</a>.
</p>

<p style="font-size: 16px; color: #374151; margin-top: 30px; line-height: 1.6;">
    Best of luck with your transfer!<br>
    <strong style="color: #1e3a8a;">The iTransfer Namibia Team</strong>
</p>
