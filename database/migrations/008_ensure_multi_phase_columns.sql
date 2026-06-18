-- Remove IF NOT EXISTS from ALTER TABLE ADD COLUMN - not supported in MySQL 5.7
-- Universal migration that works in all MySQL versions
-- Safe to run multiple times - will show "Duplicate column" errors if columns exist (these are safe to ignore)

-- Add teaching_phases JSON column
ALTER TABLE profiles 
ADD COLUMN teaching_phases JSON DEFAULT NULL 
COMMENT 'Multi-phase teaching data: {phase: {subjects: [], grades: []}}';

-- Add primary_teaching_phase VARCHAR column
ALTER TABLE profiles 
ADD COLUMN primary_teaching_phase VARCHAR(50) DEFAULT NULL 
COMMENT 'Primary/main teaching phase';

-- Add indexes
ALTER TABLE profiles ADD INDEX idx_primary_phase (primary_teaching_phase);
ALTER TABLE profiles ADD INDEX idx_teaching_phase (teaching_phase);

-- Create phase compatibility table if it doesn't exist
CREATE TABLE IF NOT EXISTS phase_compatibility (
    id INT PRIMARY KEY AUTO_INCREMENT,
    from_phase VARCHAR(50) NOT NULL,
    to_phase VARCHAR(50) NOT NULL,
    compatibility_score DECIMAL(3,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_phase_pair (from_phase, to_phase)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert phase compatibility rules (safe - IGNORE duplicates)
INSERT IGNORE INTO phase_compatibility (from_phase, to_phase, compatibility_score) VALUES
('junior-secondary', 'upper-primary', 0.90),
('senior-secondary', 'junior-secondary', 0.90),
('senior-secondary', 'upper-primary', 0.85);

-- Show status
SELECT 'Multi-phase teaching system ready!' AS Status;
SELECT COUNT(*) as users_with_phase FROM profiles WHERE teaching_phase IS NOT NULL;
SELECT COUNT(*) as users_with_multi_phase FROM profiles WHERE teaching_phases IS NOT NULL;
