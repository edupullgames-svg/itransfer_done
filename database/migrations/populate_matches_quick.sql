-- ============================================================================
-- QUICK MATCH POPULATION (SQL Fallback Method)
-- ============================================================================
-- This is a direct SQL approach to populate matches
-- Use this if the PHP script fails or for initial bulk population
-- WARNING: This is a simplified version - PHP script has more sophisticated logic
-- ============================================================================

-- Step 1: Create temporary table with user pairs
DROP TEMPORARY TABLE IF EXISTS temp_user_pairs;

CREATE TEMPORARY TABLE temp_user_pairs AS
SELECT 
    ua.id as user_a_id,
    ub.id as user_b_id,
    tra.id as request_a_id,
    trb.id as request_b_id,
    ua.role,
    -- Teaching phases from profiles
    pa.grades_taught as grades_a,
    pb.grades_taught as grades_b,
    -- Subjects from profiles
    pa.subjects_taught as subjects_a,
    pb.subjects_taught as subjects_b,
    -- Current locations
    tra.current_region as current_region_a,
    tra.current_circuit as current_circuit_a,
    tra.current_school as current_school_a,
    trb.current_region as current_region_b,
    trb.current_circuit as current_circuit_b,
    trb.current_school as current_school_b,
    -- Desired locations
    tra.desired_region as desired_region_a,
    tra.desired_circuit as desired_circuit_a,
    tra.desired_school as desired_school_a,
    trb.desired_region as desired_region_b,
    trb.desired_circuit as desired_circuit_b,
    trb.desired_school as desired_school_b
FROM users ua
INNER JOIN transfer_requests tra ON ua.id = tra.user_id
INNER JOIN profiles pa ON ua.id = pa.user_id
CROSS JOIN users ub
INNER JOIN transfer_requests trb ON ub.id = trb.user_id
INNER JOIN profiles pb ON ub.id = pb.user_id
WHERE ua.id < ub.id  -- Avoid duplicates (only A < B pairs)
  AND ua.approval_status = 'approved'
  AND ub.approval_status = 'approved'
  AND tra.status = 'active'
  AND trb.status = 'active'
  AND UPPER(ua.role) = UPPER(ub.role)  -- Same role
  AND ua.role IN ('teacher', 'hod', 'principal', 'secretary');

