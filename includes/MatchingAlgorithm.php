<?php
/**
 * Matching Algorithm
 * Calculates match scores between transfer requests
 */

class MatchingAlgorithm {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Find matches for a transfer request
     */
    public function findMatches($requestId, $limit = 10) {
        try {
            // Get the source request details
            $stmt = $this->pdo->prepare("
                SELECT tr.*, u.id as user_id, u.name, u.profile_picture_url, u.gender,
                       p.qualification, p.years_experience, p.subject_specialization
                FROM transfer_requests tr
                JOIN users u ON tr.user_id = u.id
                LEFT JOIN profiles p ON u.id = p.user_id
                WHERE tr.id = ?
            ");
            $stmt->execute([$requestId]);
            $sourceRequest = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$sourceRequest) {
                return [];
            }
            
            // Find potential matches
            $stmt = $this->pdo->prepare("
                SELECT tr.*, u.id as user_id, u.name, u.profile_picture_url, u.gender,
                       p.qualification, p.years_experience, p.subject_specialization,
                       r_current.name as current_region_name,
                       r_desired.name as desired_region_name,
                       c_current.name as current_circuit_name,
                       c_desired.name as desired_circuit_name
                FROM transfer_requests tr
                JOIN users u ON tr.user_id = u.id
                LEFT JOIN profiles p ON u.id = p.user_id
                LEFT JOIN regions r_current ON tr.current_region_id = r_current.id
                LEFT JOIN regions r_desired ON tr.desired_region_id = r_desired.id
                LEFT JOIN circuits c_current ON tr.current_circuit_id = c_current.id
                LEFT JOIN circuits c_desired ON tr.desired_circuit_id = c_desired.id
                WHERE tr.status = 'active'
                  AND tr.id != ?
                  AND tr.user_id != ?
                ORDER BY tr.created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$requestId, $sourceRequest['user_id']]);
            $potentialMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate match scores
            $matches = [];
            foreach ($potentialMatches as $match) {
                $score = $this->calculateMatchScore($sourceRequest, $match);
                
                if ($score > 0) {
                    $match['match_score'] = $score;
                    $match['match_reasons'] = $this->getMatchReasons($sourceRequest, $match);
                    $matches[] = $match;
                }
            }
            
            // Sort by score descending
            usort($matches, function($a, $b) {
                return $b['match_score'] - $a['match_score'];
            });
            
            return array_slice($matches, 0, $limit);
            
        } catch (PDOException $e) {
            error_log("Matching algorithm error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Calculate match score between two requests
     */
    private function calculateMatchScore($source, $target) {
        $score = 0;
        
        // Perfect region match (current <-> desired)
        if ($source['current_region_id'] == $target['desired_region_id'] && 
            $source['desired_region_id'] == $target['current_region_id']) {
            $score += 100;
        }
        
        // One-way region match
        if ($source['current_region_id'] == $target['desired_region_id']) {
            $score += 50;
        }
        if ($source['desired_region_id'] == $target['current_region_id']) {
            $score += 50;
        }
        
        // Circuit match
        if (!empty($source['current_circuit_id']) && !empty($target['desired_circuit_id']) &&
            $source['current_circuit_id'] == $target['desired_circuit_id']) {
            $score += 30;
        }
        if (!empty($source['desired_circuit_id']) && !empty($target['current_circuit_id']) &&
            $source['desired_circuit_id'] == $target['current_circuit_id']) {
            $score += 30;
        }
        
        // Subject match
        if (!empty($source['subject_specialization']) && !empty($target['subject_specialization']) &&
            $source['subject_specialization'] == $target['subject_specialization']) {
            $score += 20;
        }
        
        // Qualification match
        if (!empty($source['qualification']) && !empty($target['qualification']) &&
            $source['qualification'] == $target['qualification']) {
            $score += 10;
        }
        
        return $score;
    }
    
    /**
     * Get human-readable match reasons
     */
    private function getMatchReasons($source, $target) {
        $reasons = [];
        
        if ($source['current_region_id'] == $target['desired_region_id'] && 
            $source['desired_region_id'] == $target['current_region_id']) {
            $reasons[] = "Perfect region swap match";
        }
        
        if ($source['current_region_id'] == $target['desired_region_id']) {
            $reasons[] = "Your current region matches their desired region";
        }
        
        if ($source['desired_region_id'] == $target['current_region_id']) {
            $reasons[] = "Your desired region matches their current region";
        }
        
        if (!empty($source['subject_specialization']) && !empty($target['subject_specialization']) &&
            $source['subject_specialization'] == $target['subject_specialization']) {
            $reasons[] = "Same subject specialization";
        }
        
        return $reasons;
    }
}
