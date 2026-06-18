<?php
$recipientName = htmlspecialchars($recipient_name ?? 'Teacher');
$matchName = htmlspecialchars($match_name ?? 'Your Match');
$matchEmail = htmlspecialchars($match_email ?? '');
$matchPhone = htmlspecialchars($match_phone ?? 'Not provided');
$matchCurrentRegion = htmlspecialchars($match_current_region ?? 'Not specified');
$matchCurrentCircuit = htmlspecialchars($match_current_circuit ?? 'Not specified');
$matchCurrentSchool = htmlspecialchars($match_current_school ?? 'Not specified');
$matchDesiredRegion = htmlspecialchars($match_desired_region ?? 'Not specified');
$matchDesiredCircuit = htmlspecialchars($match_desired_circuit ?? 'Not specified');
$matchSubjects = htmlspecialchars($match_subjects ?? 'Not specified');
$matchGrades = htmlspecialchars($match_grades ?? 'Not specified');
$matchScore = (int)($match_score ?? 0);
$regionScore = (int)($region_score ?? 0);
$circuitScore = (int)($circuit_score ?? 0);
$subjectsScore = (int)($subjects_score ?? 0);
$gradesScore = (int)($grades_score ?? 0);
$viewUrl = $view_url ?? 'https://itransfernamibia.com/views/dashboard/matches.php';

// Determine match quality
$qualityLabel = 'Good Match';
$qualityColor = '#F59E0B';
if ($matchScore >= 85) {
    $qualityLabel = 'Excellent Match';
    $qualityColor = '#10B981';
} elseif ($matchScore >= 70) {
    $qualityLabel = 'Great Match';
    $qualityColor = '#3B82F6';
}
?>

<div style="margin-bottom: 30px;">
    <h1 style="color: #DC2626; font-size: 32px; font-weight: 800; margin: 0 0 10px 0; text-align: center;">
        🎉 Excellent Transfer Match Found!
    </h1>
    <p style="text-align: center; font-size: 18px; color: #6B7280; margin: 0;">
        A <strong style="color: <?php echo $qualityColor; ?>;"><?php echo $matchScore; ?>% compatible</strong> match has been identified for you
    </p>
</div>

<!-- Match Score Badge -->
<div style="background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%); border-radius: 20px; padding: 30px; text-align: center; margin: 30px 0; box-shadow: 0 10px 40px rgba(220, 38, 38, 0.2);">
    <div style="font-size: 64px; font-weight: 900; color: #ffffff; margin-bottom: 10px;">
        <?php echo $matchScore; ?>%
    </div>
    <div style="font-size: 20px; font-weight: 700; color: #ffffff; text-transform: uppercase; letter-spacing: 2px;">
        <?php echo $qualityLabel; ?>
    </div>
</div>

<!-- Introduction -->
<div style="background: #F9FAFB; border-radius: 16px; padding: 25px; margin: 30px 0; border-left: 4px solid #DC2626;">
    <p style="font-size: 16px; color: #374151; line-height: 1.8; margin: 0;">
        <strong>Hi <?php echo $recipientName; ?>,</strong>
    </p>
    <p style="font-size: 16px; color: #374151; line-height: 1.8; margin: 15px 0 0 0;">
        We're excited to notify you that <strong><?php echo $matchName; ?></strong> has been identified as a highly compatible transfer match for you! This match has been carefully analyzed and meets your transfer preferences with a <strong style="color: <?php echo $qualityColor; ?>;"><?php echo $matchScore; ?>% compatibility score</strong>.
    </p>
</div>

