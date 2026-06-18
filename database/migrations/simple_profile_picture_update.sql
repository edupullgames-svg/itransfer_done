-- Simple alternative migration without information_schema access
-- Run this if the stored procedure version fails due to permissions

USE itransfe_transfer;

-- Try to add the column (will fail silently if it already exists in some MySQL versions)
-- If you get an error about duplicate column, it means it already exists - that's OK!

ALTER TABLE users 
ADD COLUMN profile_picture VARCHAR(500) NULL AFTER email;

-- Update existing profile_picture_url values to profile_picture
UPDATE users 
SET profile_picture = profile_picture_url 
WHERE profile_picture_url IS NOT NULL 
  AND profile_picture_url != '';

-- Show confirmation
SELECT 'Migration completed - if you saw a duplicate column error above, that is OK!' as status;
