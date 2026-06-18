-- ============================================================================
-- SQL-ONLY MATCH CALCULATOR (Fallback Method)
-- ============================================================================
-- This is a pure SQL approach to calculate matches
-- Use this if the PHP script has issues
-- WARNING: This is a simplified version and may not be as sophisticated
-- ============================================================================

-- Clear existing matches first (optional)
-- TRUNCATE TABLE match_scores;

-- Insert new matches with basic scoring
-- This calculates location-based matches only
INSERT INTO match_scores (
    user_a_id,
    user_b_id,
    request_a_id,
    request_b_id,
    phase_score,
    role_score,
    subject_score,
    location_score,
    total_score,
    match_quality,
    is_mutual,
    is_mutual_match,
    match_status,
    last_calculated,
    created_at
)
SELECT 
    LEAST(u1.id, u2.id) as user_a_id,
    GREATEST(u1.id, u2.id) as user_b_id,
    tr1.id as request_a_id,
    tr2.id as request_b_id,
    
    -- Phase score: 40 points if same role
    CASE WHEN u1.role = u2.role THEN 40 ELSE 0 END as phase_score,
    
    -- Role score: included in phase
    0 as role_score,
    
    -- Subject score: would need complex logic, giving baseline 15
    15 as subject_score,
    
    -- Location score: mutual swap gets 30, one-way gets 15
    CASE 
        WHEN tr1.desired_region = tr2.current_region 
             AND tr2.desired_region = tr1.current_region THEN 30
        WHEN tr1.desired_region = tr2.current_region 
             OR tr2.desired_region = tr1.current_region THEN 15
        ELSE 0
    END as location_score,
    
    -- Total score calculation
    (
        CASE WHEN u1.role = u2.role THEN 40 ELSE 0 END +
        15 +
        CASE 
            WHEN tr1.desired_region = tr2.current_region 
                 AND tr2.desired_region = tr1.current_region THEN 30
            WHEN tr1.desired_region = tr2.current_region 
                 OR tr2.desired_region = tr1.current_region THEN 15
            ELSE 0
        END
    ) as total_score,
    
    -- Match quality
    CASE 
        WHEN (
            CASE WHEN u1.role = u2.role THEN 40 ELSE 0 END +
            15 +
            CASE 
                WHEN tr1.desired_region = tr2.current_region 
                     AND tr2.desired_region = tr1.current_region THEN 30
                WHEN tr1.desired_region = tr2.current_region 
                     OR tr2.desired_region = tr1.current_region THEN 15
                ELSE 0
            END
        ) >= 85 THEN 'excellent'
        WHEN (
            CASE WHEN u1.role = u2.role THEN 40 ELSE 0 END +
            15 +
            CASE 
                WHEN tr1.desired_region = tr2.current_region 
                     AND tr2.desired_region = tr1.current_region THEN 30
                WHEN tr1.desired_region = tr2.current_region 
                     OR tr2.desired_region = tr1.current_region THEN 15
                ELSE 0
            END
        ) >= 70 THEN 'good'
        WHEN (
            CASE WHEN u1.role = u2.role THEN 40 ELSE 0 END +
            15 +
            CASE 
                WHEN tr1.desired_region = tr2.current_region 
                     AND tr2.desired_region = tr1.current_region THEN 30
                WHEN tr1.desired_region = tr2.current_region 
                     OR tr2.desired_region = tr1.current_region THEN 15
                ELSE 0
            END
        ) >= 55 THEN 'fair'
        ELSE 'poor'
    END as match_quality,
    
    -- Is mutual
    CASE 
        WHEN tr1.desired_region = tr2.current_region 
             AND tr2.desired_region = tr1.current_region THEN 1
        ELSE 0
    END as is_mutual,
    
    -- Is mutual match (duplicate for compatibility)
    CASE 
        WHEN tr1.desired_region = tr2.current_region 
             AND tr2.desired_region = tr1.current_region THEN 1
        ELSE 0
    END as is_mutual_match,
    
    'potential' as match_status,
    NOW() as last_calculated,
    NOW() as created_at

FROM users u1
INNER JOIN transfer_requests tr1 ON u1.id = tr1.user_id
INNER JOIN users u2 ON u2.id > u1.id  -- Prevent duplicate pairs
INNER JOIN transfer_requests tr2 ON u2.id = tr2.user_id

WHERE u1.approval_status = 'approved'
  AND u2.approval_status = 'approved'
  AND tr1.status = 'active'
  AND tr2.status = 'active'
  AND u1.role = u2.role  -- Only match same roles
  AND u1.role IN ('teacher', 'hod', 'principal', 'secretary')
  
-- Only keep matches with score >= 45
HAVING total_score >= 45

ON DUPLICATE KEY UPDATE
    request_a_id = VALUES(request_a_id),
    request_b_id = VALUES(request_b_id),
    phase_score = VALUES(phase_score),
    subject_score = VALUES(subject_score),
    location_score = VALUES(location_score),
    total_score = VALUES(total_score),
    match_quality = VALUES(match_quality),
    is_mutual = VALUES(is_mutual),
    is_mutual_match = VALUES(is_mutual_match),
    last_calculated = NOW(),
    updated_at = CURRENT_TIMESTAMP;

-- Show results
SELECT 
    COUNT(*) as total_matches,
    SUM(CASE WHEN match_quality = 'excellent' THEN 1 ELSE 0 END) as excellent_matches,
    SUM(CASE WHEN match_quality = 'good' THEN 1 ELSE 0 END) as good_matches,
    SUM(CASE WHEN match_quality = 'fair' THEN 1 ELSE 0 END) as fair_matches,
    SUM(CASE WHEN is_mutual = 1 THEN 1 ELSE 0 END) as mutual_matches
FROM match_scores;
