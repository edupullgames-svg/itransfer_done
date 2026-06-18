<?php
/**
 * Enterprise Advertisement Card Component
 * Renders ads with 4-tier visual differentiation
 */

class EnterpriseAdvertCard {
    
    /**
     * Render advertisement card based on tier
     * @param array $ad Advertisement data with ad_tier field
     * @param bool $isPremium Whether user has premium theme
     * @return string HTML for the ad card
     */
    public static function render($ad, $isPremium = false) {
        if (!$ad || empty($ad['id'])) {
            return '';
        }
        
        $tier = $ad['ad_tier'] ?? 'standard';
        
        switch ($tier) {
            case 'hero':
                return self::renderHeroAd($ad, $isPremium);
            case 'premium':
                return self::renderPremiumAd($ad, $isPremium);
            case 'listing':
                return self::renderListingAd($ad, $isPremium);
            case 'standard':
            default:
                return self::renderStandardAd($ad, $isPremium);
        }
    }
    
    /**
     * Render HERO tier ad (top of feed, maximum visibility)
     */
    private static function renderHeroAd($ad, $isPremium) {
        $cardBg = $isPremium ? 'bg-gradient-to-br from-slate-800 via-amber-900/20 to-slate-800' : 'bg-gradient-to-br from-white via-amber-50 to-white';
        $borderColor = 'border-amber-400';
        $textPrimary = $isPremium ? 'text-white' : 'text-slate-900';
        $textSecondary = $isPremium ? 'text-slate-300' : 'text-slate-600';
        $badgeBg = 'bg-gradient-to-r from-amber-400 via-orange-500 to-amber-400';
        
        $imageUrl = htmlspecialchars($ad['image_url'] ?? '');
        $title = htmlspecialchars($ad['title'] ?? 'Featured Partner');
        $company = htmlspecialchars($ad['company_name'] ?? '');
        $targetUrl = htmlspecialchars($ad['target_url'] ?? '#');
        $adId = (int)$ad['id'];
        
        $benefits = $ad['benefits'] ?? [];
        $benefitsHtml = '';
        if (!empty($benefits) && is_array($benefits)) {
            $benefitsHtml = '<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">';
            foreach (array_slice($benefits, 0, 3) as $benefit) {
                $benefitsHtml .= '<div class="flex items-center gap-2 text-sm ' . $textSecondary . '">' .
                    '<i data-lucide="check-circle" class="w-4 h-4 text-green-500 shrink-0"></i>' .
                    '<span>' . htmlspecialchars($benefit) . '</span>' .
                '</div>';
            }
            $benefitsHtml .= '</div>';
        }
        
        return <<<HTML
<div class="hero-advertisement {$cardBg} rounded-2xl border-4 {$borderColor} shadow-2xl overflow-hidden mb-6 animate-fadeIn" data-ad-id="{$adId}">
    <!-- Featured Partner Banner -->
    <div class="relative">
        <div class="{$badgeBg} text-white px-6 py-3 flex items-center justify-between" style="background-size: 200% 100%; animation: shimmer 3s linear infinite;">
            <div class="flex items-center gap-3">
                <i data-lucide="star" class="w-6 h-6 fill-current"></i>
                <span class="font-extrabold text-lg uppercase tracking-wider">Featured Partner</span>
            </div>
            <span class="text-sm font-semibold opacity-90">SPONSORED</span>
        </div>
    </div>
    
    <!-- Ad Content -->
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
            <!-- Image -->
            <div class="relative aspect-video rounded-xl overflow-hidden shadow-lg">
                <img src="{$imageUrl}" alt="{$title}" class="w-full h-full object-cover" onerror="this.parentElement.innerHTML='<div class=\'flex items-center justify-center h-full bg-slate-200\'><i data-lucide=\'image\' class=\'w-16 h-16 text-slate-400\'></i></div>'">
            </div>
            
            <!-- Details -->
            <div class="space-y-4">
                <div>
                    <h2 class="text-2xl md:text-3xl font-extrabold {$textPrimary} mb-2">{$company}</h2>
                    <p class="text-lg {$textSecondary} font-medium">{$title}</p>
                </div>
                
                {$benefitsHtml}
                
                <a href="{$targetUrl}" 
                   target="_blank" 
                   rel="noopener sponsored"
                   onclick="trackAdClick({$adId})"
                   class="inline-flex items-center gap-3 px-8 py-4 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 hover:from-amber-400 hover:via-orange-400 hover:to-amber-400 text-white font-extrabold text-lg rounded-xl shadow-xl hover:shadow-2xl transition-all transform hover:scale-105 active:scale-95" style="background-size: 200% 100%;">
                    <i data-lucide="external-link" class="w-6 h-6"></i>
                    <span>Get Free Quote - Limited Time</span>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fadeIn {
    animation: fadeIn 0.6s ease-out;
}
</style>
HTML;
    }
    
