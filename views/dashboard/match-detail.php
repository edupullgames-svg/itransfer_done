<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/PlanHelper.php';
require_once __DIR__ . '/../../includes/DashboardTheme.php';

requireLogin();

$user = Auth::user();
$userId = $user['id'];
$userPlan = PlanHelper::getUserPlan($pdo, $userId);
$isPremium = PlanHelper::isPremium($userPlan);
$isStandard = PlanHelper::isStandardOrHigher($userPlan) && !$isPremium;
$theme = DashboardTheme::getTheme($isPremium, $isStandard);

// Get match_id from URL
$matchId = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;

if (!$matchId) {
    header('Location: ' . BASE_PATH . '/dashboard/matches');
    exit;
}

// Fetch match details
try {
    $stmt = $pdo->prepare("
        SELECT 
            ms.*,
            ua.name as user_a_name, ua.profile_picture_url as user_a_avatar, ua.role as user_a_role,
            ub.name as user_b_name, ub.profile_picture_url as user_b_avatar, ub.role as user_b_role,
            tra.current_region as user_a_current_region, tra.current_circuit as user_a_current_circuit,
            tra.current_school as user_a_current_school, tra.desired_region as user_a_desired_region,
            trb.current_region as user_b_current_region, trb.current_circuit as user_b_current_circuit,
            trb.current_school as user_b_current_school, trb.desired_region as user_b_desired_region
        FROM match_scores ms
        INNER JOIN users ua ON ms.user_a_id = ua.id
        INNER JOIN users ub ON ms.user_b_id = ub.id
        INNER JOIN transfer_requests tra ON ms.request_a_id = tra.id
        INNER JOIN transfer_requests trb ON ms.request_b_id = trb.id
        WHERE ms.id = ? AND (ms.user_a_id = ? OR ms.user_b_id = ?)
    ");
    $stmt->execute([$matchId, $userId, $userId]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$match) {
        header('Location: ' . BASE_PATH . '/dashboard/matches');
        exit;
    }
    
    $isUserA = $match['user_a_id'] == $userId;
    $otherUserId = $isUserA ? $match['user_b_id'] : $match['user_a_id'];
    $otherUserName = $isUserA ? $match['user_b_name'] : $match['user_a_name'];
    $otherUserAvatar = $isUserA ? $match['user_b_avatar'] : $match['user_a_avatar'];
    $otherUserRole = $isUserA ? $match['user_b_role'] : $match['user_a_role'];
    
} catch (Exception $e) {
    die("Error loading match: " . $e->getMessage());
}

require_once __DIR__ . '/../partials/header.php'; 
?>

<div class="min-h-screen <?= $theme['bg'] ?> pt-8 pb-24 lg:pb-12">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Back Button -->
        <a href="<?= BASE_PATH ?>/dashboard/matches" class="inline-flex items-center gap-2 <?= $theme['text'] ?> hover:opacity-70 mb-6 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Back to Matches</span>
        </a>
        
        <!-- Header Card -->
        <div class="<?= $theme['card'] ?> rounded-3xl shadow-xl border p-6 lg:p-8 mb-6">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <?php if ($otherUserAvatar): ?>
                        <img src="<?= BASE_PATH ?>/<?= $otherUserAvatar ?>" alt="<?= htmlspecialchars($otherUserName) ?>" class="h-16 w-16 rounded-2xl object-cover shadow-lg">
                    <?php else: ?>
                        <div class="h-16 w-16 rounded-2xl <?= $isPremium ? 'bg-gradient-to-br from-slate-700 to-slate-600' : 'bg-gradient-to-br from-blue-500 to-purple-600' ?> flex items-center justify-center shadow-lg">
                            <i data-lucide="user" class="w-8 h-8 text-white"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h1 class="text-2xl lg:text-3xl font-bold <?= $theme['text'] ?>"><?= htmlspecialchars($otherUserName) ?></h1>
                        <p class="<?= $theme['textMuted'] ?> capitalize"><?= htmlspecialchars($otherUserRole) ?></p>
                    </div>
                </div>
                
                <div class="text-right">
                    <div class="text-3xl font-bold <?= $isPremium ? 'text-amber-400' : 'text-green-600' ?>"><?= $match['total_score'] ?>%</div>
                    <p class="text-sm <?= $theme['textMuted'] ?>">Match Score</p>
                </div>
            </div>
        </div>
        
        <!-- Score Breakdown -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="<?= $theme['card'] ?> rounded-2xl p-6 border">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm <?= $theme['textMuted'] ?>">Teaching Phase</p>
                    <span class="font-bold <?= $theme['text'] ?>"><?= $match['phase_score'] ?>/40</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="<?= $isPremium ? 'bg-amber-500' : 'bg-blue-600' ?> h-2 rounded-full" style="width: <?= ($match['phase_score']/40)*100 ?>%"></div>
                </div>
            </div>
            
            <div class="<?= $theme['card'] ?> rounded-2xl p-6 border">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm <?= $theme['textMuted'] ?>">Subject Match</p>
                    <span class="font-bold <?= $theme['text'] ?>"><?= $match['subject_score'] ?>/30</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="<?= $isPremium ? 'bg-amber-500' : 'bg-green-600' ?> h-2 rounded-full" style="width: <?= ($match['subject_score']/30)*100 ?>%"></div>
                </div>
            </div>
            
            <div class="<?= $theme['card'] ?> rounded-2xl p-6 border">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm <?= $theme['textMuted'] ?>">Location Match</p>
                    <span class="font-bold <?= $theme['text'] ?>"><?= $match['location_score'] ?>/30</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="<?= $isPremium ? 'bg-amber-500' : 'bg-purple-600' ?> h-2 rounded-full" style="width: <?= ($match['location_score']/30)*100 %>%"></div>
                </div>
            </div>
        </div>
        
        <!-- Side by Side Comparison -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="<?= $theme['card'] ?> rounded-2xl p-6 border">
                <h3 class="text-lg font-bold <?= $theme['text'] ?> mb-4">Your Profile</h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Current Location</p>
                        <p class="font-medium <?= $theme['text'] ?>"><?= $isUserA ? $match['user_a_current_region'] : $match['user_b_current_region'] ?></p>
                    </div>
                    <div>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Desired Location</p>
                        <p class="font-medium <?= $theme['text'] ?>"><?= $isUserA ? $match['user_a_desired_region'] : $match['user_b_desired_region'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="<?= $theme['card'] ?> rounded-2xl p-6 border">
                <h3 class="text-lg font-bold <?= $theme['text'] ?> mb-4"><?= htmlspecialchars($otherUserName) ?>'s Profile</h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Current Location</p>
                        <p class="font-medium <?= $theme['text'] ?>"><?= $isUserA ? $match['user_b_current_region'] : $match['user_a_current_region'] ?></p>
                    </div>
                    <div>
                        <p class="text-sm <?= $theme['textMuted'] ?>">Desired Location</p>
                        <p class="font-medium <?= $theme['text'] ?>"><?= $isUserA ? $match['user_b_desired_region'] : $match['user_a_desired_region'] ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 mt-6">
            <button onclick="sendMessage()" class="flex-1 px-6 py-4 <?= $isPremium ? 'bg-amber-500 text-slate-900 hover:bg-amber-400' : 'bg-blue-600 text-white hover:bg-blue-700' ?> rounded-xl font-bold transition flex items-center justify-center gap-2">
                <i data-lucide="message-circle" class="w-5 h-5"></i>
                Send Message
            </button>
            <button onclick="makeOffer()" class="flex-1 px-6 py-4 <?= $isPremium ? 'bg-slate-700 text-white hover:bg-slate-600' : 'bg-purple-600 text-white hover:bg-purple-700' ?> rounded-xl font-bold transition flex items-center justify-center gap-2">
                <i data-lucide="handshake" class="w-5 h-5"></i>
                Make Offer
            </button>
        </div>
    </div>
</div>

<script>
    const otherUserId = <?= $otherUserId ?>;
    const otherUserName = '<?= addslashes($otherUserName) ?>';
    const BASE_PATH = '<?= BASE_PATH ?>';
    
    function sendMessage() {
        window.location.href = `${BASE_PATH}/dashboard/chat?user_id=${otherUserId}`;
    }
    
    function makeOffer() {
        window.location.href = `${BASE_PATH}/dashboard/escrow?user_id=${otherUserId}`;
    }
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
