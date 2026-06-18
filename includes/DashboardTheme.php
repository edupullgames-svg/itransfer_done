<?php
/**
 * DashboardTheme - Unified theme configuration for all dashboard pages
 * Ensures consistent styling across Free, Standard, and Premium plans
 */

class DashboardTheme {
    /**
     * Get theme configuration array based on user plan
     * @param string $plan User's plan (free, standard, premium)
     * @return array Theme configuration
     */
    public static function getTheme($plan) {
        $plan = strtolower($plan ?? 'free');
        
        if ($plan === 'premium') {
            return [
                'bg' => 'bg-gradient-to-br from-slate-950 via-gray-900 to-slate-950',
                'pageBg' => 'bg-gray-950',
                'card' => 'bg-slate-900/90 border-slate-800',
                'cardHover' => 'hover:border-amber-500/30 hover:shadow-amber-500/10',
                'text' => 'text-white',
                'textMuted' => 'text-slate-300',  // Changed from text-slate-400
                'accentBg' => 'bg-gradient-to-r from-amber-500 to-orange-500',
                'accentText' => 'text-amber-400',  // Slightly brighter for better visibility
                'accentBorder' => 'border-amber-500',
                'buttonPrimary' => 'bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-black font-bold',
                'buttonSecondary' => 'bg-slate-800 hover:bg-slate-700 text-white border border-slate-700',
                'input' => 'bg-slate-800 border-slate-700 text-white placeholder-slate-500 focus:ring-amber-500 focus:border-amber-500',
                'border' => 'border-slate-800',
                'hoverBg' => 'hover:bg-slate-800',
                'activeBg' => 'bg-amber-500/10 border-amber-500/30 text-amber-400',
                'statCard' => 'bg-slate-800/80 border-slate-700',
                'badge' => 'bg-gradient-to-r from-amber-500 to-orange-500 text-black',
                'badgeText' => 'PREMIUM',
                'headerGlow' => 'shadow-[0_0_60px_rgba(245,158,11,0.15)]',
                'textShadow' => 'drop-shadow-[0_2px_4px_rgba(0,0,0,0.4)]',
                'mode' => 'dark',
                'plan' => 'premium'
            ];
        } elseif ($plan === 'standard') {
            return [
                'bg' => 'bg-gray-50',
                'pageBg' => 'bg-gray-50',
                'card' => 'bg-white border-gray-200',
                'cardHover' => 'hover:border-blue-300 hover:shadow-blue-100',
                'text' => 'text-gray-900',
                'textMuted' => 'text-gray-600',  // Slightly darker for better contrast
                'accentBg' => 'bg-gradient-to-r from-blue-600 to-indigo-600',
                'accentText' => 'text-blue-600',
                'accentBorder' => 'border-blue-500',
                'buttonPrimary' => 'bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold',
                'buttonSecondary' => 'bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200',
                'input' => 'bg-white border-gray-300 text-gray-900 focus:ring-blue-500 focus:border-blue-500',
                'border' => 'border-gray-200',
                'hoverBg' => 'hover:bg-gray-50',
                'activeBg' => 'bg-blue-50 border-blue-200 text-blue-900',
                'statCard' => 'bg-white border-gray-200',
                'badge' => 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white',
                'badgeText' => 'STANDARD',
                'headerGlow' => '',
                'textShadow' => '', // Not needed for light theme
                'mode' => 'light',
                'plan' => 'standard'
            ];
        } else {
            // Free plan
            return [
                'bg' => 'bg-gray-100',
                'pageBg' => 'bg-gray-100',
                'card' => 'bg-white border-gray-200',
                'cardHover' => 'hover:border-gray-300 hover:shadow-md',
                'text' => 'text-gray-900',
                'textMuted' => 'text-gray-600',  // Slightly darker for better contrast
                'accentBg' => 'bg-gray-700',
                'accentText' => 'text-gray-700',
                'accentBorder' => 'border-gray-400',
                'buttonPrimary' => 'bg-gray-800 hover:bg-gray-900 text-white font-bold',
                'buttonSecondary' => 'bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200',
                'input' => 'bg-gray-50 border-gray-300 text-gray-900 focus:ring-gray-500 focus:border-gray-500',
                'border' => 'border-gray-200',
                'hoverBg' => 'hover:bg-gray-50',
                'activeBg' => 'bg-gray-100 border-gray-300 text-gray-900',
                'statCard' => 'bg-white border-gray-200',
                'badge' => 'bg-gray-200 text-gray-700',  // Slightly darker text
                'badgeText' => 'FREE',
                'headerGlow' => '',
                'textShadow' => '', // Not needed for light theme
                'mode' => 'light',
                'plan' => 'free'
            ];
        }
    }

