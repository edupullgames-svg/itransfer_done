-- Add paid_at column to invoices table if it doesn't exist
ALTER TABLE invoices ADD COLUMN paid_at DATETIME DEFAULT NULL;
