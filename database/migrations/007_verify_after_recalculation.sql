-- =====================================================
-- VERIFY NEW SCORING SYSTEM AFTER RECALCULATION
-- Run this AFTER you've recalculated matches
-- =====================================================

-- Check 1: How many matches were created?
SELECT 
    'Total Matches' as metric,
    COUNT(*) as value
FROM match_scores;

-- Check 2: Verify scores don't exceed max values
SELECT 
    'Invalid Phase Scores' as issue,
    COUNT(*) as count
FROM match_scores 
WHERE phase_score > 40 OR phase_score < 0;

SELECT 
    'Invalid Subject Scores' as issue,
    COUNT(*) as count
FROM match_scores 
WHERE subject_score > 30 OR subject_score < 0;

SELECT 
    'Invalid Location Scores' as issue,
    COUNT(*) as count
FROM match_scores 
WHERE location_score > 30 OR location_score < 0;

SELECT 
    'Invalid Total Scores' as issue,
    COUNT(*) as count
FROM match_scores 
WHERE total_score > 100 OR total_score < 0;

-- Check 3: Score distribution (should be varied, not all the same)
SELECT 
    'Score Distribution' as metric,
    COUNT(DISTINCT total_score) as unique_scores,
    MIN(total_score) as min_score,
    MAX(total_score) as max_score,
    AVG(total_score) as avg_score
FROM match_scores;

-- Check 4: Component averages
SELECT 
    'Component Averages' as metric,
    ROUND(AVG(phase_score), 2) as avg_phase,
    ROUND(AVG(subject_score), 2) as avg_subject,
    ROUND(AVG(location_score), 2) as avg_location,
    ROUND(AVG(total_score), 2) as avg_total
FROM match_scores;

-- Check 5: Sample matches to verify calculation
SELECT 
    user_a_id,
    user_b_id,
    phase_score,
    subject_score,
    location_score,
    total_score
FROM match_scores
ORDER BY RAND()
LIMIT 10;
