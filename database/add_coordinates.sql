-- Add coordinates columns for the map feature
-- Run this in your database to fix the "Unknown column 'tr.latitude'" error

ALTER TABLE transfer_requests ADD COLUMN IF NOT EXISTS latitude DECIMAL(10, 8) DEFAULT NULL;
ALTER TABLE transfer_requests ADD COLUMN IF NOT EXISTS longitude DECIMAL(10, 8) DEFAULT NULL;
