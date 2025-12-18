-- Simple update script for existing database
-- Compatible with older MySQL versions

USE `Db_jurnal`;

-- Add email column (run one by one)
ALTER TABLE `users` ADD COLUMN `email` varchar(100) DEFAULT NULL AFTER `password`;

-- Add full_name column
ALTER TABLE `users` ADD COLUMN `full_name` varchar(100) DEFAULT NULL AFTER `email`;

-- Add status column
ALTER TABLE `users` ADD COLUMN `status` enum('active','inactive') NOT NULL DEFAULT 'active' AFTER `role`;

-- Add created_at column
ALTER TABLE `users` ADD COLUMN `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `status`;

-- Add updated_at column
ALTER TABLE `users` ADD COLUMN `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Add last_login column
ALTER TABLE `users` ADD COLUMN `last_login` timestamp NULL DEFAULT NULL AFTER `updated_at`;

-- Update existing users to have active status
UPDATE `users` SET `status` = 'active' WHERE `status` IS NULL;

-- Add default admin user if not exists
INSERT IGNORE INTO `users` (`username`, `password`, `email`, `full_name`, `role`, `status`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@aplikasijurnal.com', 'Administrator', 'admin', 'active');






