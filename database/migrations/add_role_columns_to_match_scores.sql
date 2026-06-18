-- Phase 1: Add role columns to match_scores for role-segregated matching
-- This enables secretaries to match only with secretaries, teachers with teachers, etc.

ALTER TABLE match_scores 
ADD COLUMN user_a_role VARCHAR(20) AFTER user_a_id,
ADD COLUMN user_b_role VARCHAR(20) AFTER user_b_id,
ADD INDEX idx_role_matching (user_a_role, user_b_role),
ADD INDEX idx_total_score_role (total_score, user_a_role, user_b_role);

-- Backfill existing data with role information
UPDATE match_scores ms
INNER JOIN users ua ON ms.user_a_id = ua.id
INNER JOIN users ub ON ms.user_b_id = ub.id
SET ms.user_a_role = ua.role, 
    ms.user_b_role = ub.role;

-- Add same-role matching index for faster queries
ALTER TABLE matches 
ADD INDEX idx_user_roles (user_a_id, user_b_id);
