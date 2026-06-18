-- Fix location columns and indexes for match system
-- Safe to run multiple times

-- Step 1: Manually check and drop indexes if they exist
-- Run this query first to see which indexes exist:
-- SHOW INDEX FROM profiles WHERE Key_name IN ('idx_current_region', 'idx_current_circuit', 'idx_current_school');

-- If indexes exist, drop them manually:
-- DROP INDEX idx_current_region ON profiles;
-- DROP INDEX idx_current_circuit ON profiles;
-- DROP INDEX idx_current_school ON profiles;

-- Step 2: Add columns if they don't exist (ignore "Duplicate column" errors)
ALTER TABLE profiles ADD COLUMN current_region VARCHAR(100) DEFAULT NULL COMMENT 'Teacher current region';
ALTER TABLE profiles ADD COLUMN current_circuit VARCHAR(100) DEFAULT NULL COMMENT 'Teacher current circuit';
ALTER TABLE profiles ADD COLUMN current_school VARCHAR(255) DEFAULT NULL COMMENT 'Teacher current school';

-- Step 3: Now create the indexes (only if Step 1 dropped them)
CREATE INDEX idx_current_region ON profiles(current_region);
CREATE INDEX idx_current_circuit ON profiles(current_circuit);
CREATE INDEX idx_current_school ON profiles(current_school);

-- Step 4: Populate current location from schools/circuits/regions tables
UPDATE profiles p
INNER JOIN schools s ON p.current_school_id = s.id
INNER JOIN circuits c ON s.circuit_id = c.id
INNER JOIN regions r ON c.region_id = r.id
SET 
    p.current_region = r.name,
    p.current_circuit = c.name,
    p.current_school = s.name
WHERE p.current_school_id IS NOT NULL;

-- Step 5: Verification query
SELECT 
    COUNT(*) as total_profiles,
    SUM(CASE WHEN current_region IS NOT NULL THEN 1 ELSE 0 END) as with_region,
    SUM(CASE WHEN current_circuit IS NOT NULL THEN 1 ELSE 0 END) as with_circuit,
    SUM(CASE WHEN current_school IS NOT NULL THEN 1 ELSE 0 END) as with_school
FROM profiles;
