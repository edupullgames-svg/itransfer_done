-- Create user_phase_assignments table to maintain exact Phase → Grade → Subject relationships
-- This replaces the simplified user_grades + user_subjects tables

CREATE TABLE IF NOT EXISTS user_phase_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    phase VARCHAR(50) NOT NULL COMMENT 'Junior Primary, Upper Primary, Junior Secondary, Senior Secondary',
    grade_level INT NOT NULL COMMENT 'Grade number (1-12)',
    subject_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_assignment (user_id, phase, grade_level, subject_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    INDEX idx_user_phase (user_id, phase),
    INDEX idx_phase_grade (phase, grade_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add comment to explain the table purpose
ALTER TABLE user_phase_assignments 
COMMENT = 'Stores phase-specific teaching assignments. Each row represents: User X teaches Subject Y in Grade Z within Phase W';
