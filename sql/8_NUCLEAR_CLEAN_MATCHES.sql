-- STEP 1: Nuclear clean all match data
-- WARNING: This deletes ALL existing matches
-- They will be recalculated with the new, strict algorithm

TRUNCATE TABLE match_scores;

-- Verify it's empty
SELECT COUNT(*) as remaining_matches FROM match_scores;
-- Should return: 0

SELECT 'All matches deleted. Ready for recalculation.' as status;
