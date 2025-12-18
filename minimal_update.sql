-- Minimal update - only add essential columns
-- This should work with any MySQL version

USE `Db_jurnal`;

-- Add status column (most important)
ALTER TABLE `users` ADD COLUMN `status` varchar(20) DEFAULT 'active';

-- Add full_name column
ALTER TABLE `users` ADD COLUMN `full_name` varchar(100) DEFAULT NULL;

-- Add email column
ALTER TABLE `users` ADD COLUMN `email` varchar(100) DEFAULT NULL;

-- Update existing users to have active status
UPDATE `users` SET `status` = 'active' WHERE `status` IS NULL;

-- Add admin user if not exists
INSERT IGNORE INTO `users` (`username`, `password`, `role`, `status`, `full_name`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', 'Administrator');






