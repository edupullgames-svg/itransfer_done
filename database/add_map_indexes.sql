-- Database Optimization: Map Performance Indexes
-- Created: 2025-12-27
-- Purpose: Add indexes for map queries to improve performance at scale
-- Updated: Fixed MySQL syntax (IF NOT EXISTS not supported in ALTER TABLE ADD INDEX)

-- Use dynamic SQL to check if index exists before creating
-- Check and create latitude/longitude composite index
SET @exist := (SELECT COUNT(*) FROM information_schema.statistics 
               WHERE table_schema = DATABASE() 
               AND table_name = 'transfer_requests' 
               AND index_name = 'idx_coordinates');
SET @sqlstmt := IF(@exist > 0, 'SELECT ''Index idx_coordinates already exists'' AS msg', 
                'ALTER TABLE transfer_requests ADD INDEX idx_coordinates (latitude, longitude)');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and create status + coordinates composite index
SET @exist := (SELECT COUNT(*) FROM information_schema.statistics 
               WHERE table_schema = DATABASE() 
               AND table_name = 'transfer_requests' 
               AND index_name = 'idx_status_coords');
SET @sqlstmt := IF(@exist > 0, 'SELECT ''Index idx_status_coords already exists'' AS msg', 
                'ALTER TABLE transfer_requests ADD INDEX idx_status_coords (status, latitude, longitude)');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and create created_at index
SET @exist := (SELECT COUNT(*) FROM information_schema.statistics 
               WHERE table_schema = DATABASE() 
               AND table_name = 'transfer_requests' 
               AND index_name = 'idx_created_at');
SET @sqlstmt := IF(@exist > 0, 'SELECT ''Index idx_created_at already exists'' AS msg', 
                'ALTER TABLE transfer_requests ADD INDEX idx_created_at (created_at)');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verify indexes were created
SHOW INDEX FROM transfer_requests WHERE Key_name IN ('idx_coordinates', 'idx_status_coords', 'idx_created_at');
