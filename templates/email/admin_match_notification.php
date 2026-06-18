<?php
/**
 * INVESTOR-READY MATCH NOTIFICATION EMAIL TEMPLATE
 * Premium Fortune 500 design with stunning visual appeal
 */

$recipientName = $data['recipient_name'] ?? 'Teacher';
$matchName = $data['match_name'] ?? 'A teacher';
$matchEmail = $data['match_email'] ?? '';
$matchPhone = $data['match_phone'] ?? 'Not provided';
$matchPhoto = $data['match_photo'] ?? '';
$matchGender = $data['match_gender'] ?? 'Male';
$matchRole = strtoupper($data['match_role'] ?? 'TEACHER');
$matchTeachingPhase = $data['match_teaching_phase'] ?? '';
$matchSubjects = $data['match_subjects'] ?? 'Not specified';
$matchGrades = $data['match_grades'] ?? 'Not specified';
$matchCurrentRegion = $data['match_current_region'] ?? 'Not specified';
$matchCurrentCircuit = $data['match_current_circuit'] ?? 'Not specified';
$matchCurrentSchool = $data['match_current_school'] ?? 'Not specified';
$matchDesiredRegion = $data['match_desired_region'] ?? 'Not specified';
$matchDesiredCircuit = $data['match_desired_circuit'] ?? 'Not specified';
$matchDesiredSchool = $data['match_desired_school'] ?? 'Not specified';
$matchScore = $data['match_score'] ?? 0;
$regionScore = $data['region_score'] ?? 0;
$circuitScore = $data['circuit_score'] ?? 0;
$subjectsScore = $data['subjects_score'] ?? 0;
$gradesScore = $data['grades_score'] ?? 0;
$viewUrl = $data['view_url'] ?? '#';
$matchUserId = $data['match_user_id'] ?? null;
$profileUrl = $matchUserId ? (defined('BASE_URL') ? BASE_URL : 'https://itransfernamibia.com') . '/dashboard/view-profile?user_id=' . $matchUserId . '&source=email' : '#';

// Default avatar based on gender
if (empty($matchPhoto)) {
    $matchPhoto = "https://itransfernamibia.com/assets/images/avatars/" . 
                  (strtolower($matchGender) === 'female' ? 'female' : 'male') . ".webp";
}

// Determine quality badge
$qualityText = $matchScore >= 85 ? 'Perfect Match' : 
               ($matchScore >= 70 ? 'Excellent Match' : 
               ($matchScore >= 55 ? 'Good Match' : 'Fair Match'));
$qualityColor = $matchScore >= 85 ? '#10b981' : 
                ($matchScore >= 70 ? '#3b82f6' : 
                ($matchScore >= 55 ? '#f59e0b' : '#ef4444'));