<!-- Match Profile Card -->
<div style="background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%); border-radius: 20px; padding: 35px; margin: 30px 0; color: #ffffff; box-shadow: 0 10px 40px rgba(59, 130, 246, 0.3);">
    <h2 style="color: #ffffff; font-size: 24px; font-weight: 800; margin: 0 0 25px 0; text-align: center; border-bottom: 2px solid rgba(255,255,255,0.3); padding-bottom: 15px;">
        👤 Match Profile: <?php echo $matchName; ?>
    </h2>
    
    <!-- Contact Information -->
    <div style="background: rgba(255, 255, 255, 0.15); border-radius: 12px; padding: 20px; margin-bottom: 20px; backdrop-filter: blur(10px);">
        <h3 style="color: #ffffff; font-size: 18px; font-weight: 700; margin: 0 0 15px 0;">
            📧 Contact Information
        </h3>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600; width: 40%;">Email:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;">
                    <a href="mailto:<?php echo $matchEmail; ?>" style="color: #ffffff; text-decoration: underline;">
                        <?php echo $matchEmail; ?>
                    </a>
                </td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600;">Phone:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;">
                    <a href="tel:<?php echo $matchPhone; ?>" style="color: #ffffff; text-decoration: underline;">
                        <?php echo $matchPhone; ?>
                    </a>
                </td>
            </tr>
        </table>
    </div>

    <!-- Current Location -->
    <div style="background: rgba(255, 255, 255, 0.15); border-radius: 12px; padding: 20px; margin-bottom: 20px; backdrop-filter: blur(10px);">
        <h3 style="color: #ffffff; font-size: 18px; font-weight: 700; margin: 0 0 15px 0;">
            📍 Current Location
        </h3>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600; width: 40%;">Region:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;"><?php echo $matchCurrentRegion; ?></td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600;">Circuit:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;"><?php echo $matchCurrentCircuit; ?></td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600;">School:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;"><?php echo $matchCurrentSchool; ?></td>
            </tr>
        </table>
    </div>

    <!-- Desired Location -->
    <div style="background: rgba(255, 255, 255, 0.15); border-radius: 12px; padding: 20px; margin-bottom: 20px; backdrop-filter: blur(10px);">
        <h3 style="color: #ffffff; font-size: 18px; font-weight: 700; margin: 0 0 15px 0;">
            🎯 Desired Location
        </h3>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600; width: 40%;">Region:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;"><?php echo $matchDesiredRegion; ?></td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600;">Circuit:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;"><?php echo $matchDesiredCircuit; ?></td>
            </tr>
        </table>
    </div>

    <!-- Teaching Details -->
    <div style="background: rgba(255, 255, 255, 0.15); border-radius: 12px; padding: 20px; backdrop-filter: blur(10px);">
        <h3 style="color: #ffffff; font-size: 18px; font-weight: 700; margin: 0 0 15px 0;">
            📚 Teaching Details
        </h3>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600; width: 40%;">Subjects:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;"><?php echo $matchSubjects; ?></td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: rgba(255,255,255,0.9); font-weight: 600;">Grades:</td>
                <td style="padding: 8px 0; color: #ffffff; font-weight: 700;"><?php echo $matchGrades; ?></td>
            </tr>
        </table>
    </div>
</div>

