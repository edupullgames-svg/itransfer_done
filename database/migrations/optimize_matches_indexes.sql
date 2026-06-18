-- Optimize match_scores query performance
-- Run this to speed up the admin matches page

-- Add composite indexes for common query patterns
ALTER TABLE match_scores ADD INDEX idx_score_mutual (total_score, is_mutual_match);

ALTER TABLE match_scores ADD INDEX idx_status_score (match_status, total_score);

-- Ensure users table has indexes on commonly queried columns
ALTER TABLE users ADD INDEX idx_name (name(100));

ALTER TABLE users ADD INDEX idx_email (email(100));

-- Analyze tables to update statistics for query optimizer
ANALYZE TABLE match_scores;
ANALYZE TABLE users;

-- Run "SHOW INDEX FROM match_scores;" manually in phpMyAdmin to verify indexes
