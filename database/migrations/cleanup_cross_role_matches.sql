-- Phase 3: Remove any existing cross-role matches from the database
-- This ensures secretaries don't see teacher matches and vice versa

-- Delete cross-role matches from match_scores
DELETE ms FROM match_scores ms
INNER JOIN users ua ON ms.user_a_id = ua.id
INNER JOIN users ub ON ms.user_b_id = ub.id
WHERE ua.role != ub.role;

-- Delete cross-role matches from matches table
DELETE m FROM matches m
INNER JOIN users ua ON m.user_a_id = ua.id
INNER JOIN users ub ON m.user_b_id = ub.id
WHERE ua.role != ub.role;

-- Verify cleanup (should return 0 rows)
SELECT COUNT(*) as cross_role_matches_remaining
FROM match_scores ms
INNER JOIN users ua ON ms.user_a_id = ua.id
INNER JOIN users ub ON ms.user_b_id = ub.id
WHERE ua.role != ub.role;
