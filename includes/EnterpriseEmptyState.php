<?php
/**
 * Enterprise Empty State Component
 * Reusable component for displaying professional empty states with CTAs
 */

class EnterpriseEmptyState {
    /**
     * Render an empty state with icon, message, and optional CTA
     * 
     * @param array $options Configuration options
     * @return string HTML markup for empty state
     */
    public static function render($options = []) {
        $defaults = [
            'icon' => 'inbox',
            'title' => 'No items found',
            'description' => '',
            'cta_text' => '',
            'cta_url' => '',
            'cta_icon' => 'plus',
            'secondary_cta_text' => '',
            'secondary_cta_url' => '',
            'secondary_cta_icon' => 'filter-x',
            'show_search_tip' => false,
            'custom_actions' => '',
            'bg_color' => 'bg-gray-50',
            'icon_color' => 'text-gray-300',
            'max_width' => 'max-w-md'
        ];
        
        $opts = array_merge($defaults, $options);
        
        ob_start();
        ?>
        <div class="flex flex-col items-center justify-center py-16 px-6 <?= $opts['bg_color'] ?>">
            <div class="<?= $opts['max_width'] ?> w-full text-center">
                <!-- Icon -->
                <div class="mb-6">
                    <i data-lucide="<?= htmlspecialchars($opts['icon']) ?>" 
                       class="w-20 h-20 <?= $opts['icon_color'] ?> mx-auto"></i>
                </div>
                
                <!-- Title -->
                <h3 class="text-xl font-bold text-gray-900 mb-3">
                    <?= htmlspecialchars($opts['title']) ?>
                </h3>
                
                <!-- Description -->
                <?php if ($opts['description']): ?>
                <p class="text-gray-600 mb-6 leading-relaxed">
                    <?= htmlspecialchars($opts['description']) ?>
                </p>
                <?php endif; ?>
                
                <!-- Search Tip -->
                <?php if ($opts['show_search_tip']): ?>
                <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4 mb-6 text-left">
                    <div class="flex items-start gap-3">
                        <i data-lucide="lightbulb" class="w-5 h-5 text-blue-600 mt-0.5 flex-shrink-0"></i>
                        <div class="text-sm">
                            <p class="font-semibold text-blue-900 mb-1">Search Tips</p>
                            <ul class="text-blue-800 space-y-1">
                                <li>Try adjusting your filters</li>
                                <li>Check your spelling</li>
                                <li>Use broader search terms</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- CTAs -->
                <div class="flex flex-wrap gap-3 justify-center">
                    <?php if ($opts['cta_text'] && $opts['cta_url']): ?>
                    <a href="<?= htmlspecialchars($opts['cta_url']) ?>" 
                       class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-red-600 to-red-700 text-white font-semibold rounded-xl hover:from-red-700 hover:to-red-800 transition-all shadow-md hover:shadow-lg transform hover:scale-105"
                       aria-label="<?= htmlspecialchars($opts['cta_text']) ?>">
                        <i data-lucide="<?= htmlspecialchars($opts['cta_icon']) ?>" class="w-5 h-5"></i>
                        <span><?= htmlspecialchars($opts['cta_text']) ?></span>
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($opts['secondary_cta_text'] && $opts['secondary_cta_url']): ?>
                    <a href="<?= htmlspecialchars($opts['secondary_cta_url']) ?>" 
                       class="inline-flex items-center gap-2 px-6 py-3 bg-white border-2 border-gray-300 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition-all"
                       aria-label="<?= htmlspecialchars($opts['secondary_cta_text']) ?>">
                        <i data-lucide="<?= htmlspecialchars($opts['secondary_cta_icon']) ?>" class="w-5 h-5"></i>
                        <span><?= htmlspecialchars($opts['secondary_cta_text']) ?></span>
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($opts['custom_actions']): ?>
                    <?= $opts['custom_actions'] ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Preset: No adverts found
     */
    public static function noAdverts($hasFilters = false) {
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        return self::render([
            'icon' => 'megaphone',
            'title' => 'No advertisements found',
            'description' => $hasFilters 
                ? 'No adverts match your current filters. Try adjusting your search criteria.'
                : 'Get started by creating your first advertisement to reach your target audience.',
            'cta_text' => 'Create Advertisement',
            'cta_url' => $basePath . '/admin/adverts/create.php',
            'cta_icon' => 'plus-circle',
            'secondary_cta_text' => $hasFilters ? 'Clear Filters' : '',
            'secondary_cta_url' => $hasFilters ? $basePath . '/admin/adverts/index.php' : '',
            'show_search_tip' => $hasFilters
        ]);
    }
    
    /**
     * Preset: No users found
     */
    public static function noUsers($hasFilters = false) {
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        return self::render([
            'icon' => 'users',
            'title' => 'No users found',
            'description' => $hasFilters 
                ? 'No users match your current filters. Try different search criteria.'
                : 'No users in the system yet. Users will appear here once they register.',
            'cta_text' => !$hasFilters ? 'Add User Manually' : '',
            'cta_url' => !$hasFilters ? $basePath . '/admin/users/create.php' : '',
            'cta_icon' => 'user-plus',
            'secondary_cta_text' => $hasFilters ? 'Clear All Filters' : 'View Registration Settings',
            'secondary_cta_url' => $hasFilters 
                ? $basePath . '/admin/users/index.php' 
                : $basePath . '/admin/settings.php',
            'show_search_tip' => $hasFilters
        ]);
    }
    
    /**
     * Preset: No matches found
     */
    public static function noMatches($hasFilters = false) {
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        return self::render([
            'icon' => 'heart-off',
            'title' => 'No matches found',
            'description' => $hasFilters 
                ? 'No matches meet your filter criteria. Try broadening your search.'
                : 'No transfer matches have been generated yet. Generate matches to help users find compatible transfer partners.',
            'cta_text' => !$hasFilters ? 'Generate Matches' : '',
            'cta_url' => !$hasFilters ? 'javascript:regenerateMatches()' : '',
            'cta_icon' => 'refresh-cw',
            'secondary_cta_text' => $hasFilters ? 'Clear Filters' : 'Run Diagnostics',
            'secondary_cta_url' => $hasFilters 
                ? $basePath . '/admin/matches.php' 
                : $basePath . '/admin/diagnostic-matches.php',
            'show_search_tip' => $hasFilters
        ]);
    }
    
    /**
     * Preset: Access denied
     */
    public static function accessDenied($message = '') {
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        return self::render([
            'icon' => 'shield-alert',
            'title' => 'Access Denied',
            'description' => $message ?: 'You do not have permission to access this resource.',
            'cta_text' => 'Go to Dashboard',
            'cta_url' => $basePath . '/admin/dashboard.php',
            'cta_icon' => 'home',
            'icon_color' => 'text-red-300',
            'bg_color' => 'bg-red-50'
        ]);
    }
    
    /**
     * Preset: Error state
     */
    public static function error($title = 'Something went wrong', $description = '', $retryUrl = '') {
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        return self::render([
            'icon' => 'alert-triangle',
            'title' => $title,
            'description' => $description ?: 'An unexpected error occurred. Please try again or contact support if the problem persists.',
            'cta_text' => $retryUrl ? 'Try Again' : 'Go to Dashboard',
            'cta_url' => $retryUrl ?: $basePath . '/admin/dashboard.php',
            'cta_icon' => $retryUrl ? 'refresh-cw' : 'home',
            'secondary_cta_text' => 'Contact Support',
            'secondary_cta_url' => $basePath . '/support.php',
            'secondary_cta_icon' => 'help-circle',
            'icon_color' => 'text-orange-300',
            'bg_color' => 'bg-orange-50'
        ]);
    }
}
?>