    /**
     * Render PREMIUM tier ad (after 3rd transfer)
     */
    private static function renderPremiumAd($ad, $isPremium) {
        $cardBg = $isPremium ? 'bg-slate-800/95 border-slate-700' : 'bg-white border-slate-200';
        $borderAccent = 'border-l-4 border-l-amber-500';
        $textPrimary = $isPremium ? 'text-white' : 'text-slate-900';
        $textSecondary = $isPremium ? 'text-slate-400' : 'text-slate-600';
        $badgeBg = 'bg-amber-500/20 text-amber-600';
        
        $imageUrl = htmlspecialchars($ad['image_url'] ?? '');
        $title = htmlspecialchars($ad['title'] ?? 'Partner Spotlight');
        $company = htmlspecialchars($ad['company_name'] ?? '');
        $targetUrl = htmlspecialchars($ad['target_url'] ?? '#');
        $adId = (int)$ad['id'];
        
        $benefits = $ad['benefits'] ?? [];
        $benefitsHtml = '';
        if (!empty($benefits) && is_array($benefits)) {
            $benefitsHtml = '<div class="space-y-2 mb-4">';
            foreach (array_slice($benefits, 0, 2) as $benefit) {
                $benefitsHtml .= '<div class="flex items-center gap-2 text-sm ' . $textSecondary . '">' .
                    '<i data-lucide="zap" class="w-3.5 h-3.5 text-amber-500 shrink-0"></i>' .
                    '<span>' . htmlspecialchars($benefit) . '</span>' .
                '</div>';
            }
            $benefitsHtml .= '</div>';
        }
        
        $headerBorder = $isPremium ? 'border-slate-700 bg-slate-700/50' : 'border-amber-100 bg-amber-50';
        
        $output = <<<HTML
<div class="premium-advertisement {$cardBg} {$borderAccent} rounded-xl border-2 shadow-lg overflow-hidden mb-4 hover:shadow-xl transition-all" data-ad-id="{$adId}">
    <!-- Header -->
    <div class="p-4 border-b {$headerBorder}">
        <div class="flex items-center justify-between">
            <span class="inline-flex items-center gap-2 px-3 py-1.5 {$badgeBg} rounded-lg text-sm font-bold uppercase tracking-wide">
                <i data-lucide="award" class="w-4 h-4"></i>
                Partner Spotlight
            </span>
            <span class="text-xs {$textSecondary} font-semibold">SPONSORED</span>
        </div>
    </div>
    
    <!-- Content -->
    <div class="p-4">
HTML;
        
        if ($imageUrl) {
            $output .= <<<HTML
        <!-- Image on Top -->
        <div class="w-full aspect-video mb-4">
            <a href="{$targetUrl}" target="_blank" rel="noopener sponsored" onclick="trackAdClick({$adId})">
                <img src="{$imageUrl}" alt="{$title}" class="w-full h-full object-cover rounded-lg shadow hover:opacity-90 transition-opacity" onerror="this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center bg-slate-200 rounded-lg\'><i data-lucide=\'image\' class=\'w-12 h-12 text-slate-400\'></i></div>'">
            </a>
        </div>
HTML;
        }
        
        $output .= <<<HTML
            
        <!-- Details Below Image -->
        <div class="space-y-3">
            <div>
                <h3 class="text-xl font-extrabold {$textPrimary} mb-1">{$company}</h3>
                <p class="{$textSecondary} text-sm font-medium">{$title}</p>
            </div>
            
            {$benefitsHtml}
            
            <a href="{$targetUrl}" 
               target="_blank" 
               rel="noopener sponsored"
               onclick="trackAdClick({$adId})"
               class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white font-bold rounded-lg shadow-md hover:shadow-lg transition-all transform hover:scale-105">
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                <span>Learn More</span>
            </a>
        </div>
    </div>
</div>
HTML;
        
        return $output;
    }
    
    /**
     * Render LISTING tier ad (user-paid sponsored listing)
     */
    private static function renderListingAd($ad, $isPremium) {
        // Listings are rendered as enhanced transfer cards with "SPONSORED" badge
        // This is handled in the transfer card renderer
        return '';
    }
    
