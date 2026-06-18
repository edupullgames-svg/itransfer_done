<h2 style="color: #3b82f6;">🎯 New Match Found!</h2>

<p>Dear <?php echo htmlspecialchars($name); ?>,</p>

<p>Excellent news! We found a potential transfer match for you based on your preferences.</p>

<div class="info-box">
    <h3 style="color: #1e40af; margin-top: 0;">Match Details</h3>
    <table class="info-table" style="margin: 0;">
        <tr>
            <td>Teacher Name:</td>
            <td><strong><?php echo htmlspecialchars($match_teacher_name); ?></strong></td>
        </tr>
        <tr>
            <td>Role:</td>
            <td><?php echo htmlspecialchars($match_role); ?></td>
        </tr>
        <tr>
            <td>Current School:</td>
            <td><?php echo htmlspecialchars($match_current_school); ?></td>
        </tr>
        <tr>
            <td>Region:</td>
            <td><?php echo htmlspecialchars($match_region); ?></td>
        </tr>
        <?php if (isset($match_subjects)): ?>
        <tr>
            <td>Subjects:</td>
            <td><?php echo htmlspecialchars($match_subjects); ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<div class="warning-box">
    <p style="color: #78350f; margin: 0; font-weight: 600;">⚡ Act fast! Matches are time-sensitive.</p>
</div>

<div style="text-align: center; margin: 30px 0;">
    <a href="https://itransfernamibia.com/dashboard/matches" class="button">View Match Details</a>
</div>

<p>Log in to your dashboard to view the full profile and initiate contact.</p>

<p>Best regards,<br><strong>The iTransfer Team</strong></p>
