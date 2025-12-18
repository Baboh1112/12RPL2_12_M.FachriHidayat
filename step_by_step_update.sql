-- Step by step update for existing database
-- Run each section separately to avoid errors

USE `Db_jurnal`;

-- STEP 1: Add email column
-- Run this first
ALTER TABLE `users` ADD COLUMN `email` varchar(100) DEFAULT NULL AFTER `password`;

-- STEP 2: Add full_name column  
-- Run this second
ALTER TABLE `users` ADD COLUMN `full_name` varchar(100) DEFAULT NULL AFTER `email`;

-- STEP 3: Add status column
-- Run this third
ALTER TABLE `users` ADD COLUMN `status` enum('active','inactive') NOT NULL DEFAULT 'active' AFTER `role`;

-- STEP 4: Add created_at column
-- Run this fourth
ALTER TABLE `users` ADD COLUMN `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `status`;

-- STEP 5: Add updated_at column
-- Run this fifth
ALTER TABLE `users` ADD COLUMN `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- STEP 6: Add last_login column
-- Run this sixth
ALTER TABLE `users` ADD COLUMN `last_login` timestamp NULL DEFAULT NULL AFTER `updated_at`;

-- STEP 7: Update existing users
-- Run this seventh
UPDATE `users` SET `status` = 'active' WHERE `status` IS NULL;

-- STEP 8: Add admin user
-- Run this last
INSERT IGNORE INTO `users` (`username`, `password`, `email`, `full_name`, `role`, `status`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@aplikasijurnal.com', 'Administrator', 'admin', 'active');






