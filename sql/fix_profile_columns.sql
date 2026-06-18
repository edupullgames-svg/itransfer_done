-- SQL migration to add profile_picture_url column if it doesn't exist
ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_picture_url VARCHAR(255) DEFAULT NULL;

-- Copy data from profile_picture to profile_picture_url if profile_picture exists
UPDATE users SET profile_picture_url = profile_picture WHERE profile_picture IS NOT NULL AND profile_picture_url IS NULL;

-- Add gender column if it doesn't exist
ALTER TABLE users ADD COLUMN IF NOT EXISTS gender ENUM('Male', 'Female') DEFAULT 'Male';
