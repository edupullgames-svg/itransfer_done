-- Add current location columns to profiles table
-- These are needed for the matching system to display current teacher locations

ALTER TABLE profiles 
ADD COLUMN current_region VARCHAR(100) DEFAULT NULL COMMENT 'Teacher current region',
ADD COLUMN current_circuit VARCHAR(100) DEFAULT NULL COMMENT 'Teacher current circuit', 
ADD COLUMN current_school VARCHAR(255) DEFAULT NULL COMMENT 'Teacher current school';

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

SELECT 
    'Migration 009 Complete' as status,
    COUNT(*) as profiles_with_location
FROM profiles 
WHERE current_region IS NOT NULL;