    /**
     * Render STANDARD tier ad (every 7-10 transfers)
     */
    private static function renderStandardAd($ad, $isPremium) {
        $cardBg = $isPremium ? 'bg-slate-800/90 border-slate-700' : 'bg-white border-slate-300';
        $textPrimary = $isPremium ? 'text-white' : 'text-slate-900';
        $textSecondary = $isPremium ? 'text-slate-400' : 'text-slate-600';
        $badgeBg = $isPremium ? 'bg-slate-700/50 text-slate-300' : 'bg-slate-100 text-slate-600';
        
        $headerClasses = $isPremium ? 'border-slate-700 bg-slate-700/30' : 'border-slate-200 bg-slate-50';
        
        $imageUrl = htmlspecialchars($ad['image_url'] ?? '');
        $title = htmlspecialchars($ad['title'] ?? 'Advertisement');
        $company = htmlspecialchars($ad['company_name'] ?? '');
        $targetUrl = htmlspecialchars($ad['target_url'] ?? '#');
        $adId = (int)$ad['id'];
        
        return <<<HTML
<div class="standard-advertisement {$cardBg} rounded-lg border shadow-md overflow-hidden mb-4 hover:shadow-lg transition-all" data-ad-id="{$adId}">
    <!-- Header -->
    <div class="px-4 py-2 border-b {$headerClasses}">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold {$textSecondary} uppercase">Sponsored</span>
            <span class="text-xs {$textSecondary}">{$company}</span>
        </div>
    </div>
    
    <!-- Content -->
    <div class="p-4 space-y-3">
        <!-- Image on Top -->
        <div class="w-full aspect-video">
            <a href="{$targetUrl}" target="_blank" rel="noopener sponsored" onclick="trackAdClick({$adId})">
                <img src="{$imageUrl}" alt="{$title}" class="w-full h-full object-cover rounded shadow-sm hover:opacity-90 transition-opacity" onerror="this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center bg-slate-200 rounded\'><i data-lucide=\'image\' class=\'w-8 h-8 text-slate-400\'></i></div>'">
            </a>
        </div>
        
        <!-- Details Below Image -->
        <div class="space-y-2">
            <h4 class="font-bold {$textPrimary} text-sm">{$title}</h4>
            <a href="{$targetUrl}" 
               target="_blank" 
               rel="noopener sponsored"
               onclick="trackAdClick({$adId})"
               class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:text-blue-700 hover:underline">
                <span>Learn More</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </div>
</div>
HTML;
    }
    
