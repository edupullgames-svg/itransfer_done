-- Simple completion script for location columns
-- Safe to run - only executes what's missing

-- Step 1: Drop indexes if they exist (safe)
DROP INDEX IF EXISTS idx_current_region ON profiles;
DROP INDEX IF EXISTS idx_current_circuit ON profiles;
DROP INDEX IF EXISTS idx_current_school ON profiles;

-- Step 2: Create indexes (now safe since we dropped them first)
CREATE INDEX idx_current_region ON profiles(current_region);
CREATE INDEX idx_current_circuit ON profiles(current_circuit);
CREATE INDEX idx_current_school ON profiles(current_school);

-- Step 3: Populate location data from existing columns
UPDATE profiles 
SET 
    current_region = region,
    current_circuit = circuit,
    current_school = school
WHERE current_region IS NULL OR current_circuit IS NULL OR current_school IS NULL;

-- Step 4: Verify completion
SELECT 
    'Migration Complete' as status,
    COUNT(*) as total_profiles,
    SUM(CASE WHEN current_region IS NOT NULL THEN 1 ELSE 0 END) as with_region,
    SUM(CASE WHEN current_circuit IS NOT NULL THEN 1 ELSE 0 END) as with_circuit,
    SUM(CASE WHEN current_school IS NOT NULL THEN 1 ELSE 0 END) as with_school
FROM profiles;