    /**
     * Get plan badge HTML
     * @param string $plan User's plan
     * @param string $size Size variant (sm, md, lg)
     * @return string HTML for badge
     */
    public static function getPlanBadge($plan, $size = 'md') {
        $plan = strtolower($plan ?? 'free');
        
        $sizes = [
            'sm' => 'px-2 py-0.5 text-[10px]',
            'md' => 'px-3 py-1 text-xs',
            'lg' => 'px-4 py-1.5 text-sm'
        ];
        
        $sizeClass = $sizes[$size] ?? $sizes['md'];
        
        if ($plan === 'premium') {
            return '<span class="' . $sizeClass . ' bg-gradient-to-r from-amber-500 to-orange-500 text-black font-black rounded-full uppercase tracking-wide inline-flex items-center gap-1"><svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>PREMIUM</span>';
        } elseif ($plan === 'standard') {
            return '<span class="' . $sizeClass . ' bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-black rounded-full uppercase tracking-wide">STANDARD</span>';
        } else {
            return '<span class="' . $sizeClass . ' bg-gray-200 text-gray-600 font-bold rounded-full uppercase">FREE</span>';
        }
    }

    /**
     * Get role-based colors for user badges
     * @param string $role User role (teacher, hod, principal, secretary)
     * @return array Color configuration
     */
    public static function getRoleColors($role) {
        $colors = [
            'teacher' => ['accent' => 'blue', 'bg' => 'bg-blue-500', 'text' => 'text-blue-600', 'light' => 'bg-blue-100', 'border' => 'border-blue-200'],
            'hod' => ['accent' => 'purple', 'bg' => 'bg-purple-500', 'text' => 'text-purple-600', 'light' => 'bg-purple-100', 'border' => 'border-purple-200'],
            'principal' => ['accent' => 'emerald', 'bg' => 'bg-emerald-500', 'text' => 'text-emerald-600', 'light' => 'bg-emerald-100', 'border' => 'border-emerald-200'],
            'secretary' => ['accent' => 'amber', 'bg' => 'bg-amber-500', 'text' => 'text-amber-600', 'light' => 'bg-amber-100', 'border' => 'border-amber-200'],
        ];
        
        return $colors[strtolower($role)] ?? $colors['teacher'];
    }

    /**
     * Get status-specific colors for cards
     * @param string $status Status string
     * @param string $plan User's plan
     * @return string Tailwind classes for status styling
     */
    public static function getStatusColor($status, $plan = 'free') {
        $isPremium = strtolower($plan) === 'premium';
        
        $colors = [
            'active' => $isPremium ? 'bg-green-500/20 text-green-400 border-green-500/30' : 'bg-green-100 text-green-700 border-green-200',
            'open' => $isPremium ? 'bg-green-500/20 text-green-400 border-green-500/30' : 'bg-green-100 text-green-700 border-green-200',
            'pending' => $isPremium ? 'bg-yellow-500/20 text-yellow-400 border-yellow-500/30' : 'bg-yellow-100 text-yellow-700 border-yellow-200',
            'awaiting_payment' => $isPremium ? 'bg-amber-500/20 text-amber-400 border-amber-500/30' : 'bg-amber-100 text-amber-700 border-amber-200',
            'matched' => $isPremium ? 'bg-blue-500/20 text-blue-400 border-blue-500/30' : 'bg-blue-100 text-blue-700 border-blue-200',
            'completed' => $isPremium ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' : 'bg-emerald-100 text-emerald-700 border-emerald-200',
            'cancelled' => $isPremium ? 'bg-red-500/20 text-red-400 border-red-500/30' : 'bg-red-100 text-red-700 border-red-200',
            'expired' => $isPremium ? 'bg-slate-500/20 text-slate-400 border-slate-500/30' : 'bg-gray-100 text-gray-500 border-gray-200',
            'approved' => $isPremium ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' : 'bg-emerald-100 text-emerald-700 border-emerald-200',
            'rejected' => $isPremium ? 'bg-red-500/20 text-red-400 border-red-500/30' : 'bg-red-100 text-red-700 border-red-200',
        ];
        
        return $colors[strtolower($status)] ?? ($isPremium ? 'bg-slate-700 text-slate-300' : 'bg-gray-100 text-gray-600');
    }
}
