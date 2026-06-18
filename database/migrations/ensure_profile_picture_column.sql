-- Ensure profile_picture column exists in users table
-- Compatible with MySQL 5.7+ and MariaDB

USE itransfe_transfer;

-- Using stored procedure approach for compatibility with older MySQL versions
DELIMITER $$

CREATE PROCEDURE AddProfilePictureColumn()
BEGIN
    -- Check if column exists and add it if not
    IF NOT EXISTS (
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = 'itransfe_transfer' 
        AND TABLE_NAME = 'users' 
        AND COLUMN_NAME = 'profile_picture'
    ) THEN
        ALTER TABLE users 
        ADD COLUMN profile_picture VARCHAR(500) NULL AFTER email;
    END IF;
    
    -- Update existing profile_picture_url values to profile_picture if needed
    UPDATE users 
    SET profile_picture = profile_picture_url 
    WHERE (profile_picture IS NULL OR profile_picture = '') 
      AND profile_picture_url IS NOT NULL 
      AND profile_picture_url != '';
    
    -- Create index if it doesn't exist
    IF NOT EXISTS (
        SELECT * FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = 'itransfe_transfer' 
        AND TABLE_NAME = 'users' 
        AND INDEX_NAME = 'idx_users_profile_picture'
    ) THEN
        CREATE INDEX idx_users_profile_picture ON users(profile_picture);
    END IF;
END$$

DELIMITER ;

-- Execute the procedure
CALL AddProfilePictureColumn();

-- Clean up
DROP PROCEDURE AddProfilePictureColumn;

-- Show confirmation
SELECT 'Migration completed successfully' as status;

-- Show sample of updated users
SELECT 
    id,
    username,
    email,
    gender,
    profile_picture,
    created_at
FROM users 
LIMIT 5;
