<?php 
require_once __DIR__ . '/../config.php';
requireLogin();

// Get user's plan from session
$userPlan = $_SESSION['subscription_plan'] ?? $_SESSION['user_package'] ?? 'free';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Profile - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="<?= BASE_PATH ?>/public/css/animations.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3 { font-family: 'Poppins', sans-serif; }
        .step-content { display: none; }
        .step-content.active { display: block; animation: fadeIn 0.5s ease-out; }
        .progress-bar { transition: width 0.5s ease-in-out; }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-20px); } }
        .float-animation { animation: float 3s ease-in-out infinite; }
        
        .custom-radio:checked + div {
            border-color: #3b82f6;
            background-color: #eff6ff;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.1), 0 2px 4px -1px rgba(59, 130, 246, 0.06);
        }
        .custom-radio:checked + div .check-icon {
            opacity: 1;
            transform: scale(1);
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        .animate-float { animation: float 3s ease-in-out infinite; }
        
        @keyframes confetti-fall {
            0% { transform: translateY(-100%) rotate(0deg); opacity: 1; }
            100% { transform: translateY(100vh) rotate(720deg); opacity: 0; }
        }
        .confetti {
            position: fixed;
            width: 10px;
            height: 10px;
            background-color: #f00;
            animation: confetti-fall 3s linear forwards;
            z-index: 50;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 via-white to-purple-50 min-h-screen flex flex-col">

<div class="fixed inset-0 pointer-events-none overflow-hidden">
    <div class="absolute top-0 left-0 w-full h-full bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMSIgY3k9IjEiIHI9IjEiIGZpbGw9IiNlNTVhYjYiIGZpbGwtb3BhY2l0eT0iMC4xIi8+PC9zdmc+')] opacity-30 z-0"></div>
    <div class="absolute -top-24 -right-24 w-96 h-96 bg-blue-200 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob"></div>
    <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-purple-200 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob animation-delay-2000"></div>
</div>

<div class="flex-grow flex items-center justify-center p-4 py-8 relative z-10">
    <div class="max-w-5xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row min-h-screen md:min-h-[650px] border border-gray-100">
        
        <!-- Left Side: Visual & Progress -->
        <div class="hidden md:flex md:w-2/5 bg-gradient-to-br from-blue-900 via-blue-800 to-purple-900 p-8 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="absolute inset-0 opacity-10 z-0">
                <div class="absolute top-10 left-10 w-32 h-32 bg-yellow-400 rounded-full blur-3xl animate-pulse"></div>
                <div class="absolute bottom-20 right-10 w-40 h-40 bg-purple-400 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
            </div>
            
            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-8">
                    <img class="h-10 w-auto rounded-lg" src="/images/itransfer-20logo.png" alt="Logo">
                    <div>
                        <div class="font-bold text-lg">iTransfer</div>
                        <div class="text-xs text-yellow-400 font-semibold">NAMIBIA</div>
                    </div>
                </div>
                
                <div class="mb-8 flex items-center justify-center" id="step-illustration">
                    <div class="w-48 h-48 bg-white/10 backdrop-blur-sm rounded-3xl flex items-center justify-center float-animation">
                        <i data-lucide="sparkles" class="w-24 h-24 text-yellow-400"></i>
                    </div>
                </div>
                
                <h2 class="text-3xl font-bold mb-4 leading-tight" id="step-title">Welcome Aboard!</h2>
                <p class="text-blue-200 text-sm leading-relaxed" id="step-desc">Let's get your profile set up so we can find your perfect teaching match.</p>
                
                <!-- Show user's selected plan badge -->
                <div class="mt-6 p-4 bg-white/10 backdrop-blur-sm rounded-xl">
                    <div class="text-xs text-blue-300 mb-2">Your Selected Plan</div>
                    <?php if ($userPlan === 'premium'): ?>
                    <div class="inline-flex items-center gap-2 bg-gradient-to-r from-amber-500 to-orange-500 text-black font-bold px-4 py-2 rounded-full">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        PREMIUM
                    </div>
                    <?php elseif ($userPlan === 'standard'): ?>
                    <div class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-500 to-indigo-500 text-white font-bold px-4 py-2 rounded-full">
                        STANDARD
                    </div>
                    <?php else: ?>
                    <div class="inline-flex items-center gap-2 bg-gray-200 text-gray-700 font-bold px-4 py-2 rounded-full">
                        FREE
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="relative z-10 mt-auto">
                <div class="flex justify-between text-xs font-medium text-blue-300 mb-2">
                    <span>Progress</span>
                    <span id="progress-text">0%</span>
                </div>
                <div class="w-full bg-blue-800/50 rounded-full h-3 overflow-hidden">
                    <div id="progress-bar" class="bg-gradient-to-r from-yellow-400 to-yellow-500 h-3 rounded-full progress-bar shadow-lg" style="width: 0%"></div>
                </div>
                
                <div class="mt-8 flex items-center gap-3 text-xs text-blue-300">
                    <div class="w-10 h-10 rounded-full bg-blue-800/50 backdrop-blur-sm flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <p>Your data is secure and only shared with matched transfers.</p>
                </div>
            </div>
        </div>

        <!-- Right Side: Form Steps -->
        <div class="w-full md:w-3/5 p-6 md:p-12 relative bg-gradient-to-br from-white to-gray-50">
            
            <div class="md:hidden mb-8">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <img class="h-8 w-auto rounded-lg" src="/images/itransfer-20logo.png" alt="Logo">
                        <span class="font-bold text-gray-900">iTransfer</span>
                    </div>
                    <div class="text-xs font-bold text-blue-600 bg-blue-50 px-3 py-1 rounded-full border border-blue-100">
                        Step <span id="mobile-step-number">1</span>/5
                    </div>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2 mb-2 overflow-hidden">
                    <div id="mobile-progress-bar" class="bg-gradient-to-r from-blue-600 to-purple-600 h-2 rounded-full transition-all duration-500" style="width: 0%"></div>
                </div>
                <h2 class="text-xl font-bold text-gray-900 leading-tight" id="mobile-step-title">Welcome Aboard!</h2>
            </div>

            <form id="onboardingForm" class="h-full flex flex-col">
                
                <!-- Step 1: Welcome -->
                <div class="step-content active" data-step="1">
                    <div class="text-center py-10">
                        <div class="w-32 h-32 bg-gradient-to-br from-blue-100 to-purple-100 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                            <i data-lucide="graduation-cap" class="w-16 h-16 text-blue-600 animate-bounce"></i>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-900 mb-4">Hello, Educator!</h3>
                        <p class="text-gray-600 mb-8 max-w-md mx-auto leading-relaxed">We're excited to help you with your transfer journey. This quick 4-step setup will help us understand your needs and match you with the right opportunities across Namibia.</p>
                        
                        <!-- Show plan-specific message -->
                        <?php if ($userPlan !== 'free'): ?>
                        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6 max-w-md mx-auto">
                            <div class="flex items-center gap-2 text-amber-800">
                                <i data-lucide="info" class="w-5 h-5"></i>
                                <span class="text-sm font-medium">
                                    After completing your profile, you'll be directed to complete your <strong><?= ucfirst($userPlan) ?></strong> plan payment.
                                </span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center justify-center gap-2 mb-8">
                            <div class="flex items-center gap-1 text-sm text-gray-500">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                                <span>Takes 3-5 minutes</span>
                            </div>
                        </div>
                        <button type="button" onclick="nextStep()" class="bg-gradient-to-r from-blue-900 to-blue-800 text-white px-10 py-4 rounded-xl font-bold hover:from-blue-800 hover:to-blue-700 transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-1 inline-flex items-center gap-2">
                            Let's Get Started
                            <i data-lucide="arrow-right" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Current Location -->
                <div class="step-content" data-step="2">
                    <div class="mb-6">
                        <div class="inline-flex items-center gap-2 bg-blue-50 text-blue-700 px-4 py-2 rounded-full text-sm font-semibold mb-4">
                            <i data-lucide="map-pin" class="w-4 h-4"></i>
                            Step 1 of 4
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Where are you currently teaching?</h3>
                        <p class="text-gray-600 text-sm">This helps us verify your position and find suitable matches.</p>
                    </div>
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Region</label>
                            <select name="current_region_id" id="currentRegion" required class="w-full px-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white transition-all">
                                <option value="">Select your region</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Circuit</label>
                            <select name="current_circuit_id" id="currentCircuit" required class="w-full px-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white transition-all" disabled>
                                <option value="">Select region first</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">School</label>
                            <select name="current_school_id" id="currentSchool" required class="w-full px-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white transition-all" disabled>
                                <option value="">Select circuit first</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Professional Details -->
                <div class="step-content" data-step="3">
                    <div class="mb-6">
                        <div class="inline-flex items-center gap-2 bg-purple-50 text-purple-700 px-4 py-2 rounded-full text-sm font-semibold mb-4">
                            <i data-lucide="briefcase" class="w-4 h-4"></i>
                            Step 2 of 4
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Tell us about your qualifications</h3>
                        <p class="text-gray-600 text-sm">Help us understand your expertise and teaching experience.</p>
                    </div>
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Highest Qualification</label>
                            <select name="qualification" required class="w-full px-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white transition-all">
                                <option value="">Select your qualification</option>
                                <option value="Certificate">Certificate</option>
                                <option value="Diploma">Diploma</option>
                                <option value="Bachelor's Degree">Bachelor's Degree</option>
                                <option value="Honours Degree">Honours Degree</option>
                                <option value="Master's Degree">Master's Degree</option>
                                <option value="Doctorate">Doctorate</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Years of Experience</label>
                            <input type="number" name="years_experience" min="0" max="50" required class="w-full px-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" placeholder="e.g. 5">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Subjects You Teach</label>
                            <div class="border-2 border-gray-200 rounded-xl p-4 max-h-56 overflow-y-auto bg-gray-50" id="subjects-container">
                                <div class="flex items-center justify-center py-8">
                                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 mt-2 flex items-center gap-1">
                                <i data-lucide="info" class="w-3 h-3"></i>
                                Select all subjects that apply
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Preferences -->
                <div class="step-content" data-step="4">
                    <div class="mb-6">
                        <div class="inline-flex items-center gap-2 bg-green-50 text-green-700 px-4 py-2 rounded-full text-sm font-semibold mb-4">
                            <i data-lucide="target" class="w-4 h-4"></i>
                            Step 3 of 4
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Where do you want to go?</h3>
                        <p class="text-gray-600 text-sm">Select your preferred regions for transfer opportunities.</p>
                    </div>
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-3">Preferred Regions <span class="text-gray-400 font-normal">(Select up to 3)</span></label>
                            <div class="grid grid-cols-2 gap-3 max-h-64 overflow-y-auto p-1" id="preferred-regions-container">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Reason for Transfer <span class="text-gray-400 font-normal">(Optional)</span></label>
                            <textarea name="transfer_reason" rows="4" class="w-full px-4 py-3.5 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all resize-none" placeholder="e.g., Family relocation, career advancement, closer to home..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Step 5: Completion -->
                <div class="step-content" data-step="5">
                    <div class="text-center py-10">
                        <div class="w-32 h-32 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg animate-pulse">
                            <i data-lucide="check-circle" class="w-16 h-16 text-green-600"></i>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-900 mb-4">Profile Complete!</h3>
                        <p class="text-gray-600 mb-8 max-w-md mx-auto leading-relaxed">Your profile has been set up successfully.</p>
                        
                        <!-- Show different completion message based on plan -->
                        <?php if ($userPlan === 'premium'): ?>
                        <div class="bg-gradient-to-r from-amber-50 to-orange-50 border-2 border-amber-200 rounded-xl p-6 mb-8 max-w-md mx-auto">
                            <div class="flex items-center justify-center gap-2 mb-3">
                                <svg class="w-6 h-6 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                <span class="font-bold text-amber-800">PREMIUM PLAN</span>
                            </div>
                            <p class="text-sm text-amber-700 mb-4">Complete your payment to unlock all premium features including unlimited posts, priority matching, and featured profile.</p>
                            <div class="text-2xl font-bold text-amber-600">N$200/month</div>
                        </div>
                        <button type="submit" class="bg-gradient-to-r from-amber-500 to-orange-500 text-black px-10 py-4 rounded-xl font-bold hover:from-amber-400 hover:to-orange-400 transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-1 inline-flex items-center gap-2">
                            Complete Payment
                            <i data-lucide="credit-card" class="w-5 h-5"></i>
                        </button>
                        
                        <?php elseif ($userPlan === 'standard'): ?>
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-xl p-6 mb-8 max-w-md mx-auto">
                            <div class="flex items-center justify-center gap-2 mb-3">
                                <i data-lucide="zap" class="w-6 h-6 text-blue-500"></i>
                                <span class="font-bold text-blue-800">STANDARD PLAN</span>
                            </div>
                            <p class="text-sm text-blue-700 mb-4">Complete your payment to unlock standard features including more visibility, enhanced messaging, and email support.</p>
                            <div class="text-2xl font-bold text-blue-600">N$100/month</div>
                        </div>
                        <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-10 py-4 rounded-xl font-bold hover:from-blue-500 hover:to-indigo-500 transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-1 inline-flex items-center gap-2">
                            Complete Payment
                            <i data-lucide="credit-card" class="w-5 h-5"></i>
                        </button>
                        
                        <?php else: ?>
                        <div class="bg-green-50 border-2 border-green-200 rounded-xl p-6 mb-8 max-w-md mx-auto">
                            <div class="flex items-center justify-center gap-2 mb-3">
                                <i data-lucide="check-circle" class="w-6 h-6 text-green-500"></i>
                                <span class="font-bold text-green-800">FREE PLAN</span>
                            </div>
                            <p class="text-sm text-green-700">You're all set! Start browsing transfer requests and connect with educators across Namibia.</p>
                        </div>
                        <button type="submit" class="bg-gradient-to-r from-blue-900 to-blue-800 text-white px-10 py-4 rounded-xl font-bold hover:from-blue-800 hover:to-blue-700 transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-1 inline-flex items-center gap-2">
                            Go to Dashboard
                            <i data-lucide="arrow-right" class="w-5 h-5"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="mt-auto pt-8 flex justify-between items-center" id="nav-buttons" style="display: none;">
                    <button type="button" onclick="prevStep()" class="text-gray-600 font-semibold hover:text-gray-900 px-6 py-3 rounded-xl hover:bg-gray-100 transition-all inline-flex items-center gap-2">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        Back
                    </button>
                    <button type="button" onclick="nextStep()" class="bg-gradient-to-r from-blue-900 to-blue-800 text-white px-8 py-3 rounded-xl font-bold hover:from-blue-800 hover:to-blue-700 transition-all shadow-lg hover:shadow-xl inline-flex items-center gap-2">
                        Continue
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg transform translate-y-20 opacity-0 transition-all duration-300 z-50 flex items-center gap-2">
    <i data-lucide="check-circle" class="w-5 h-5"></i>
    <span id="toast-message">Success!</span>
</div>

<script>
    let currentStep = 1;
    const totalSteps = 5;
    const userPlan = '<?= $userPlan ?>';

    const stepTitles = {
        1: 'Welcome Aboard!',
        2: 'Current Location',
        3: 'Your Qualifications',
        4: 'Transfer Preferences',
        5: 'All Set!'
    };

    const stepDescriptions = {
        1: "Let's get your profile set up so we can find your perfect teaching match.",
        2: "Tell us where you're currently teaching so we can verify your position.",
        3: "Share your qualifications and expertise to find the best matches.",
        4: "Select where you'd like to be transferred to.",
        5: userPlan === 'free' 
            ? "You're ready to explore! Head to your dashboard to start browsing."
            : "Complete your payment to activate your " + userPlan + " plan benefits."
    };

    const stepIcons = {
        1: 'sparkles',
        2: 'map-pin',
        3: 'briefcase',
        4: 'target',
        5: 'check-circle'
    };

    function updateProgress() {
        const progress = ((currentStep - 1) / (totalSteps - 1)) * 100;
        document.getElementById('progress-bar').style.width = progress + '%';
        document.getElementById('progress-text').textContent = Math.round(progress) + '%';
        document.getElementById('mobile-progress-bar').style.width = progress + '%';
        document.getElementById('mobile-step-number').textContent = currentStep;

        document.getElementById('step-title').textContent = stepTitles[currentStep];
        document.getElementById('step-desc').textContent = stepDescriptions[currentStep];
        document.getElementById('mobile-step-title').textContent = stepTitles[currentStep];

        const illustration = document.getElementById('step-illustration');
        illustration.innerHTML = `
            <div class="w-48 h-48 bg-white/10 backdrop-blur-sm rounded-3xl flex items-center justify-center float-animation">
                <i data-lucide="${stepIcons[currentStep]}" class="w-24 h-24 text-yellow-400"></i>
            </div>
        `;
        lucide.createIcons();
    }

    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toast-message');
        
        toast.className = `fixed bottom-4 right-4 ${type === 'error' ? 'bg-red-500' : 'bg-green-500'} text-white px-6 py-3 rounded-lg shadow-lg transition-all duration-300 z-50 flex items-center gap-2`;
        toastMessage.textContent = message;
        
        toast.classList.remove('translate-y-20', 'opacity-0');
        
        setTimeout(() => {
            toast.classList.add('translate-y-20', 'opacity-0');
        }, 3000);
    }

    async function saveStepData(step) {
        const form = document.getElementById('onboardingForm');
        const formData = new FormData(form);
        formData.append('step', step);
        
        if (step === 5) {
            formData.append('complete_onboarding', '1');
        }

        try {
            const response = await fetch('<?= BASE_PATH ?>/api/onboarding/save.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (!result.success) {
                showToast(result.error || 'Error saving data', 'error');
                return false;
            }
            return result;
        } catch (error) {
            console.error('Save error:', error);
            showToast('Error saving data', 'error');
            return false;
        }
    }

    async function nextStep() {
        if (currentStep > 1 && currentStep < totalSteps) {
            const saved = await saveStepData(currentStep);
            if (!saved) return;
        }

        if (currentStep < totalSteps) {
            document.querySelector(`.step-content[data-step="${currentStep}"]`).classList.remove('active');
            currentStep++;
            document.querySelector(`.step-content[data-step="${currentStep}"]`).classList.add('active');
            updateProgress();
            
            document.getElementById('nav-buttons').style.display = (currentStep > 1 && currentStep < totalSteps) ? 'flex' : 'none';
        }
    }

    function prevStep() {
        if (currentStep > 1) {
            document.querySelector(`.step-content[data-step="${currentStep}"]`).classList.remove('active');
            currentStep--;
            document.querySelector(`.step-content[data-step="${currentStep}"]`).classList.add('active');
            updateProgress();
            
            document.getElementById('nav-buttons').style.display = (currentStep > 1 && currentStep < totalSteps) ? 'flex' : 'none';
        }
    }

    async function loadData() {
        try {
            const [regionsRes, subjectsRes] = await Promise.all([
                fetch('<?= BASE_PATH ?>/api/regions.php'),
                fetch('<?= BASE_PATH ?>/api/subjects.php')
            ]);
            
            const regions = await regionsRes.json();
            const subjects = await subjectsRes.json();

            const regionSelect = document.getElementById('currentRegion');
            regions.data.forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.id;
                opt.textContent = r.name;
                regionSelect.appendChild(opt);
            });

            const prefContainer = document.getElementById('preferred-regions-container');
            regions.data.forEach(region => {
                const div = document.createElement('div');
                div.className = 'relative';
                div.innerHTML = `
                    <input type="checkbox" name="preferred_regions[]" value="${region.id}" id="pref_reg_${region.id}" class="peer hidden">
                    <label for="pref_reg_${region.id}" class="flex items-center p-3 border-2 border-gray-200 rounded-xl hover:border-blue-300 cursor-pointer transition-all peer-checked:border-blue-600 peer-checked:bg-blue-50">
                        <div class="flex-grow">
                            <span class="text-sm font-medium text-gray-900">${region.name}</span>
                        </div>
                        <div class="w-5 h-5 border-2 border-gray-300 rounded-md flex items-center justify-center peer-checked:bg-blue-600 peer-checked:border-blue-600">
                            <i data-lucide="check" class="w-3 h-3 text-white"></i>
                        </div>
                    </label>
                `;
                prefContainer.appendChild(div);
            });

            const subjContainer = document.getElementById('subjects-container');
            subjContainer.innerHTML = '';
            subjects.data.forEach(subject => {
                const div = document.createElement('div');
                div.className = 'flex items-center py-3 border-b border-gray-200 last:border-0 hover:bg-white transition-colors px-2 rounded';
                div.innerHTML = `
                    <input type="checkbox" name="subjects[]" value="${subject.id}" id="subj_${subject.id}" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="subj_${subject.id}" class="ml-3 block text-sm text-gray-800 cursor-pointer flex-grow">
                        <span class="font-medium">${subject.name}</span>
                        <span class="text-xs text-gray-500 ml-2">(${subject.category})</span>
                    </label>
                `;
                subjContainer.appendChild(div);
            });

            lucide.createIcons();
        } catch (error) {
            console.error('Error loading data:', error);
            showToast('Error loading form data. Please refresh.', 'error');
        }
    }

    document.getElementById('currentRegion').addEventListener('change', async (e) => {
        const regionId = e.target.value;
        const circuitSelect = document.getElementById('currentCircuit');
        const schoolSelect = document.getElementById('currentSchool');
        
        circuitSelect.innerHTML = '<option value="">Select circuit</option>';
        schoolSelect.innerHTML = '<option value="">Select school</option>';
        circuitSelect.disabled = true;
        schoolSelect.disabled = true;

        if (regionId) {
            circuitSelect.disabled = false;
            const response = await fetch(`<?= BASE_PATH ?>/api/circuits/by-region.php?region_id=${regionId}`);
            const circuits = await response.json();
            circuits.data.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.name;
                circuitSelect.appendChild(opt);
            });
        }
    });

    document.getElementById('currentCircuit').addEventListener('change', async (e) => {
        const circuitId = e.target.value;
        const schoolSelect = document.getElementById('currentSchool');
        
        schoolSelect.innerHTML = '<option value="">Select school</option>';
        schoolSelect.disabled = true;

        if (circuitId) {
            schoolSelect.disabled = false;
            const response = await fetch(`<?= BASE_PATH ?>/api/schools/by-circuit.php?circuit_id=${circuitId}`);
            const schools = await response.json();
            schools.data.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.name;
                schoolSelect.appendChild(opt);
            });
        }
    });

    document.getElementById('onboardingForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        
        // Save final step data
        const result = await saveStepData(5);
        
        if (result && result.success) {
            showToast('Profile completed successfully!');
            
            // Redirect based on API response
            setTimeout(() => {
                if (result.redirect_url) {
                    window.location.href = result.redirect_url;
                } else if (result.requires_payment) {
                    window.location.href = '<?= BASE_PATH ?>/subscription/checkout?plan=' + userPlan;
                } else {
                    window.location.href = '<?= BASE_PATH ?>/dashboard';
                }
            }, 1000);
        }
    });

    loadData();
    lucide.createIcons();
</script>

</body>
</html>