// Phase badge color
$phaseColors = [
    'Junior Primary' => 'background: linear-gradient(135deg, #ec4899, #f43f5e);',
    'Upper Primary' => 'background: linear-gradient(135deg, #3b82f6, #06b6d4);',
    'Junior Secondary' => 'background: linear-gradient(135deg, #10b981, #34d399);',
    'Senior Secondary' => 'background: linear-gradient(135deg, #f59e0b, #ef4444);'
];
$phaseBadgeStyle = $phaseColors[$matchTeachingPhase] ?? 'background: #64748b;';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Match Found - iTransfer Namibia</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
    
    <!-- Email Container -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 40px 20px;">
        <tr>
            <td align="center">
                
                <!-- Main Content Card -->
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="max-width: 600px; background: white; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden;">
                    
                    <!-- Header with Gradient -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%); padding: 48px 40px; text-align: center;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td align="center">
                                        <div style="width: 72px; height: 72px; background: white; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 24px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);">
                                            <span style="font-size: 36px;">🎯</span>
                                        </div>
                                        <h1 style="margin: 0; font-size: 32px; font-weight: 800; color: white; letter-spacing: -0.02em; line-height: 1.2;">
                                            Excellent Match Found!
                                        </h1>
                                        <p style="margin: 16px 0 0 0; font-size: 18px; font-weight: 600; color: rgba(255, 255, 255, 0.95); line-height: 1.5;">
                                            We found a <?php echo $qualityText; ?> for your transfer request
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Greeting -->
                    <tr>
                        <td style="padding: 40px 40px 32px 40px;">
                            <p style="margin: 0; font-size: 18px; font-weight: 600; color: #0f172a; line-height: 1.6;">
                                Hello <?php echo htmlspecialchars($recipientName); ?>,
                            </p>
                            <p style="margin: 16px 0 0 0; font-size: 16px; font-weight: 500; color: #475569; line-height: 1.7;">
                                Great news! We've identified a highly compatible match for your transfer request through our intelligent matching algorithm.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Match Score Badge -->
                    <tr>
                        <td style="padding: 0 40px 32px 40px;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td align="center" style="background: linear-gradient(135deg, #f0f9ff, #e0f2fe); border: 2px solid #bae6fd; border-radius: 16px; padding: 24px;">
                                        <div style="width: 96px; height: 96px; background: white; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px; border: 5px solid <?php echo $qualityColor; ?>; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);">
                                            <span style="font-size: 32px; font-weight: 900; color: <?php echo $qualityColor; ?>;">
                                                <?php echo $matchScore; ?>%
                                            </span>
                                        </div>
                                        <div style="display: inline-block; padding: 8px 20px; background: <?php echo $qualityColor; ?>; color: white; border-radius: 9999px; font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                                            <?php echo $qualityText; ?>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Match Profile Card -->
                    <tr>
                        <td style="padding: 0 40px 32px 40px;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background: linear-gradient(135deg, #f8fafc, white); border: 2px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
                                
                                <!-- Profile Header -->
                                <tr>
                                    <td style="padding: 32px; border-bottom: 2px solid #f1f5f9;">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                            <tr>
                                                <td width="80" valign="top">
                                                    <img src="<?php echo htmlspecialchars($matchPhoto); ?>" alt="<?php echo htmlspecialchars($matchName); ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 4px solid white; box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);">
                                                </td>
                                                <td style="padding-left: 20px;" valign="top">
                                                    <h2 style="margin: 0 0 8px 0; font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.2;">
                                                        <?php echo htmlspecialchars($matchName); ?>
                                                    </h2>
                                                    <div style="display: inline-block; padding: 6px 16px; <?php echo $phaseBadgeStyle; ?> color: white; border-radius: 9999px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px;">
                                                        <?php echo htmlspecialchars($matchRole); ?>
                                                    </div>
                                                    <?php if (!empty($matchTeachingPhase)): ?>
                                                    <div style="display: inline-block; padding: 6px 16px; <?php echo $phaseBadgeStyle; ?> color: white; border-radius: 9999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-left: 8px;">
                                                        📚 <?php echo htmlspecialchars($matchTeachingPhase); ?>
                                                    </div>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                
                                <!-- Contact Information -->
                                <tr>
                                    <td style="padding: 24px 32px; background: #fefce8; border-bottom: 2px solid #fef3c7;">
                                        <h3 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 800; color: #78350f; text-transform: uppercase; letter-spacing: 0.075em;">
                                            📞 Contact Information
                                        </h3>
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 8px 0; font-size: 15px; font-weight: 600; color: #92400e;">
                                                    <strong>Email:</strong> <?php echo htmlspecialchars($matchEmail); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 8px 0; font-size: 15px; font-weight: 600; color: #92400e;">
                                                    <strong>Phone:</strong> <?php echo htmlspecialchars($matchPhone); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                
                                <!-- Teaching Profile -->
                                <tr>
                                    <td style="padding: 24px 32px; background: #dbeafe; border-bottom: 2px solid #bfdbfe;">
                                        <h3 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 800; color: #1e3a8a; text-transform: uppercase; letter-spacing: 0.075em;">
                                            📖 Teaching Profile
                                        </h3>
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 8px 0; font-size: 15px; font-weight: 600; color: #1e40af;">
                                                    <strong>Subjects:</strong> <?php echo htmlspecialchars($matchSubjects); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 8px 0; font-size: 15px; font-weight: 600; color: #1e40af;">
                                                    <strong>Grades:</strong> <?php echo htmlspecialchars($matchGrades); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                
                                <!-- Current Location -->
                                <tr>
                                    <td style="padding: 24px 32px; background: #fef2f2; border-bottom: 2px solid #fecaca;">
                                        <h3 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 800; color: #7f1d1d; text-transform: uppercase; letter-spacing: 0.075em;">
                                            📍 Current Location
                                        </h3>
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 15px; font-weight: 600; color: #991b1b;">
                                                    <strong>Region:</strong> <?php echo htmlspecialchars($matchCurrentRegion); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 15px; font-weight: 600; color: #991b1b;">
                                                    <strong>Circuit:</strong> <?php echo htmlspecialchars($matchCurrentCircuit); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 15px; font-weight: 600; color: #991b1b;">
                                                    <strong>School:</strong> <?php echo htmlspecialchars($matchCurrentSchool); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                
                                <!-- Desired Location -->
                                <tr>
                                    <td style="padding: 24px 32px; background: #d1fae5;">
                                        <h3 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 800; color: #065f46; text-transform: uppercase; letter-spacing: 0.075em;">
                                            🎯 Desired Transfer Location
                                        </h3>
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 15px; font-weight: 600; color: #047857;">
                                                    <strong>Region:</strong> <?php echo htmlspecialchars($matchDesiredRegion); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 15px; font-weight: 600; color: #047857;">
                                                    <strong>Circuit:</strong> <?php echo htmlspecialchars($matchDesiredCircuit); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 15px; font-weight: 600; color: #047857;">
                                                    <strong>School:</strong> <?php echo htmlspecialchars($matchDesiredSchool); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Score Breakdown -->
                    <tr>
                        <td style="padding: 0 40px 40px 40px;">
                            <h3 style="margin: 0 0 20px 0; font-size: 18px; font-weight: 800; color: #0f172a;">
                                📊 Match Score Breakdown
                            </h3>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td width="25%" style="padding: 16px; background: linear-gradient(135deg, #dbeafe, #bfdbfe); border-radius: 12px; text-align: center; margin: 0 4px;">
                                        <div style="font-size: 28px; font-weight: 900; color: #1e40af; margin-bottom: 4px;">
                                            <?php echo $regionScore; ?>%
                                        </div>
                                        <div style="font-size: 12px; font-weight: 700; color: #1e3a8a; text-transform: uppercase; letter-spacing: 0.05em;">
                                            Region
                                        </div>
                                    </td>
                                    <td width="25%" style="padding: 16px; background: linear-gradient(135deg, #d1fae5, #a7f3d0); border-radius: 12px; text-align: center; margin: 0 4px;">
                                        <div style="font-size: 28px; font-weight: 900; color: #065f46; margin-bottom: 4px;">
                                            <?php echo $circuitScore; ?>%
                                        </div>
                                        <div style="font-size: 12px; font-weight: 700; color: #064e3b; text-transform: uppercase; letter-spacing: 0.05em;">
                                            Circuit
                                        </div>
                                    </td>
                                    <td width="25%" style="padding: 16px; background: linear-gradient(135deg, #fef3c7, #fde68a); border-radius: 12px; text-align: center; margin: 0 4px;">
                                        <div style="font-size: 28px; font-weight: 900; color: #92400e; margin-bottom: 4px;">
                                            <?php echo $subjectsScore; ?>%
                                        </div>
                                        <div style="font-size: 12px; font-weight: 700; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em;">
                                            Subjects
                                        </div>
                                    </td>
                                    <td width="25%" style="padding: 16px; background: linear-gradient(135deg, #fce7f3, #fbcfe8); border-radius: 12px; text-align: center;">
                                        <div style="font-size: 28px; font-weight: 900; color: #9f1239; margin-bottom: 4px;">
                                            <?php echo $gradesScore; ?>%
                                        </div>
                                        <div style="font-size: 12px; font-weight: 700; color: #831843; text-transform: uppercase; letter-spacing: 0.05em;">
                                            Grades
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- CTA Button -->
                    <tr>
                        <td style="padding: 0 40px 48px 40px;" align="center">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <!-- Primary CTA: View Full Match Details -->
                                    <td width="48%" style="padding-right: 8px;">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                            <tr>
                                                <td style="background: linear-gradient(135deg, #2563eb, #7c3aed); border-radius: 12px; box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);">
                                                    <a href="<?php echo htmlspecialchars($viewUrl); ?>" style="display: block; padding: 18px 24px; color: white; text-decoration: none; font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; text-align: center;">
                                                        📋 View Match Details
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <!-- Secondary CTA: View Teacher Profile -->
                                    <td width="48%" style="padding-left: 8px;">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                            <tr>
                                                <td style="background: linear-gradient(135deg, #10b981, #059669); border-radius: 12px; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);">
                                                    <a href="<?php echo htmlspecialchars($profileUrl); ?>" style="display: block; padding: 18px 24px; color: white; text-decoration: none; font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; text-align: center;">
                                                        👤 View Full Profile
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            <!-- Add helpful text under buttons -->
                            <p style="margin: 16px 0 0 0; font-size: 13px; font-weight: 500; color: #64748b; line-height: 1.5;">
                                Click "View Full Profile" to see complete teaching history, qualifications, and more details about this teacher.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="padding: 32px 40px; background: linear-gradient(135deg, #f8fafc, #f1f5f9); border-top: 2px solid #e2e8f0; text-align: center;">
                            <p style="margin: 0 0 16px 0; font-size: 14px; font-weight: 600; color: #64748b; line-height: 1.6;">
                                iTransfer Namibia - Simplifying Teacher Transfers
                            </p>
                            <p style="margin: 0; font-size: 12px; font-weight: 500; color: #94a3b8; line-height: 1.5;">
                                This is an automated notification. Please do not reply to this email.
                            </p>
                        </td>
                    </tr>
                    
                </table>
                
            </td>
        </tr>
    </table>
    
</body>
</html>
