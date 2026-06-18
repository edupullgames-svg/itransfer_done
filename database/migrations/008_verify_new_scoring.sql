-- =====================================================
-- VERIFICATION: Check New Scoring System
-- =====================================================
-- Run this after recalculation to verify the new
-- scoring system is working correctly
-- =====================================================

-- Check 1: Score distribution
SELECT 
    'Phase Score' as component,
    MIN(phase_score) as min_score,
    MAX(phase_score) as max_score,
    AVG(phase_score) as avg_score,
    40 as max_possible
FROM match_scores
WHERE phase_score IS NOT NULL
UNION ALL
SELECT 
    'Subject Score' as component,
    MIN(subject_score) as min_score,
    MAX(subject_score) as max_score,
    AVG(subject_score) as avg_score,
    30 as max_possible
FROM match_scores
WHERE subject_score IS NOT NULL
UNION ALL
SELECT 
    'Location Score' as component,
    MIN(location_score) as min_score,
    MAX(location_score) as max_score,
    AVG(location_score) as avg_score,
    30 as max_possible
FROM match_scores
WHERE location_score IS NOT NULL
UNION ALL
SELECT 
    'Total Score' as component,
    MIN(total_score) as min_score,
    MAX(total_score) as max_score,
    AVG(total_score) as avg_score,
    100 as max_possible
FROM match_scores;

-- Check 2: Unique score distribution (should be many, not just 4)
SELECT 
    COUNT(DISTINCT total_score) as unique_scores,
    COUNT(*) as total_matches
FROM match_scores;

-- Check 3: Score pattern analysis
SELECT 
    total_score,
    COUNT(*) as match_count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM match_scores), 2) as percentage
FROM match_scores
GROUP BY total_score
ORDER BY match_count DESC
LIMIT 20;

-- Check 4: Verify no experience_score column exists
SHOW COLUMNS FROM match_scores;

-- Check 5: Sample matches with full breakdown
SELECT 
    user_a_id,
    user_b_id,
    phase_score,
    subject_score,
    location_score,
    total_score,
    created_at
FROM match_scores
ORDER BY RAND()
LIMIT 10;
