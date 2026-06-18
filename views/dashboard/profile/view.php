<?php
require_once __DIR__ . '/../../../config.php';
requireLogin();

$matchUserId = $_GET['id'] ?? null;

if (!$matchUserId) {
    header('Location: ' . BASE_PATH . '/dashboard/matches');
    exit;
}

// Get matched user's profile
$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.name,
        u.email,
        u.profile_picture,
        u.created_at,
        p.bio,
        p.subjects_taught,
        p.grades_taught,
        p.years_experience,
        p.qualifications,
        s.name as current_school,
        c.name as current_circuit,
        r.name as current_region,
        tr.id as request_id,
        tr.reason,
        tr.current_school as tr_current_school,
        tr.current_circuit as tr_current_circuit,
        tr.current_region as tr_current_region,
        tr.desired_school,
        tr.desired_circuit,
        tr.desired_region,
        GROUP_CONCAT(DISTINCT rd.name) as desired_regions
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    LEFT JOIN schools s ON p.current_school_id = s.id
    LEFT JOIN circuits c ON s.circuit_id = c.id
    LEFT JOIN regions r ON c.region_id = r.id
    LEFT JOIN transfer_requests tr ON u.id = tr.user_id AND tr.status = 'active'
    LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
    LEFT JOIN regions rd ON trd.region_id = rd.id
    WHERE u.id = ?
    GROUP BY u.id
");
$stmt->execute([$matchUserId]);
$matchedUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$matchedUser) {
    header('Location: ' . BASE_PATH . '/dashboard/matches');
    exit;
}

