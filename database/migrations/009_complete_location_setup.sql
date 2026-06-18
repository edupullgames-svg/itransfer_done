-- Migration 009 Completion Script
-- Safe to run - only completes the migration if columns already exist

-- Drop indexes first if they exist to prevent duplicate key errors
DROP INDEX IF EXISTS idx_current_region ON profiles;
DROP INDEX IF EXISTS idx_current_circuit ON profiles;

-- Create indexes for better query performance
CREATE INDEX idx_current_region ON profiles(current_region);
CREATE INDEX idx_current_circuit ON profiles(current_circuit);

-- Populate current location from existing data if available
UPDATE profiles p
SET 
    current_region = p.region,
    current_circuit = p.circuit,
    current_school = p.school
WHERE p.current_region IS NULL;

-- Verification query
SELECT 
    'Migration 009 Complete' as status,
    COUNT(*) as total_profiles,
    COUNT(current_region) as profiles_with_current_region,
    COUNT(current_circuit) as profiles_with_current_circuit,
    COUNT(current_school) as profiles_with_current_school
FROM profiles;
