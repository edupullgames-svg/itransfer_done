<?php
/**
 * Accessibility Helpers
 * Utilities for improving WCAG 2.1 AA compliance
 */

class AccessibilityHelpers {
    /**
     * Generate skip navigation link
     */
    public static function skipNavigation() {
        return '<a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-[100] focus:px-6 focus:py-3 focus:bg-red-600 focus:text-white focus:font-bold focus:rounded-lg focus:shadow-xl">Skip to main content</a>';
    }
    
    /**
     * Get ARIA label for status badge
     */
    public static function getStatusAriaLabel($status) {
        $labels = [
            'active' => 'Status: Active',
            'pending' => 'Status: Pending',
            'pending_payment' => 'Status: Pending Payment',
            'approved' => 'Status: Approved',
            'rejected' => 'Status: Rejected',
            'expired' => 'Status: Expired',
            'paused' => 'Status: Paused',
            'completed' => 'Status: Completed'
        ];
        
        return $labels[$status] ?? 'Status: ' . ucfirst($status);
    }
    
    /**
     * Format date for screen readers
     */
    public static function accessibleDate($date, $format = 'Y-m-d') {
        $timestamp = strtotime($date);
        $readable = date('F j, Y', $timestamp);
        $machine = date($format, $timestamp);
        
        return sprintf(
            '<time datetime="%s" aria-label="%s">%s</time>',
            htmlspecialchars($machine),
            htmlspecialchars($readable),
            htmlspecialchars(date('M d, Y', $timestamp))
        );
    }
    
    /**
     * Create accessible button with loading state
     */
    public static function button($text, $options = []) {
        $defaults = [
            'type' => 'button',
            'class' => 'px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors',
            'icon' => '',
            'loading_text' => 'Loading...',
            'aria_label' => '',
            'id' => '',
            'onclick' => ''
        ];
        
        $opts = array_merge($defaults, $options);
        
        $attrs = [
            'type="' . htmlspecialchars($opts['type']) . '"',
            'class="' . htmlspecialchars($opts['class']) . '"',
            'aria-label="' . htmlspecialchars($opts['aria_label'] ?: $text) . '"'
        ];
        
        if ($opts['id']) {
            $attrs[] = 'id="' . htmlspecialchars($opts['id']) . '"';
        }
        
        if ($opts['onclick']) {
            $attrs[] = 'onclick="' . htmlspecialchars($opts['onclick']) . '"';
        }
        
        $iconHtml = $opts['icon'] 
            ? '<i data-lucide="' . htmlspecialchars($opts['icon']) . '" class="w-4 h-4" aria-hidden="true"></i>' 
            : '';
        
        return sprintf(
            '<button %s>%s<span>%s</span></button>',
            implode(' ', $attrs),
            $iconHtml,
            htmlspecialchars($text)
        );
    }
    
    /**
     * Generate visually hidden text for screen readers
     */
    public static function srOnly($text) {
        return '<span class="sr-only">' . htmlspecialchars($text) . '</span>';
    }
    
    /**
     * Check color contrast ratio (WCAG AA requires 4.5:1 for normal text)
     */
    public static function hasGoodContrast($hexColor1, $hexColor2, $threshold = 4.5) {
        $rgb1 = self::hexToRgb($hexColor1);
        $rgb2 = self::hexToRgb($hexColor2);
        
        $l1 = self::getLuminance($rgb1);
        $l2 = self::getLuminance($rgb2);
        
        $ratio = $l1 > $l2 
            ? ($l1 + 0.05) / ($l2 + 0.05)
            : ($l2 + 0.05) / ($l1 + 0.05);
        
        return $ratio >= $threshold;
    }
    
    private static function hexToRgb($hex) {
        $hex = ltrim($hex, '#');
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2))
        ];
    }
    
    private static function getLuminance($rgb) {
        $rgb = array_map(function($val) {
            $val = $val / 255;
            return $val <= 0.03928 
                ? $val / 12.92 
                : pow(($val + 0.055) / 1.055, 2.4);
        }, $rgb);
        
        return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
    }
    
    /**
     * Add focus visible styles to interactive elements
     */
    public static function focusClasses() {
        return 'focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2';
    }
    
    /**
     * Generate live region for dynamic content updates
     */
    public static function liveRegion($id = 'live-region', $politeness = 'polite') {
        return sprintf(
            '<div id="%s" class="sr-only" aria-live="%s" aria-atomic="true"></div>',
            htmlspecialchars($id),
            htmlspecialchars($politeness)
        );
    }
    
    /**
     * Announce message to screen readers via live region
     */
    public static function announce($message, $regionId = 'live-region') {
        return sprintf(
            '<script>
                (function() {
                    const region = document.getElementById("%s");
                    if (region) {
                        region.textContent = "%s";
                        setTimeout(() => region.textContent = "", 5000);
                    }
                })();
            </script>',
            htmlspecialchars($regionId),
            htmlspecialchars($message)
        );
    }
}
?>