// Get match score between current user and matched user
$currentUserId = $_SESSION['user_id'];
$scoreStmt = $pdo->prepare("
    SELECT total_score, region_score, circuit_score, subject_score, grade_score, is_mutual_match
    FROM match_scores
    WHERE (user_a_id = ? AND user_b_id = ?) OR (user_a_id = ? AND user_b_id = ?)
    ORDER BY last_calculated DESC
    LIMIT 1
");
$scoreStmt->execute([$currentUserId, $matchUserId, $matchUserId, $currentUserId]);
$matchScore = $scoreStmt->fetch(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../partials/header.php';
require_once __DIR__ . '/../../../includes/AvatarHelper.php';

$avatar = AvatarHelper::getUserAvatar($matchedUser['profile_picture'], $matchedUser['name']);
$subjectList = $matchedUser['subjects_taught'] ? explode(',', $matchedUser['subjects_taught']) : [];
$gradeList = $matchedUser['grades_taught'] ? explode(',', $matchedUser['grades_taught']) : [];
$desiredRegionsList = $matchedUser['desired_regions'] ? explode(',', $matchedUser['desired_regions']) : [];
?>

<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-purple-50 py-8">
    <div class="max-w-4xl mx-auto px-4">
        <!-- Back Button -->
        <a href="<?= BASE_PATH ?>/dashboard/matches" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 mb-6 font-medium">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
            Back to Matches
        </a>

        <!-- Match Score Banner -->
        <?php if ($matchScore): ?>
        <div class="bg-gradient-to-r from-purple-600 to-blue-600 text-white rounded-2xl p-6 mb-6 shadow-xl">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h3 class="text-2xl font-bold mb-1"><?= $matchScore['total_score'] ?>% Match</h3>
                    <p class="text-purple-100">
                        <?php if ($matchScore['is_mutual_match']): ?>
                            ⭐ Mutual Interest Match!
                        <?php elseif ($matchScore['total_score'] >= 95): ?>
                            Perfect compatibility with your preferences
                        <?php elseif ($matchScore['total_score'] >= 89): ?>
                            Excellent compatibility with your preferences
                        <?php else: ?>
                            Good compatibility with your preferences
                        <?php endif; ?>
                    </p>
                </div>
                <!-- Fixed chat link to use user_id parameter -->
                <a href="<?= BASE_PATH ?>/dashboard/chat?user_id=<?= $matchedUser['id'] ?>" 
                   class="bg-white text-purple-600 px-6 py-3 rounded-full font-semibold hover:bg-purple-50 transition-all shadow-lg">
                    <i data-lucide="message-circle" class="w-5 h-5 inline mr-2"></i>
                    Send Message
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <!-- Header Section -->
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 p-8 text-center">
                <img src="<?= $avatar ?>" alt="<?= htmlspecialchars($matchedUser['name']) ?>" 
                     class="w-32 h-32 rounded-full border-4 border-white shadow-2xl mx-auto mb-4 object-cover">
                <h1 class="text-3xl font-bold text-white mb-2"><?= htmlspecialchars($matchedUser['name']) ?></h1>
                <p class="text-blue-100 text-lg"><?= htmlspecialchars($matchedUser['current_school'] ?? 'Teacher') ?></p>
            </div>

            <!-- Profile Content -->
            <div class="p-8">
                <!-- About Section -->
                <?php if ($matchedUser['bio']): ?>
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="user" class="w-6 h-6 text-blue-600"></i>
                        About
                    </h2>
                    <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($matchedUser['bio'])) ?></p>
                </div>
                <?php endif; ?>

                <!-- Current Location -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-6 h-6 text-blue-600"></i>
                        Current Location
                    </h2>
                    <div class="bg-blue-50 rounded-xl p-4">
                        <p class="text-gray-800 font-semibold"><?= htmlspecialchars($matchedUser['tr_current_school'] ?: $matchedUser['current_school'] ?: 'Not specified') ?></p>
                        <p class="text-gray-600"><?= htmlspecialchars($matchedUser['tr_current_circuit'] ?: $matchedUser['current_circuit'] ?: '') ?>, <?= htmlspecialchars($matchedUser['tr_current_region'] ?: $matchedUser['current_region'] ?: '') ?></p>
                    </div>
                </div>

                <!-- Transfer Request -->
                <?php if ($matchedUser['request_id']): ?>
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="arrow-right-left" class="w-6 h-6 text-blue-600"></i>
                        Transfer Request
                    </h2>
                    <div class="bg-purple-50 rounded-xl p-4">
                        <p class="text-gray-800 font-semibold mb-2">Wants to transfer to:</p>
                        <div class="bg-white rounded-lg p-3 mb-3">
                            <p class="text-sm text-gray-600">Region: <span class="font-semibold text-gray-900"><?= htmlspecialchars($matchedUser['desired_region'] ?: 'Not specified') ?></span></p>
                            <?php if ($matchedUser['desired_circuit']): ?>
                                <p class="text-sm text-gray-600">Circuit: <span class="font-semibold text-gray-900"><?= htmlspecialchars($matchedUser['desired_circuit']) ?></span></p>
                            <?php endif; ?>
                            <?php if ($matchedUser['desired_school']): ?>
                                <p class="text-sm text-gray-600">School: <span class="font-semibold text-gray-900"><?= htmlspecialchars($matchedUser['desired_school']) ?></span></p>
                            <?php endif; ?>
                        </div>
                        <?php if ($desiredRegionsList && count($desiredRegionsList) > 0): ?>
                        <div class="flex flex-wrap gap-2 mb-4">
                            <?php foreach ($desiredRegionsList as $region): ?>
                                <?php if (trim($region)): ?>
                                <span class="bg-purple-200 text-purple-800 px-3 py-1 rounded-full text-sm font-medium"><?= htmlspecialchars(trim($region)) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($matchedUser['reason']): ?>
                            <p class="text-gray-700 text-sm"><strong>Reason:</strong> <?= htmlspecialchars($matchedUser['reason']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Teaching Details -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i data-lucide="book-open" class="w-6 h-6 text-blue-600"></i>
                        Teaching Details
                    </h2>
                    <div class="grid md:grid-cols-2 gap-4">
                        <?php if (!empty($subjectList)): ?>
                        <div class="bg-green-50 rounded-xl p-4">
                            <p class="text-gray-800 font-semibold mb-2">Subjects:</p>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($subjectList as $subject): ?>
                                    <span class="bg-green-200 text-green-800 px-3 py-1 rounded-full text-sm"><?= htmlspecialchars(trim($subject)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($gradeList)): ?>
                        <div class="bg-orange-50 rounded-xl p-4">
                            <p class="text-gray-800 font-semibold mb-2">Grade Levels:</p>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($gradeList as $grade): ?>
                                    <span class="bg-orange-200 text-orange-800 px-3 py-1 rounded-full text-sm"><?= htmlspecialchars(trim($grade)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Experience & Qualifications -->
                <div class="grid md:grid-cols-2 gap-6 mb-8">
                    <?php if ($matchedUser['years_experience']): ?>
                    <div class="bg-gray-50 rounded-xl p-4">
                        <p class="text-gray-600 text-sm mb-1">Experience</p>
                        <p class="text-gray-900 font-bold text-2xl"><?= htmlspecialchars($matchedUser['years_experience']) ?> years</p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($matchedUser['qualifications']): ?>
                    <div class="bg-gray-50 rounded-xl p-4">
                        <p class="text-gray-600 text-sm mb-1">Qualifications</p>
                        <p class="text-gray-900 font-semibold"><?= htmlspecialchars($matchedUser['qualifications']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Match Score Breakdown -->
                <?php if ($matchScore): ?>
                <div class="bg-gradient-to-br from-blue-50 to-purple-50 rounded-xl p-6">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">Why You Matched</h2>
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-700">Region Match</span>
                                <span class="font-bold text-blue-600"><?= $matchScore['region_score'] ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3">
                                <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3 rounded-full" style="width: <?= $matchScore['region_score'] ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-700">Circuit Proximity</span>
                                <span class="font-bold text-purple-600"><?= $matchScore['circuit_score'] ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3">
                                <div class="bg-gradient-to-r from-purple-500 to-purple-600 h-3 rounded-full" style="width: <?= $matchScore['circuit_score'] ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-700">Subject Match</span>
                                <span class="font-bold text-green-600"><?= $matchScore['subject_score'] ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3">
                                <div class="bg-gradient-to-r from-green-500 to-green-600 h-3 rounded-full" style="width: <?= $matchScore['subject_score'] ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-700">Grade Level Match</span>
                                <span class="font-bold text-orange-600"><?= $matchScore['grade_score'] ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3">
                                <div class="bg-gradient-to-r from-orange-500 to-orange-600 h-3 rounded-full" style="width: <?= $matchScore['grade_score'] ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="flex gap-4 mt-8">
                    <!-- Fixed chat link parameter -->
                    <a href="<?= BASE_PATH ?>/dashboard/chat?user_id=<?= $matchedUser['id'] ?>" 
                       class="flex-1 bg-gradient-to-r from-blue-600 to-purple-600 text-white px-6 py-4 rounded-xl font-semibold hover:from-blue-700 hover:to-purple-700 transition-all shadow-lg text-center">
                        <i data-lucide="message-circle" class="w-5 h-5 inline mr-2"></i>
                        Start Conversation
                    </a>
                    <a href="<?= BASE_PATH ?>/dashboard/matches" 
                       class="flex-1 bg-gray-100 text-gray-700 px-6 py-4 rounded-xl font-semibold hover:bg-gray-200 transition-all text-center">
                        View All Matches
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../../partials/footer.php'; ?>