-- Step 2: Calculate simple scores and insert
-- Note: This is simplified - PHP version has more sophisticated grade/phase matching
INSERT INTO match_scores (
    user_a_id,
    user_b_id,
    request_a_id,
    request_b_id,
    phase_score,
    subject_score,
    location_score,
    total_score,
    match_quality,
    is_mutual,
    is_mutual_match,
    match_status,
    last_calculated,
    created_at,
    updated_at
)
SELECT 
    user_a_id,
    user_b_id,
    request_a_id,
    request_b_id,
    -- Simple phase score (30 points if grades overlap)
    CASE 
        WHEN grades_a IS NOT NULL AND grades_b IS NOT NULL AND
             (FIND_IN_SET(SUBSTRING_INDEX(grades_a, ',', 1), grades_b) > 0 OR
              FIND_IN_SET(SUBSTRING_INDEX(grades_b, ',', 1), grades_a) > 0)
        THEN 30
        ELSE 0
    END as phase_score,
    
    -- Simple subject score (25 points if subjects overlap)
    CASE 
        WHEN subjects_a IS NOT NULL AND subjects_b IS NOT NULL AND
             (INSTR(subjects_a, SUBSTRING_INDEX(subjects_b, ',', 1)) > 0 OR
              INSTR(subjects_b, SUBSTRING_INDEX(subjects_a, ',', 1)) > 0)
        THEN 25
        ELSE 5
    END as subject_score,
    
    -- Location score (perfect mutual swap = 30 points)
    CASE
        -- Perfect region swap
        WHEN desired_region_a = current_region_b 
         AND desired_region_b = current_region_a
        THEN 30
        -- One-way region match
        WHEN desired_region_a = current_region_b 
          OR desired_region_b = current_region_a
        THEN 15
        ELSE 0
    END as location_score,
    
    -- Total score
    (
        CASE 
            WHEN grades_a IS NOT NULL AND grades_b IS NOT NULL AND
                 (FIND_IN_SET(SUBSTRING_INDEX(grades_a, ',', 1), grades_b) > 0 OR
                  FIND_IN_SET(SUBSTRING_INDEX(grades_b, ',', 1), grades_a) > 0)
            THEN 30
            ELSE 0
        END +
        CASE 
            WHEN subjects_a IS NOT NULL AND subjects_b IS NOT NULL AND
                 (INSTR(subjects_a, SUBSTRING_INDEX(subjects_b, ',', 1)) > 0 OR
                  INSTR(subjects_b, SUBSTRING_INDEX(subjects_a, ',', 1)) > 0)
            THEN 25
            ELSE 5
        END +
        CASE
            WHEN desired_region_a = current_region_b 
             AND desired_region_b = current_region_a
            THEN 30
            WHEN desired_region_a = current_region_b 
              OR desired_region_b = current_region_a
            THEN 15
            ELSE 0
        END
    ) as total_score,
    
    -- Match quality
    CASE
        WHEN (
            CASE 
                WHEN grades_a IS NOT NULL AND grades_b IS NOT NULL AND
                     (FIND_IN_SET(SUBSTRING_INDEX(grades_a, ',', 1), grades_b) > 0 OR
                      FIND_IN_SET(SUBSTRING_INDEX(grades_b, ',', 1), grades_a) > 0)
                THEN 30
                ELSE 0
            END +
            CASE 
                WHEN subjects_a IS NOT NULL AND subjects_b IS NOT NULL AND
                     (INSTR(subjects_a, SUBSTRING_INDEX(subjects_b, ',', 1)) > 0 OR
                      INSTR(subjects_b, SUBSTRING_INDEX(subjects_a, ',', 1)) > 0)
                THEN 25
                ELSE 5
            END +
            CASE
                WHEN desired_region_a = current_region_b 
                 AND desired_region_b = current_region_a
                THEN 30
                WHEN desired_region_a = current_region_b 
                  OR desired_region_b = current_region_a
                THEN 15
                ELSE 0
            END
        ) >= 85 THEN 'excellent'
        WHEN (
            CASE 
                WHEN grades_a IS NOT NULL AND grades_b IS NOT NULL AND
                     (FIND_IN_SET(SUBSTRING_INDEX(grades_a, ',', 1), grades_b) > 0 OR
                      FIND_IN_SET(SUBSTRING_INDEX(grades_b, ',', 1), grades_a) > 0)
                THEN 30
                ELSE 0
            END +
            CASE 
                WHEN subjects_a IS NOT NULL AND subjects_b IS NOT NULL AND
                     (INSTR(subjects_a, SUBSTRING_INDEX(subjects_b, ',', 1)) > 0 OR
                      INSTR(subjects_b, SUBSTRING_INDEX(subjects_a, ',', 1)) > 0)
                THEN 25
                ELSE 5
            END +
            CASE
                WHEN desired_region_a = current_region_b 
                 AND desired_region_b = current_region_a
                THEN 30
                WHEN desired_region_a = current_region_b 
                  OR desired_region_b = current_region_a
                THEN 15
                ELSE 0
            END
        ) >= 70 THEN 'good'
        WHEN (
            CASE 
                WHEN grades_a IS NOT NULL AND grades_b IS NOT NULL AND
                     (FIND_IN_SET(SUBSTRING_INDEX(grades_a, ',', 1), grades_b) > 0 OR
                      FIND_IN_SET(SUBSTRING_INDEX(grades_b, ',', 1), grades_a) > 0)
                THEN 30
                ELSE 0
            END +
            CASE 
                WHEN subjects_a IS NOT NULL AND subjects_b IS NOT NULL AND
                     (INSTR(subjects_a, SUBSTRING_INDEX(subjects_b, ',', 1)) > 0 OR
                      INSTR(subjects_b, SUBSTRING_INDEX(subjects_a, ',', 1)) > 0)
                THEN 25
                ELSE 5
            END +
            CASE
                WHEN desired_region_a = current_region_b 
                 AND desired_region_b = current_region_a
                THEN 30
                WHEN desired_region_a = current_region_b 
                  OR desired_region_b = current_region_a
                THEN 15
                ELSE 0
            END
        ) >= 55 THEN 'fair'
        ELSE 'poor'
    END as match_quality,
    
    -- Is mutual (location score >= 20)
    CASE
        WHEN desired_region_a = current_region_b 
         AND desired_region_b = current_region_a
        THEN 1
        ELSE 0
    END as is_mutual,
    
    -- Is mutual match (same as is_mutual for compatibility)
    CASE
        WHEN desired_region_a = current_region_b 
         AND desired_region_b = current_region_a
        THEN 1
        ELSE 0
    END as is_mutual_match,
    
    'potential' as match_status,
    NOW() as last_calculated,
    NOW() as created_at,
    NOW() as updated_at
    
FROM temp_user_pairs
HAVING total_score >= 45  -- Only save matches with minimum score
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
    match_status = VALUES(match_status),
    last_calculated = NOW(),
    updated_at = CURRENT_TIMESTAMP;

-- Step 3: Clean up
DROP TEMPORARY TABLE IF EXISTS temp_user_pairs;

-- Step 4: Show results
SELECT 
    COUNT(*) as total_matches,
    SUM(CASE WHEN match_quality = 'excellent' THEN 1 ELSE 0 END) as excellent_matches,
    SUM(CASE WHEN match_quality = 'good' THEN 1 ELSE 0 END) as good_matches,
    SUM(CASE WHEN match_quality = 'fair' THEN 1 ELSE 0 END) as fair_matches,
    SUM(CASE WHEN is_mutual = 1 THEN 1 ELSE 0 END) as mutual_matches,
    AVG(total_score) as avg_score
FROM match_scores;

-- ============================================================================
-- USAGE INSTRUCTIONS:
-- 1. Run this SQL script in phpMyAdmin or MySQL command line
-- 2. Check the results at the end
-- 3. Go to admin/matches.php to view the matches
-- 
-- NOTE: For more accurate matching, use the PHP script instead:
--       admin/tools/run-match-calculation.php
-- ============================================================================
