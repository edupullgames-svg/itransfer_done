<?php
/**
 * Pricing Service
 * Centralized pricing management for all adverts
 * Eliminates hardcoded pricing across the platform
 */

class PricingService {
    private $pdo;
    private $cache = [];
    private $cacheExpiry = 3600; // 1 hour cache
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get pricing for a specific advert type and duration
     * @param string $advertType 'paid' or 'sponsored'
     * @param int $durationDays Duration in days
     * @return array|null Pricing data or null if not found
     */
    public function getPricing($advertType, $durationDays) {
        $cacheKey = "{$advertType}_{$durationDays}";
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM advert_pricing 
                WHERE advert_type = ? 
                AND duration_days = ? 
                AND is_active = 1 
                LIMIT 1
            ");
            $stmt->execute([$advertType, $durationDays]);
            $pricing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($pricing) {
                $this->cache[$cacheKey] = $pricing;
                return $pricing;
            }
            
            return null;
        } catch (PDOException $e) {
            error_log("PricingService::getPricing error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Calculate amount for given type and duration
     * @param string $advertType 'paid' or 'sponsored'
     * @param int $durationDays Duration in days
     * @return float Price amount (0.00 for sponsored)
     */
    public function calculateAmount($advertType, $durationDays) {
        $pricing = $this->getPricing($advertType, $durationDays);
        
        if ($pricing) {
            return (float)$pricing['price'];
        }
        
        // Fallback for sponsored adverts
        if ($advertType === 'sponsored') {
            return 0.00;
        }
        
        // Emergency fallback for paid adverts (should rarely happen)
        error_log("PricingService: No pricing found for {$advertType} - {$durationDays} days. Using fallback.");
        return $this->getFallbackPrice($durationDays);
    }
    
    /**
     * Get all active pricing for a specific advert type
     * @param string $advertType 'paid' or 'sponsored'
     * @return array Array of pricing records
     */
    public function getAllActivePricing($advertType = null) {
        try {
            if ($advertType) {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM advert_pricing 
                    WHERE advert_type = ? 
                    AND is_active = 1 
                    ORDER BY display_order ASC, duration_days ASC
                ");
                $stmt->execute([$advertType]);
            } else {
                $stmt = $this->pdo->query("
                    SELECT * FROM advert_pricing 
                    WHERE is_active = 1 
                    ORDER BY advert_type, display_order ASC, duration_days ASC
                ");
            }
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("PricingService::getAllActivePricing error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Validate if duration is available for given advert type
     * @param string $advertType 'paid' or 'sponsored'
     * @param int $durationDays Duration in days
     * @return bool True if valid, false otherwise
     */
    public function validateDuration($advertType, $durationDays) {
        $pricing = $this->getPricing($advertType, $durationDays);
        return $pricing !== null;
    }
    
    /**
     * Get all available durations for an advert type
     * @param string $advertType 'paid' or 'sponsored'
     * @return array Array of duration values
     */
    public function getAvailableDurations($advertType) {
        $allPricing = $this->getAllActivePricing($advertType);
        return array_column($allPricing, 'duration_days');
    }
    
    /**
     * Get pricing with formatted display data
     * @param string $advertType 'paid' or 'sponsored'
     * @return array Array of pricing with formatted data
     */
    public function getPricingForDisplay($advertType) {
        $pricing = $this->getAllActivePricing($advertType);
        
        foreach ($pricing as &$item) {
            $item['formatted_price'] = 'N$' . number_format($item['price'], 2);
            $item['per_day_cost'] = $item['price'] > 0 ? 
                round($item['price'] / $item['duration_days'], 2) : 0;
            $item['formatted_per_day'] = 'N$' . number_format($item['per_day_cost'], 2);
        }
        
        return $pricing;
    }
    
    /**
     * Emergency fallback pricing (only used if database fails)
     * @param int $durationDays Duration in days
     * @return float Fallback price
     */
    private function getFallbackPrice($durationDays) {
        $fallbacks = [
            7 => 1200.00,
            14 => 2000.00,
            30 => 3500.00,
            90 => 9000.00,
            180 => 18000.00,
            365 => 30000.00
        ];
        
        // Find closest match
        $closest = null;
        $minDiff = PHP_INT_MAX;
        
        foreach ($fallbacks as $days => $price) {
            $diff = abs($durationDays - $days);
            if ($diff < $minDiff) {
                $minDiff = $diff;
                $closest = $price;
            }
        }
        
        return $closest ?? 3500.00;
    }
    
    /**
     * Clear pricing cache
     */
    public function clearCache() {
        $this->cache = [];
    }
}