<!-- Compatibility Breakdown -->
<div style="background: #F9FAFB; border-radius: 16px; padding: 30px; margin: 30px 0;">
    <h2 style="color: #111827; font-size: 22px; font-weight: 800; margin: 0 0 20px 0; text-align: center;">
        📊 Compatibility Breakdown
    </h2>
    <div style="display: table; width: 100%; border-collapse: collapse;">
        <!-- Region Score -->
        <div style="display: table-row;">
            <div style="display: table-cell; padding: 12px; background: <?php echo $regionScore >= 75 ? '#D1FAE5' : ($regionScore >= 50 ? '#FEF3C7' : '#FEE2E2'); ?>; border-radius: 8px; margin-bottom: 10px;">
                <strong style="color: #111827;">Region Match:</strong>
                <span style="float: right; color: <?php echo $regionScore >= 75 ? '#059669' : ($regionScore >= 50 ? '#D97706' : '#DC2626'); ?>; font-weight: 800; font-size: 18px;">
                    <?php echo $regionScore; ?>%
                </span>
            </div>
        </div>
        <div style="height: 10px;"></div>
        <!-- Circuit Score -->
        <div style="display: table-row;">
            <div style="display: table-cell; padding: 12px; background: <?php echo $circuitScore >= 75 ? '#D1FAE5' : ($circuitScore >= 50 ? '#FEF3C7' : '#FEE2E2'); ?>; border-radius: 8px; margin-bottom: 10px;">
                <strong style="color: #111827;">Circuit Match:</strong>
                <span style="float: right; color: <?php echo $circuitScore >= 75 ? '#059669' : ($circuitScore >= 50 ? '#D97706' : '#DC2626'); ?>; font-weight: 800; font-size: 18px;">
                    <?php echo $circuitScore; ?>%
                </span>
            </div>
        </div>
        <div style="height: 10px;"></div>
        <!-- Subjects Score -->
        <div style="display: table-row;">
            <div style="display: table-cell; padding: 12px; background: <?php echo $subjectsScore >= 75 ? '#D1FAE5' : ($subjectsScore >= 50 ? '#FEF3C7' : '#FEE2E2'); ?>; border-radius: 8px; margin-bottom: 10px;">
                <strong style="color: #111827;">Subjects Match:</strong>
                <span style="float: right; color: <?php echo $subjectsScore >= 75 ? '#059669' : ($subjectsScore >= 50 ? '#D97706' : '#DC2626'); ?>; font-weight: 800; font-size: 18px;">
                    <?php echo $subjectsScore; ?>%
                </span>
            </div>
        </div>
        <div style="height: 10px;"></div>
        <!-- Grades Score -->
        <div style="display: table-row;">
            <div style="display: table-cell; padding: 12px; background: <?php echo $gradesScore >= 75 ? '#D1FAE5' : ($gradesScore >= 50 ? '#FEF3C7' : '#FEE2E2'); ?>; border-radius: 8px;">
                <strong style="color: #111827;">Grades Match:</strong>
                <span style="float: right; color: <?php echo $gradesScore >= 75 ? '#059669' : ($gradesScore >= 50 ? '#D97706' : '#DC2626'); ?>; font-weight: 800; font-size: 18px;">
                    <?php echo $gradesScore; ?>%
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Next Steps -->
<div style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); border-radius: 16px; padding: 30px; margin: 30px 0; color: #ffffff;">
    <h2 style="color: #ffffff; font-size: 22px; font-weight: 800; margin: 0 0 20px 0; text-align: center;">
        🚀 Next Steps
    </h2>
    <ol style="margin: 0; padding-left: 20px; line-height: 2;">
        <li style="margin-bottom: 10px;"><strong>Contact <?php echo $matchName; ?></strong> using the email or phone number provided above</li>
        <li style="margin-bottom: 10px;"><strong>Introduce yourself</strong> and discuss your transfer preferences and teaching details</li>
        <li style="margin-bottom: 10px;"><strong>Verify compatibility</strong> by discussing current and desired locations, subjects, and grades</li>
        <li style="margin-bottom: 10px;"><strong>Coordinate your transfer</strong> through official Ministry of Education channels</li>
    </ol>
</div>

<!-- Call to Action -->
<div style="text-align: center; margin: 40px 0;">
    <a href="<?php echo $viewUrl; ?>" 
       style="display: inline-block; background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%); color: #ffffff; text-decoration: none; padding: 18px 50px; border-radius: 12px; font-size: 18px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; box-shadow: 0 10px 30px rgba(220, 38, 38, 0.3);">
        View Full Match Details →
    </a>
</div>

<!-- Important Note -->
<div style="background: #FEF3C7; border-left: 4px solid #F59E0B; border-radius: 8px; padding: 20px; margin: 30px 0;">
    <p style="margin: 0; color: #92400E; font-size: 14px; line-height: 1.6;">
        <strong>⚠️ Important:</strong> This is an automated match notification. Please reach out directly to <?php echo $matchName; ?> to verify details and discuss your transfer. iTransfer Namibia facilitates connections but does not manage the official transfer process.
    </p>
</div>

<!-- Support -->
<div style="text-align: center; margin: 30px 0;">
    <p style="color: #6B7280; font-size: 14px; line-height: 1.6;">
        Need help? Contact our support team at 
        <a href="mailto:support@itransfernamibia.com" style="color: #DC2626; text-decoration: none; font-weight: 700;">
            support@itransfernamibia.com
        </a>
    </p>
</div>
