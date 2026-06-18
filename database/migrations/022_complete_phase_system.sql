-- =================================================================
-- Migration: Complete Phase System Implementation
-- Description: Final migration to tie everything together
-- Date: 2025-01-05
-- =================================================================

-- Add is_primary_assignment column before using it
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND COLUMN_NAME = 'is_primary_assignment'
);

SET @sql = IF(@col_exists = 0,
  'ALTER TABLE user_phase_assignments ADD COLUMN is_primary_assignment BOOLEAN DEFAULT FALSE COMMENT "Whether this is the primary phase assignment"',
  'SELECT "Column is_primary_assignment already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add assigned_by_admin column for tracking
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND COLUMN_NAME = 'assigned_by_admin'
);

SET @sql = IF(@col_exists = 0,
  'ALTER TABLE user_phase_assignments ADD COLUMN assigned_by_admin BOOLEAN DEFAULT FALSE COMMENT "Whether assigned by admin vs user"',
  'SELECT "Column assigned_by_admin already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Now we can safely update existing phase assignments to mark primary
UPDATE user_phase_assignments upa
INNER JOIN user_teaching_profiles utp ON upa.user_id = utp.user_id
SET upa.is_primary_assignment = 1
WHERE upa.phase COLLATE utf8mb4_unicode_ci = utp.primary_phase COLLATE utf8mb4_unicode_ci;

-- Create index for performance
SET @idx_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.STATISTICS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'user_phase_assignments' 
  AND INDEX_NAME = 'idx_upa_user_phase_primary'
);

SET @sql = IF(@idx_exists = 0,
  'CREATE INDEX idx_upa_user_phase_primary ON user_phase_assignments(user_id, phase, is_primary_assignment)',
  'SELECT "Index idx_upa_user_phase_primary already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add multi_phase_bonus column to match_scores for new scoring system
SET @col_exists = (
  SELECT COUNT(*) 
  FROM INFORMATION_SCHEMA.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'match_scores' 
  AND COLUMN_NAME = 'multi_phase_bonus'
);

SET @sql = IF(@col_exists = 0,
  'ALTER TABLE match_scores ADD COLUMN multi_phase_bonus DECIMAL(5,2) DEFAULT 0 COMMENT "Bonus points for multi-phase flexibility"',
  'SELECT "Column multi_phase_bonus already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create admin audit log table for compliance and debugging
CREATE TABLE IF NOT EXISTS admin_audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_id INT DEFAULT NULL,
    metadata JSON DEFAULT NULL,
    description TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_admin (admin_id),
    INDEX idx_action (action),
    INDEX idx_resource (resource_type, resource_id),
    INDEX idx_created (created_at),
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verification queries
SELECT '✓ Phase system implementation complete!' as status;

SELECT CONCAT('✓ Marked ', COUNT(*), ' primary phase assignments') as status
FROM user_phase_assignments 
WHERE is_primary_assignment = 1;

SELECT 
  phase,
  SUM(is_primary_assignment) as primary_count,
  COUNT(*) - SUM(is_primary_assignment) as secondary_count,
  COUNT(*) as total
FROM user_phase_assignments
GROUP BY phase
ORDER BY phase;
