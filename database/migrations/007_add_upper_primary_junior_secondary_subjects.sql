-- ============================================================================
-- ADD NEW SUBJECTS TO UPPER PRIMARY AND JUNIOR SECONDARY
-- Surgical precision: Only adds subjects that don't exist yet
-- ============================================================================

-- Add Upper Primary subjects (4 new subjects)
INSERT IGNORE INTO subject_catalog (phase, subject_name, created_at) VALUES
('upper-primary', 'Natural Science and Health Education', NOW()),
('upper-primary', 'Arts', NOW()),
('upper-primary', 'Information and Communication', NOW()),
('upper-primary', 'Home Ecology', NOW());

-- Add Junior Secondary subjects (15 new subjects)
INSERT IGNORE INTO subject_catalog (phase, subject_name, created_at) VALUES
('junior-secondary', 'Biology', NOW()),
('junior-secondary', 'Chemistry', NOW()),
('junior-secondary', 'Physics', NOW()),
('junior-secondary', 'Development Studies', NOW()),
('junior-secondary', 'Business Studies', NOW()),
('junior-secondary', 'Economics', NOW()),
('junior-secondary', 'Entrepreneurship', NOW()),
('junior-secondary', 'Office Practice', NOW()),
('junior-secondary', 'Art and Design', NOW()),
('junior-secondary', 'Integrated Performing Arts', NOW()),
('junior-secondary', 'Life Skills', NOW()),
('junior-secondary', 'Information and Communication', NOW()),
('junior-secondary', 'Fashion and Fabrics', NOW()),
('junior-secondary', 'Woodwork', NOW()),
('junior-secondary', 'Metalwork and Welding', NOW());

-- Verify the additions
SELECT phase, COUNT(*) as subject_count 
FROM subject_catalog 
GROUP BY phase 
ORDER BY FIELD(phase, 'junior-primary', 'upper-primary', 'junior-secondary', 'senior-secondary');

-- Show all new subjects added
SELECT * FROM subject_catalog 
WHERE phase IN ('upper-primary', 'junior-secondary')
ORDER BY phase, subject_name;
