-- Schema Documentation Update
-- This file documents the complete updated schema for the users table

/*
UPDATED USERS TABLE STRUCTURE:
================================

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `current_region_id` INT(11) DEFAULT NULL,           -- NEW: Current region assignment
  `current_circuit_id` INT(11) DEFAULT NULL,          -- NEW: Current circuit assignment
  `current_school_id` INT(11) DEFAULT NULL,           -- NEW: Current school assignment
  `primary_teaching_phase` VARCHAR(100) DEFAULT NULL, -- NEW: Primary/Secondary/Combined
  `role` enum('teacher','hod','principal','admin') NOT NULL DEFAULT 'teacher',
  `status` enum('active','banned','pending') NOT NULL DEFAULT 'active',
  `approval_status` ENUM('pending','approved','rejected') DEFAULT 'pending', -- NEW
  `subscription_plan` VARCHAR(50) DEFAULT 'free',     -- NEW
  `approved_at` TIMESTAMP NULL DEFAULT NULL,          -- NEW
  `approved_by` INT(11) DEFAULT NULL,                 -- NEW
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_current_region` (`current_region_id`),
  KEY `idx_current_circuit` (`current_circuit_id`),
  KEY `idx_current_school` (`current_school_id`),
  KEY `idx_approval_status` (`approval_status`),
  CONSTRAINT `fk_users_current_region` FOREIGN KEY (`current_region_id`) REFERENCES `regions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_current_circuit` FOREIGN KEY (`current_circuit_id`) REFERENCES `circuits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_current_school` FOREIGN KEY (`current_school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

KEY CHANGES:
============
1. Location columns moved from profiles to users table for better performance
2. Added approval_status to track user approval workflow
3. Added subscription_plan for direct access without JOIN
4. Added primary_teaching_phase for match calculations
5. Added audit fields (approved_at, approved_by)
6. Added indexes for frequently queried columns
7. Added foreign key constraints for data integrity

MIGRATION NOTES:
================
- Existing data migrated from profiles table
- Active users automatically set to 'approved'
- Subscription plans synced from subscriptions table
- Backward compatible - profiles table still exists
*/

SELECT 'Schema documentation updated' as status;
