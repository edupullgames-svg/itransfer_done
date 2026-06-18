<?php
/**
 * @deprecated v2.3.0 - Use UnifiedMatchingEngine instead
 * 
 * WARNING: This class uses an INCORRECT formula that totals 110 points instead of 100.
 * It has been deprecated and now delegates all calls to UnifiedMatchingEngine.
 * 
 * Old formula (WRONG):
 * - Phase: 40 points
 * - Subject: 30 points  
 * - Location: 30 points
 * - Multi-phase bonus: 10 points
 * - TOTAL: 110 points (incorrect!)
 * 
 * Correct formula (UnifiedMatchingEngine):
 * - Location: 50 points
 * - Phase: 20 points
 * - Grade: 15 points
 * - Subject: 15 points
 * - TOTAL: 100 points
 * 
 * DO NOT USE THIS CLASS FOR NEW CODE.
 */

require_once __DIR__ . '/UnifiedMatchingEngine.php';

class ImprovedMatchingEngine {
    private $pdo;
    private $unifiedEngine;
    private static $deprecationWarned = false;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->unifiedEngine = new UnifiedMatchingEngine($pdo);
        
        // Log deprecation warning once per request
        if (!self::$deprecationWarned) {
            trigger_error(
                'ImprovedMatchingEngine is deprecated and uses incorrect scoring (110 total). ' .
                'Use UnifiedMatchingEngine instead. This class now delegates to UnifiedMatchingEngine.',
                E_USER_DEPRECATED
            );
            error_log('[DEPRECATED] ImprovedMatchingEngine instantiated - should use UnifiedMatchingEngine');
            self::$deprecationWarned = true;
        }
    }
    
    /**
     * @deprecated Use UnifiedMatchingEngine::calculateMatches() instead
     */
    public function calculateMatches($userId, $limit = 50) {
        error_log("[DEPRECATED] ImprovedMatchingEngine::calculateMatches() called for user $userId - delegating to UnifiedMatchingEngine");
        return $this->unifiedEngine->calculateMatches($userId, $limit);
    }
    
    /**
     * @deprecated Use UnifiedMatchingEngine::calculateMatchesForUser() instead
     */
    public function calculateMatchesForUser($userId) {
        error_log("[DEPRECATED] ImprovedMatchingEngine::calculateMatchesForUser() called for user $userId - delegating to UnifiedMatchingEngine");
        return $this->unifiedEngine->calculateMatchesForUser($userId);
    }
    
    /**
     * @deprecated Use UnifiedMatchingEngine::batchCalculateMatches() instead
     */
    public function batchCalculateMatches() {
        error_log("[DEPRECATED] ImprovedMatchingEngine::batchCalculateMatches() called - delegating to UnifiedMatchingEngine");
        return $this->unifiedEngine->batchCalculateMatches();
    }
    
    /**
     * Helper to get the correct engine
     * @return UnifiedMatchingEngine
     */
    public function getUnifiedEngine() {
        return $this->unifiedEngine;
    }
}
