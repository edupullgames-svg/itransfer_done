-- ============================================================================
-- MULTI-PHASE TEACHING SYSTEM (FIXED SQL SYNTAX)
-- Allows teachers to select multiple teaching phases and subjects per phase
-- ============================================================================

-- Fixed SQL syntax - MySQL doesn't support IF NOT EXISTS in ALTER TABLE ADD COLUMN
-- Check and add teaching_phases column
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'profiles' 
    AND COLUMN_NAME = 'teaching_phases');

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE profiles ADD COLUMN teaching_phases JSON DEFAULT NULL COMMENT ''Multi-phase teaching data: {phase: {subjects: [], grades: []}}''',
    'SELECT ''Column teaching_phases already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add primary_teaching_phase column
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'profiles' 
    AND COLUMN_NAME = 'primary_teaching_phase');

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE profiles ADD COLUMN primary_teaching_phase VARCHAR(50) DEFAULT NULL COMMENT ''Primary/main teaching phase''',
    'SELECT ''Column primary_teaching_phase already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add indexes for phase searching
SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'profiles' 
    AND INDEX_NAME = 'idx_primary_phase');

SET @sql = IF(@idx_exists = 0,
    'ALTER TABLE profiles ADD INDEX idx_primary_phase (primary_teaching_phase)',
    'SELECT ''Index idx_primary_phase already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'profiles' 
    AND INDEX_NAME = 'idx_teaching_phase');

SET @sql = IF(@idx_exists = 0,
    'ALTER TABLE profiles ADD INDEX idx_teaching_phase (teaching_phase)',
    'SELECT ''Index idx_teaching_phase already exists'' as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update teaching_phase column to allow longer values
ALTER TABLE profiles MODIFY COLUMN teaching_phase VARCHAR(100) DEFAULT NULL;

-- Create phase compatibility table for cross-phase matching
CREATE TABLE IF NOT EXISTS phase_compatibility (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phase_from VARCHAR(50) NOT NULL COMMENT 'Source teaching phase',
    phase_to VARCHAR(50) NOT NULL COMMENT 'Target compatible phase',
    compatibility_score INT DEFAULT 90 COMMENT 'Compatibility percentage (0-100)',
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_compatibility (phase_from, phase_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Defines which teaching phases are compatible for cross-phase matching';

-- Insert cross-phase compatibility rules
INSERT IGNORE INTO phase_compatibility (phase_from, phase_to, compatibility_score, description) VALUES
('junior-secondary', 'upper-primary', 90, 'Junior Secondary teachers can teach Upper Primary'),
('senior-secondary', 'junior-secondary', 90, 'Senior Secondary teachers can teach Junior Secondary'),
('senior-secondary', 'upper-primary', 85, 'Senior Secondary teachers can teach Upper Primary'),
('upper-primary', 'junior-primary', 75, 'Upper Primary teachers can assist Junior Primary');

-- Update existing users to use primary_teaching_phase
UPDATE profiles 
SET primary_teaching_phase = teaching_phase 
WHERE teaching_phase IS NOT NULL AND primary_teaching_phase IS NULL;

-- Success message
SELECT 'Multi-phase teaching system migration completed successfully!' as status;
