-- Simple MySQL-Compatible Map Indexes
-- Created: 2025-12-27
-- Run this if the dynamic version fails
-- Safe to run multiple times (will show error if index exists, but won't break anything)

-- Add composite index for latitude/longitude lookups
ALTER TABLE transfer_requests 
ADD INDEX idx_coordinates (latitude, longitude);

-- Add composite index for status + coordinates (for filtered map queries)
ALTER TABLE transfer_requests 
ADD INDEX idx_status_coords (status, latitude, longitude);

-- Add index for created_at (for trending/recent queries)
ALTER TABLE transfer_requests 
ADD INDEX idx_created_at (created_at);

-- Verify indexes were created
SHOW INDEX FROM transfer_requests WHERE Key_name IN ('idx_coordinates', 'idx_status_coords', 'idx_created_at');
