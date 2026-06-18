<?php
/**
 * AvatarHelper - Centralized avatar/profile picture handling
 * Provides consistent avatar URLs across the entire platform
 * PRODUCTION READY: Using PHP proxy to serve images from /home/itransfe/public_html/assets/
 * 
 * All URLs now route through serve-image.php proxy because direct Apache access is blocked
 */

class AvatarHelper {
    const PROXY_PREFIX = '/serve-image.php?path=';
    
    // Raw asset paths (for file existence checks)
    const LOGO_PATH = '/assets/images/logo.png';
    const LOGO_SVG_PATH = '/assets/logo.svg';
    const LOGO_PNG_PATH = '/assets/itransfer-logo.png'; // Updated to new logo
    const SLIDE_1_PATH = '/assets/images/slide-1.png';
    const SLIDE_2_PATH = '/assets/images/slide-2.png';
    const SLIDE_3_PATH = '/assets/images/slide-3.png';
    const SLIDE_4_PATH = '/assets/images/slide-4.png';
    const MALE_AVATAR_PATH = '/assets/images/avatars/male.webp';
    const FEMALE_AVATAR_PATH = '/assets/images/avatars/female.webp';
    const FAVICON_PATH = '/assets/itransfer-logo.png'; // Updated to new logo PNG
    
    private static function proxyUrl($path) {
        // This ensures URLs work correctly regardless of where they're called from (dashboard, API, etc)
        return '/serve-image.php?path=' . urlencode($path);
    }
    
    public static function getMaleAvatarUrl() {
        return self::proxyUrl(self::MALE_AVATAR_PATH);
    }
    
    public static function getFemaleAvatarUrl() {
        return self::proxyUrl(self::FEMALE_AVATAR_PATH);
    }
    
    // Legacy constants for backwards compatibility (now using proxy)
    public static function getLegacyLogoUrl() {
        return self::proxyUrl(self::LOGO_SVG_PATH);
    }
    
    /**
     * Get the avatar URL for a user
     */
    public static function getAvatarUrl($user, $size = 'md') {
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        
        $customAvatar = null;
        
        if (is_array($user)) {
            $fields = ['profile_picture', 'profile_picture_url', 'photo', 'avatar_url', 'user_avatar', 'picture'];
            foreach ($fields as $field) {
                if (!empty($user[$field]) && 
                    $user[$field] !== 'null' && 
                    $user[$field] !== 'undefined' && 
                    $user[$field] !== 'NULL') {
                    $customAvatar = $user[$field];
                    break;
                }
            }
        }
        
        if ($customAvatar) {
            // External URLs - return as-is
            if (strpos($customAvatar, 'http://') === 0 || strpos($customAvatar, 'https://') === 0) {
                return $customAvatar;
            }
            
            if (strpos($customAvatar, '/serve-image.php') === 0 || strpos($customAvatar, 'serve-image.php') !== false) {
                // If it's a relative serve-image.php URL, make it absolute
                if (strpos($customAvatar, '/serve-image.php') !== 0) {
                    return '/' . ltrim($customAvatar, '/');
                }
                return $customAvatar;
            }
            
            $customAvatar = '/' . ltrim($customAvatar, '/');
            return self::proxyUrl($customAvatar);
        }
        
        return self::getDefaultAvatar($user);
    }
    
    /**
     * Get gender-based default avatar using proxy
     */
    public static function getDefaultAvatar($user = null) {
        $gender = self::detectGender($user);
        
        if ($gender === 'female') {
            return self::proxyUrl(self::FEMALE_AVATAR_PATH);
        }
        return self::proxyUrl(self::MALE_AVATAR_PATH);
    }
    
    /**
     * Detect gender from user data
     */
    public static function detectGender($user = null) {
        // Default to male
        $gender = 'male';
        
        if (is_array($user)) {
            // Check for gender field
            $genderValue = $user['gender'] ?? $user['user_gender'] ?? $user['user_a_gender'] ?? $user['user_b_gender'] ?? null;
            
            if ($genderValue) {
                $g = strtolower(trim($genderValue));
                // Check for female variations
                if ($g === 'female' || $g === 'f' || $g === 'woman' || $g === 'w' || $g === 'girl') {
                    $gender = 'female';
                }
            }
        }
        
        return $gender;
    }
    
    /**
     * Get avatar URL for registration (based on gender selection)
     */
    public static function getRegistrationAvatar($gender) {
        $g = strtolower(trim($gender));
        if ($g === 'female' || $g === 'f') {
            return self::proxyUrl(self::FEMALE_AVATAR_PATH);
        }
        return self::proxyUrl(self::MALE_AVATAR_PATH);
    }
    
