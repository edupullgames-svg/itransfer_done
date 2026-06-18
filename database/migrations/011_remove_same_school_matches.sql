-- Migration 011: Remove same-school matches (v3.3.0 School Exclusion Rule)
--
-- ROOT CAUSE:
--   The UnifiedMatchingEngine never compared the two educators' CURRENT school, so
--   two teachers who already work at the SAME school were being scored and stored as
--   "matches". This is not a meaningful transfer opportunity - the platform exists to
--   move educators BETWEEN schools.
--
-- The engine has been fixed to disqualify same-school pairs going forward
-- (see includes/UnifiedMatchingEngine.php STEP 1.5). This migration purges the
-- bad records that were already stored before the fix.
--
-- NOTE: matching within the same REGION (different schools) is still allowed and is
--       NOT touched by this migration - we only remove SAME SCHOOL pairs.
--
-- Safe to run multiple times.

-- Preview how many same-school matches currently exist (optional, comment out in prod)
SELECT COUNT(*) AS same_school_matches_to_remove
FROM match_scores ms
WHERE EXISTS (
    SELECT 1
    FROM transfer_requests tra
    JOIN transfer_requests trb
        ON (
            (tra.current_school_id IS NOT NULL AND tra.current_school_id = trb.current_school_id)
            OR (tra.current_school IS NOT NULL AND tra.current_school <> ''
                AND LOWER(TRIM(tra.current_school)) = LOWER(TRIM(trb.current_school)))
        )
    WHERE tra.user_id = ms.user_a_id AND tra.status = 'active'
      AND trb.user_id = ms.user_b_id AND trb.status = 'active'
);

-- Delete same-school matches
DELETE ms
FROM match_scores ms
WHERE EXISTS (
    SELECT 1
    FROM transfer_requests tra
    JOIN transfer_requests trb
        ON (
            (tra.current_school_id IS NOT NULL AND tra.current_school_id = trb.current_school_id)
            OR (tra.current_school IS NOT NULL AND tra.current_school <> ''
                AND LOWER(TRIM(tra.current_school)) = LOWER(TRIM(trb.current_school)))
        )
    WHERE tra.user_id = ms.user_a_id AND tra.status = 'active'
      AND trb.user_id = ms.user_b_id AND trb.status = 'active'
);
