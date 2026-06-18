<?php
/**
 * Public Profile View Page
 * Shows detailed public profile of any user
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';
require_once __DIR__ . '/../../includes/AvatarHelper.php';

requireLogin();

$currentUser = Auth::user();
$currentUserId = $currentUser['id'];
$currentUserPlan = PlanHelper::getUserPlan($pdo, $currentUserId);

$viewUserId = $_GET['user_id'] ?? null;
if (!$viewUserId || !is_numeric($viewUserId)) {
    redirect('/dashboard');
}

// Track profile view
try {
    $stmt = $pdo->prepare("INSERT INTO profile_views (viewer_id, viewed_user_id, viewed_at) VALUES (?, ?, NOW())");
    $stmt->execute([$currentUserId, $viewUserId]);
} catch (Exception $e) {
    // Silently fail if tracking fails
}

// Fetch user profile
$stmt = $pdo->prepare("
    SELECT u.*, p.bio, p.current_school_id, p.subjects_taught, p.grades_taught, p.years_experience,
           s.name as school_name, s.region, s.circuit
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    LEFT JOIN schools s ON p.current_school_id = s.id
    WHERE u.id = ?
");
$stmt->execute([$viewUserId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    redirect('/dashboard');
}

$isPremium = PlanHelper::isPremium($currentUserPlan);
$theme = DashboardTheme::getTheme($currentUserPlan);
$avatar = AvatarHelper::getUserAvatar($profile);

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen <?= $theme['bg'] ?> pt-8 pb-24 lg:pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Back Button -->
        <div class="mb-6">
            <button onclick="history.back()" 
                    class="inline-flex items-center gap-2 <?= $theme['textMuted'] ?> hover:<?= str_replace('text-', '', $theme['text']) ?> transition">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
                <span class="font-medium">Back</span>
            </button>
        </div>

        <!-- Profile Card -->
        <div class="<?= $theme['cardSolid'] ?> rounded-3xl shadow-2xl border overflow-hidden">
            <!-- Cover -->
            <div class="h-40 bg-gradient-to-r from-blue-500 to-indigo-600 relative">
                <div class="absolute inset-0 bg-pattern opacity-20"></div>
            </div>

            <!-- Profile Content -->
            <div class="px-6 sm:px-8 pb-8">
                <div class="flex flex-col sm:flex-row items-center sm:items-end gap-5 -mt-16">
                    <!-- Avatar -->
                    <div class="w-32 h-32 rounded-2xl shadow-2xl border-4 <?= $isPremium ? 'border-slate-800' : 'border-white' ?> overflow-hidden">
                        <img src="<?= htmlspecialchars($avatar) ?>" 
                             alt="<?= htmlspecialchars($profile['name']) ?>" 
                             class="w-full h-full object-cover">
                    </div>

                    <!-- Name and Role -->
                    <div class="flex-1 text-center sm:text-left space-y-3 py-2">
                        <h1 class="text-3xl font-black <?= $theme['text'] ?>">
                            <?= htmlspecialchars($profile['name']) ?>
                        </h1>
                        <div class="flex items-center justify-center sm:justify-start gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-500/10 text-blue-500 text-sm font-bold rounded-full">
                                <i data-lucide="briefcase" class="w-4 h-4"></i>
                                <?= ucfirst($profile['role'] ?? 'Teacher') ?>
                            </span>
                            <?php if ($profile['school_name']): ?>
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 <?= $isPremium ? 'bg-slate-700 text-slate-300' : 'bg-slate-100 text-slate-600' ?> text-sm font-semibold rounded-full">
                                <i data-lucide="school" class="w-4 h-4"></i>
                                <?= htmlspecialchars($profile['school_name']) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Message Button -->
                    <?php if ($viewUserId != $currentUserId): ?>
                    <button onclick="openMessageModal(<?= $viewUserId ?>, '<?= htmlspecialchars($profile['name'], ENT_QUOTES) ?>')"
                            class="px-6 py-3.5 <?= $theme['buttonPrimary'] ?> rounded-xl shadow-lg hover:shadow-xl transition-all flex items-center gap-2">
                        <i data-lucide="message-circle" class="w-5 h-5"></i>
                        Send Message
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Profile Details Grid -->
                <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Bio -->
                    <?php if ($profile['bio']): ?>
                    <div class="md:col-span-2 <?= $theme['card'] ?> rounded-xl p-5 border">
                        <h3 class="font-bold <?= $theme['text'] ?> mb-3 flex items-center gap-2">
                            <i data-lucide="user" class="w-5 h-5"></i>
                            About
                        </h3>
                        <p class="<?= $theme['textMuted'] ?> leading-relaxed">
                            <?= nl2br(htmlspecialchars($profile['bio'])) ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <!-- Subjects Taught -->
                    <?php if ($profile['subjects_taught']): 
                        $subjects = json_decode($profile['subjects_taught'], true) ?: [];
                        if (!empty($subjects)):
                    ?>
                    <div class="<?= $theme['card'] ?> rounded-xl p-5 border">
                        <h3 class="font-bold <?= $theme['text'] ?> mb-3 flex items-center gap-2">
                            <i data-lucide="book-open" class="w-5 h-5"></i>
                            Subjects Taught
                        </h3>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($subjects as $subject): ?>
                            <span class="px-3 py-1.5 <?= $isPremium ? 'bg-blue-500/20 text-blue-300' : 'bg-blue-50 text-blue-700' ?> text-sm font-medium rounded-lg">
                                <?= htmlspecialchars($subject) ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; endif; ?>

                    <!-- Grades Taught -->
                    <?php if ($profile['grades_taught']): 
                        $grades = json_decode($profile['grades_taught'], true) ?: [];
                        if (!empty($grades)):
                    ?>
                    <div class="<?= $theme['card'] ?> rounded-xl p-5 border">
                        <h3 class="font-bold <?= $theme['text'] ?> mb-3 flex items-center gap-2">
                            <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                            Grades Taught
                        </h3>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($grades as $grade): ?>
                            <span class="px-3 py-1.5 <?= $isPremium ? 'bg-purple-500/20 text-purple-300' : 'bg-purple-50 text-purple-700' ?> text-sm font-medium rounded-lg">
                                <?= htmlspecialchars($grade) ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; endif; ?>

                    <!-- Experience -->
                    <?php if ($profile['years_experience']): ?>
                    <div class="<?= $theme['card'] ?> rounded-xl p-5 border">
                        <h3 class="font-bold <?= $theme['text'] ?> mb-3 flex items-center gap-2">
                            <i data-lucide="award" class="w-5 h-5"></i>
                            Experience
                        </h3>
                        <p class="text-2xl font-black <?= $theme['text'] ?>">
                            <?= htmlspecialchars($profile['years_experience']) ?> Years
                        </p>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Teaching experience</p>
                    </div>
                    <?php endif; ?>

                    <!-- Location -->
                    <?php if ($profile['region']): ?>
                    <div class="<?= $theme['card'] ?> rounded-xl p-5 border">
                        <h3 class="font-bold <?= $theme['text'] ?> mb-3 flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-5 h-5"></i>
                            Location
                        </h3>
                        <p class="font-semibold <?= $theme['text'] ?>">
                            <?= htmlspecialchars($profile['region']) ?>
                        </p>
                        <?php if ($profile['circuit']): ?>
                        <p class="text-sm <?= $theme['textMuted'] ?>">
                            <?= htmlspecialchars($profile['circuit']) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/mobile-nav.php'; ?>
<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    function openMessageModal(userId, userName) {
        window.location.href = `<?= BASE_PATH ?>/dashboard/chat?user_id=${userId}`;
    }
</script>
