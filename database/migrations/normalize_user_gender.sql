-- Normalize all gender values to lowercase for consistency
-- This ensures avatar gender detection works correctly

-- Update all gender values to lowercase
UPDATE users 
SET gender = LOWER(TRIM(gender))
WHERE gender IS NOT NULL;

-- Set NULL genders to 'male' as default
UPDATE users 
SET gender = 'male'
WHERE gender IS NULL OR gender = '';

-- Add check constraint for valid gender values
ALTER TABLE users 
ADD CONSTRAINT check_gender_values 
CHECK (gender IN ('male', 'female', 'm', 'f'));
