-- Fixed UNIQUE KEY to use separate year/month columns instead of DATE_FORMAT() which MySQL doesn't support in indexes
CREATE TABLE IF NOT EXISTS match_view_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    match_id INT NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    view_year SMALLINT AS (YEAR(viewed_at)) STORED,
    view_month TINYINT AS (MONTH(viewed_at)) STORED,
    UNIQUE KEY unique_monthly_view (user_id, match_id, view_year, view_month),
    INDEX idx_user_month (user_id, view_year, view_month),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add monthly view counter to users table for quick access
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS monthly_match_views INT DEFAULT 0 COMMENT 'Current month match views for Standard plan limits';

-- Verification query
SELECT 
    'match_view_tracking' as table_name,
    COUNT(*) as total_views,
    COUNT(DISTINCT user_id) as unique_users
FROM match_view_tracking;
