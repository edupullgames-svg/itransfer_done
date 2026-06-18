-- ==============================================================
-- STEP 2: Recalculate Match Scores with Clean Data
-- ==============================================================
-- After fixing user_grades and user_subjects, we need to
-- recalculate all match scores using the correct data
-- ==============================================================

-- Backup existing match_scores
CREATE TABLE IF NOT EXISTS match_scores_backup AS SELECT * FROM match_scores;

-- Clear old match scores
DELETE FROM match_scores;

-- You need to run this from command line:
-- php /path/to/your/scripts/calculate-matches.php

-- Or if you want to do it via SQL trigger:
-- (This assumes your calculate-matches.php logic is available as stored procedure)

SELECT 'Match scores cleared. Now run: php scripts/calculate-matches.php' as next_step;