    /**
     * Get initials from a name for avatar fallback
     */
    public static function getInitials($name) {
        if (empty($name)) return '?';
        
        $parts = preg_split('/\s+/', trim($name));
        $initials = strtoupper(substr($parts[0], 0, 1));
        
        if (count($parts) > 1) {
            $initials .= strtoupper(substr(end($parts), 0, 1));
        }
        
        return $initials;
    }
    
    /**
     * Generate HTML for avatar display with fallback
     */
    public static function renderAvatar($user, $size = 'w-10 h-10', $extraClasses = '') {
        $avatarUrl = self::getAvatarUrl($user);
        $name = htmlspecialchars($user['name'] ?? 'User');
        $defaultAvatar = self::getDefaultAvatar($user);
        
        return '<img src="' . $avatarUrl . '" alt="' . $name . '" class="' . $size . ' rounded-full object-cover ' . $extraClasses . '" onerror="this.onerror=null; this.src=\'' . $defaultAvatar . '\';" loading="lazy">';
    }
    
    /**
     * Get the platform logo URL (PNG version) - via proxy
     * Now returns NEW iTransfer logo
     */
    public static function getLogoUrl() {
        return self::proxyUrl(self::LOGO_PNG_PATH);
    }
    
    /**
     * Get the SVG logo URL (fallback) - via proxy
     */
    public static function getLogoUrlSvg() {
        return self::proxyUrl(self::LOGO_SVG_PATH);
    }
    
    /**
     * Get the local logo URL (PNG) - via proxy
     */
    public static function getLogoUrlLocal() {
        return self::proxyUrl(self::LOGO_PNG_PATH);
    }
    
    /**
     * Get slide URL - via proxy
     */
    public static function getSlideUrl($slideNumber) {
        $slides = [
            1 => self::SLIDE_1_PATH,
            2 => self::SLIDE_2_PATH,
            3 => self::SLIDE_3_PATH,
            4 => self::SLIDE_4_PATH,
        ];
        
        if (isset($slides[$slideNumber])) {
            return self::proxyUrl($slides[$slideNumber]);
        }
        
        return self::proxyUrl(self::SLIDE_1_PATH);
    }
    
    /**
     * Get favicon URL - via proxy
     * Returns new iTransfer logo
     */
    public static function getFaviconUrl() {
        return self::proxyUrl(self::FAVICON_PATH);
    }
    
    /**
     * Get all slide URLs as array - via proxy
     */
    public static function getAllSlideUrls() {
        return [
            1 => self::proxyUrl(self::SLIDE_1_PATH),
            2 => self::proxyUrl(self::SLIDE_2_PATH),
            3 => self::proxyUrl(self::SLIDE_3_PATH),
            4 => self::proxyUrl(self::SLIDE_4_PATH),
        ];
    }
    
    /**
     * Check if a file exists in the assets folder
     */
    public static function assetExists($relativePath) {
        $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '/home/itransfe/public_html';
        return file_exists($docRoot . $relativePath);
    }
    
    /**
     * Get diagnostic info about all image paths
     */
    public static function getDiagnostics() {
        $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '/home/itransfe/public_html';
        
        return [
            'document_root' => $docRoot,
            'proxy_enabled' => true,
            'logo_svg_exists' => file_exists($docRoot . self::LOGO_SVG_PATH),
            'logo_png_exists' => file_exists($docRoot . self::LOGO_PNG_PATH),
            'male_avatar_exists' => file_exists($docRoot . self::MALE_AVATAR_PATH),
            'female_avatar_exists' => file_exists($docRoot . self::FEMALE_AVATAR_PATH),
            'slide_1_exists' => file_exists($docRoot . self::SLIDE_1_PATH),
            'slide_2_exists' => file_exists($docRoot . self::SLIDE_2_PATH),
            'slide_3_exists' => file_exists($docRoot . self::SLIDE_3_PATH),
            'slide_4_exists' => file_exists($docRoot . self::SLIDE_4_PATH),
            'logo_url' => self::getLogoUrl(),
            'male_avatar_url' => self::getMaleAvatarUrl(),
            'female_avatar_url' => self::getFemaleAvatarUrl(),
            'slide_1_url' => self::getSlideUrl(1),
            'slide_2_url' => self::getSlideUrl(2),
            'slide_3_url' => self::getSlideUrl(3),
            'slide_4_url' => self::getSlideUrl(4),
        ];
    }
}