    /**
     * Get JavaScript for ad rendering with tier support
     */
    public static function getAdvertRenderJS($isPremium, $basePath) {
        $isPremiumJS = $isPremium ? 'true' : 'false';
        
        return <<<JS
function renderAdvertisementCard(ad, index) {
    if (!ad || !ad.id) return '';
    
    var tier = ad.ad_tier || 'standard';
    var isPremiumTheme = {$isPremiumJS};
    
    switch(tier) {
        case 'hero':
            return renderHeroAd(ad, isPremiumTheme);
        case 'premium':
            return renderPremiumAd(ad, isPremiumTheme);
        case 'standard':
            return renderStandardAd(ad, isPremiumTheme);
        case 'listing':
            return ''; // Listings are mixed with transfer cards
        default:
            return renderStandardAd(ad, isPremiumTheme);
    }
}

function renderHeroAd(ad, isPremiumTheme) {
    var cardBg = isPremiumTheme ? 'bg-gradient-to-br from-slate-800 via-amber-900/20 to-slate-800' : 'bg-gradient-to-br from-white via-amber-50 to-white';
    var textPrimary = isPremiumTheme ? 'text-white' : 'text-slate-900';
    var textSecondary = isPremiumTheme ? 'text-slate-300' : 'text-slate-600';
    
    var imageHtml = ad.image_url ? 
        '<div class="relative aspect-video rounded-xl overflow-hidden shadow-lg"><img src="' + ad.image_url + '" alt="' + ad.title + '" class="w-full h-full object-cover"></div>' : '';
    
    var benefits = '';
    if (ad.benefits && Array.isArray(ad.benefits) && ad.benefits.length > 0) {
        benefits = '<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">';
        for (var i = 0; i < Math.min(3, ad.benefits.length); i++) {
            benefits += '<div class="flex items-center gap-2 text-sm ' + textSecondary + '">' +
                '<i data-lucide="check-circle" class="w-4 h-4 text-green-500 shrink-0"></i>' +
                '<span>' + ad.benefits[i] + '</span>' +
            '</div>';
        }
        benefits += '</div>';
    }
    
    return '<div class="hero-advertisement ' + cardBg + ' rounded-2xl border-4 border-amber-400 shadow-2xl overflow-hidden mb-6" data-ad-id="' + ad.id + '">' +
        '<div class="relative">' +
            '<div class="bg-gradient-to-r from-amber-400 via-orange-500 to-amber-400 text-white px-6 py-3 flex items-center justify-between animate-shimmer">' +
                '<div class="flex items-center gap-3">' +
                    '<i data-lucide="star" class="w-6 h-6 fill-current"></i>' +
                    '<span class="font-extrabold text-lg uppercase tracking-wider">Featured Partner</span>' +
                '</div>' +
                '<span class="text-sm font-semibold opacity-90">SPONSORED</span>' +
            '</div>' +
        '</div>' +
        '<div class="p-6">' +
            '<div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">' +
                imageHtml +
                '<div class="space-y-4">' +
                    '<div>' +
                        '<h2 class="text-2xl md:text-3xl font-extrabold ' + textPrimary + ' mb-2">' + ad.company_name + '</h2>' +
                        '<p class="text-lg ' + textSecondary + ' font-medium">' + ad.title + '</p>' +
                    '</div>' +
                    benefits +
                    '<a href="' + ad.target_url + '" target="_blank" rel="noopener sponsored" onclick="trackAdClick(' + ad.id + ')" ' +
                       'class="inline-flex items-center gap-3 px-8 py-4 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 hover:from-amber-400 hover:via-orange-400 hover:to-amber-400 text-white font-extrabold text-lg rounded-xl shadow-xl hover:shadow-2xl transition-all transform hover:scale-105 active:scale-95">' +
                        '<i data-lucide="external-link" class="w-6 h-6"></i>' +
                        '<span>Get Free Quote - Limited Time</span>' +
                    '</a>' +
                '</div>' +
            '</div>' +
        '</div>' +
    '</div>';
}

function renderPremiumAd(ad, isPremiumTheme) {
    var cardBg = isPremiumTheme ? 'bg-slate-800/95 border-slate-700' : 'bg-white border-slate-200';
    var textPrimary = isPremiumTheme ? 'text-white' : 'text-slate-900';
    var textSecondary = isPremiumTheme ? 'text-slate-400' : 'text-slate-600';
    
    var imageHtml = ad.image_url ?
        '<div class="w-full aspect-video mb-4"><a href="' + ad.target_url + '" target="_blank" rel="noopener sponsored" onclick="trackAdClick(' + ad.id + ')"><img src="' + ad.image_url + '" alt="' + ad.title + '" class="w-full h-full object-cover rounded-lg shadow hover:opacity-90 transition-opacity"></a></div>' : '';
    
    var benefits = '';
    if (ad.benefits && Array.isArray(ad.benefits) && ad.benefits.length > 0) {
        benefits = '<div class="space-y-2 mb-4">';
        for (var i = 0; i < Math.min(2, ad.benefits.length); i++) {
            benefits += '<div class="flex items-center gap-2 text-sm ' + textSecondary + '">' +
                '<i data-lucide="zap" class="w-3.5 h-3.5 text-amber-500 shrink-0"></i>' +
                '<span>' + ad.benefits[i] + '</span>' +
            '</div>';
        }
        benefits += '</div>';
    }
    
    return '<div class="premium-advertisement ' + cardBg + ' border-l-4 border-l-amber-500 rounded-xl border-2 shadow-lg overflow-hidden mb-4 hover:shadow-xl transition-all" data-ad-id="' + ad.id + '">' +
        '<div class="p-4 border-b ' + (isPremiumTheme ? 'border-slate-700 bg-slate-700/50' : 'border-amber-100 bg-amber-50') + '">' +
            '<div class="flex items-center justify-between">' +
                '<span class="inline-flex items-center gap-2 px-3 py-1.5 bg-amber-500/20 text-amber-600 rounded-lg text-sm font-bold uppercase tracking-wide">' +
                    '<i data-lucide="award" class="w-4 h-4"></i> Partner Spotlight' +
                '</span>' +
                '<span class="text-xs ' + textSecondary + ' font-semibold">SPONSORED</span>' +
            '</div>' +
        '</div>' +
        '<div class="p-4">' +
            imageHtml +
            '<div class="space-y-3">' +
                '<div>' +
                    '<h3 class="text-xl font-extrabold ' + textPrimary + ' mb-1">' + ad.company_name + '</h3>' +
                    '<p class="' + textSecondary + ' text-sm font-medium">' + ad.title + '</p>' +
                '</div>' +
                benefits +
                '<a href="' + ad.target_url + '" target="_blank" rel="noopener sponsored" onclick="trackAdClick(' + ad.id + ')" ' +
                   'class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white font-bold rounded-lg shadow-md hover:shadow-lg transition-all transform hover:scale-105">' +
                    '<i data-lucide="arrow-right" class="w-4 h-4"></i><span>Learn More</span>' +
                '</a>' +
            '</div>' +
        '</div>' +
    '</div>';
}

function renderStandardAd(ad, isPremiumTheme) {
    var cardBg = isPremiumTheme ? 'bg-slate-800/90 border-slate-700' : 'bg-white border-slate-300';
    var textPrimary = isPremiumTheme ? 'text-white' : 'text-slate-900';
    var textSecondary = isPremiumTheme ? 'text-slate-400' : 'text-slate-600';
    
    var imageHtml = ad.image_url ?
        '<div class="w-full aspect-video mb-3"><a href="' + ad.target_url + '" target="_blank" rel="noopener sponsored" onclick="trackAdClick(' + ad.id + ')"><img src="' + ad.image_url + '" alt="' + ad.title + '" class="w-full h-full object-cover rounded shadow-sm hover:opacity-90 transition-opacity"></a></div>' : '';
    
    return '<div class="standard-advertisement ' + cardBg + ' rounded-lg border shadow-md overflow-hidden mb-4 hover:shadow-lg transition-all" data-ad-id="' + ad.id + '">' +
        '<div class="px-4 py-2 border-b ' + (isPremiumTheme ? 'border-slate-700 bg-slate-700/30' : 'border-slate-200 bg-slate-50') + '">' +
            '<div class="flex items-center justify-between">' +
                '<span class="text-xs font-semibold ' + textSecondary + ' uppercase">Sponsored</span>' +
                '<span class="text-xs ' + textSecondary + '">' + ad.company_name + '</span>' +
            '</div>' +
        '</div>' +
        '<div class="p-4 space-y-3">' +
            imageHtml +
            '<div class="space-y-2">' +
                '<h4 class="font-bold ' + textPrimary + ' text-sm">' + ad.title + '</h4>' +
                '<a href="' + ad.target_url + '" target="_blank" rel="noopener sponsored" onclick="trackAdClick(' + ad.id + ')" ' +
                   'class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:text-blue-700 hover:underline">' +
                    '<span>Learn More</span>' +
                    '<i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>' +
                '</a>' +
            '</div>' +
        '</div>' +
    '</div>';
}

function trackAdClick(adId) {
    fetch('{$basePath}/api/advertisements/track-click.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ ad_id: adId })
    }).catch(err => console.log('[v0] Ad click tracking error:', err));
}

// Smart Ad Placement Algorithm
function getAdPositions(totalTransfers, isMobile) {
    var positions = [];
    
    // Hero ad always at position 0 (before first transfer)
    if (allAdverts.some(ad => ad.ad_tier === 'hero')) {
        positions.push({index: 0, tier: 'hero'});
    }
    
    // Premium ads: positions 2, 10, 18 (±1 randomization)
    var premiumBase = isMobile ? [3, 11, 19] : [2, 10, 18];
    premiumBase.forEach(function(pos) {
        var actualPos = pos + Math.floor(Math.random() * 3) - 1; // -1, 0, or +1
        if (actualPos > 0 && actualPos < totalTransfers) {
            positions.push({index: actualPos, tier: 'premium'});
        }
    });
    
    // Standard ads: positions 6, 14, 22 (±1 randomization)
    var standardBase = isMobile ? [8, 16, 24] : [6, 14, 22];
    standardBase.forEach(function(pos) {
        var actualPos = pos + Math.floor(Math.random() * 3) - 1;
        if (actualPos > 0 && actualPos < totalTransfers) {
            positions.push({index: actualPos, tier: 'standard'});
        }
    });
    
    return positions;
}

function shouldShowAd(index, adPositions) {
    return adPositions.some(pos => pos.index === index);
}

function getAdForPosition(index, adPositions) {
    var position = adPositions.find(pos => pos.index === index);
    if (!position) return null;
    
    // Find an ad matching this tier
    var tierAds = allAdverts.filter(ad => ad.ad_tier === position.tier);
    if (tierAds.length === 0) {
        // Fallback to any ad
        tierAds = allAdverts;
    }
    
    // Return random ad from tier
    return tierAds[Math.floor(Math.random() * tierAds.length)];
}
JS;
    }
}
