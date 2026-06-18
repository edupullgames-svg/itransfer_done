-- ============================================================
-- VERIFICATION: Check New Scoring System
-- Run AFTER match recalculation completes
-- ============================================================

-- Check 1: Verify no scores exceed new maximums
SELECT 
    'Score Validation' as check_name,
    COUNT(*) as total_matches,
    COUNT(CASE WHEN phase_score > 40 THEN 1 END) as phase_exceeds_max,
    COUNT(CASE WHEN subject_score > 30 THEN 1 END) as subject_exceeds_max,
    COUNT(CASE WHEN location_score > 30 THEN 1 END) as location_exceeds_max,
    COUNT(CASE WHEN total_score > 100 THEN 1 END) as total_exceeds_max
FROM match_scores;

-- Check 2: Score distribution
SELECT 
    'Score Distribution' as check_name,
    MIN(total_score) as min_score,
    MAX(total_score) as max_score,
    AVG(total_score) as avg_score,
    COUNT(DISTINCT total_score) as unique_scores
FROM match_scores;

-- Check 3: Component breakdown
SELECT 
    'Component Averages' as check_name,
    AVG(phase_score) as avg_phase,
    AVG(subject_score) as avg_subject,
    AVG(location_score) as avg_location
FROM match_scores;

-- Check 4: Sample matches
SELECT 
    user_a_id,
    user_b_id,
    phase_score,
    subject_score,
    location_score,
    total_score
FROM match_scores
ORDER BY total_score DESC
LIMIT 10;
